<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * PHP version 8
 *
 * @category Controller
 * @package  App\Controllers
 */
namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;
use App\Services\PhotoAlbumService;
use App\Services\PhotoCategoryService;
use App\Services\PhotoService;

/**
 * Controller for PhotoAlbumController.
 */
class PhotoAlbumController extends Controller
{
    private PhotoAlbumService $albums;
    private PhotoCategoryService $categories;
    private PhotoService $photos;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $pdo = $app->pdo();
        $this->albums = new PhotoAlbumService($pdo);
        $this->categories = new PhotoCategoryService($pdo);
        $this->photos = new PhotoService($pdo);
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $this->ensureAuthenticated();

        $auth = $this->app->auth();
        $currentUser = $auth->currentUser();

        $selectedAlbum = (int)$this->request->query('album', 0) ?: null;
        $selectedCategory = (int)$this->request->query('category', 0) ?: null;

        $albums = $this->albums->listAll(true);
        $categories = $this->categories->listAll(true);
        $photos = $this->photos->listForGallery($selectedAlbum, $selectedCategory);
        $albumCounts = $this->photos->countActiveByAlbum();
        $covers = $this->photos->coverThumbnails(array_column($albums, 'id'));

        $uploadInput = $_SESSION['photo_gallery_input'] ?? [
            'album_id' => $selectedAlbum ?: ($albums[0]['id'] ?? null),
            'category_id' => $selectedCategory,
            'subject' => '',
            'description' => '',
        ];
        unset($_SESSION['photo_gallery_input']);

        $this->view('photos/index', [
            'albums' => $albums,
            'categories' => $categories,
            'photos' => $photos,
            'selectedAlbum' => $selectedAlbum,
            'selectedCategory' => $selectedCategory,
            'albumCounts' => $albumCounts,
            'albumCovers' => $covers,
            'success' => $this->pullFlash('photo_gallery_success'),
            'error' => $this->pullFlash('photo_gallery_error'),
            'downloadError' => $this->pullFlash('photo_gallery_download_error'),
            'uploadInput' => $uploadInput,
            'auth' => $auth,
            'currentUser' => $currentUser,
        ], [
            'title' => 'Photo Albums',
        ]);
    }

    /**
     * Handle store.
     * @return void
     */
    public function store(): void
    {
        $this->ensureAuthenticated();
        if (!$this->request->isPost()) {
            $this->abort(405, 'Unsupported method.');
        }
        $this->validateCsrfToken();

        $auth = $this->app->auth();
        $user = $auth->currentUser();
        $userId = (int)($user['id'] ?? 0);

        $input = [
            'album_id' => (int)$this->request->input('album_id', 0),
            'category_id' => (int)$this->request->input('category_id', 0),
            'subject' => trim((string)$this->request->input('subject', '')),
            'description' => trim((string)$this->request->input('description', '')),
            'is_active' => 1,
        ];
        $file = $this->request->file('photo');

        try {
            $this->photos->create($input, $file, $userId, true);
            $this->flash('photo_gallery_success', 'Your photo has been added to the album.');
            unset($_SESSION['photo_gallery_input']);
        } catch (\Throwable $e) {
            $this->flash('photo_gallery_error', $e->getMessage());
            $_SESSION['photo_gallery_input'] = $input;
        }

        $this->redirect('/photos');
    }

    /**
     * Handle download.
     * @return void
     */
    public function download(): void
    {
        $this->ensureAuthenticated();
        if (!$this->request->isPost()) {
            $this->abort(405, 'Unsupported method.');
        }
        $this->validateCsrfToken();

        try {
            $selected = $this->request->input('photo_ids', []);
            if (!is_array($selected)) {
                $selected = [];
            }
            $this->logDownloadDebug('start', ['selected' => $selected]);

            $selected = array_values(array_filter(array_map('intval', $selected)));
            if (!$selected) {
                $this->logDownloadDebug('no_selection');
                $this->flash('photo_gallery_download_error', 'Select at least one photo to download.');
                $this->redirect('/photos');
            }
            $this->logDownloadDebug('after_selection', ['count' => count($selected), 'ids' => $selected]);

            if (count($selected) > 10) {
                $selected = array_slice($selected, 0, 10);
            }
            $this->logDownloadDebug('after_limit', ['count' => count($selected), 'ids' => $selected]);

            $photos = $this->photos->findMany($selected, true);
            if (!$photos) {
                $this->logDownloadDebug('photos_not_found', ['ids' => $selected]);
                $this->flash('photo_gallery_download_error', 'Unable to find the selected photos.');
                $this->redirect('/photos');
            }
            $this->logDownloadDebug('photos_loaded', ['count' => count($photos)]);

            $files = [];
            foreach ($photos as $photo) {
                $path = $photo['optimized_path'] ?? $photo['thumbnail_path'] ?? '';
                if (!$path) {
                    continue;
                }
                $absolute = base_path('public' . $path);
                if (!is_file($absolute)) {
                    $this->logDownloadDebug('missing_file', ['path' => $absolute]);
                    continue;
                }
                $files[$this->downloadFilename($photo)] = $absolute;
            }
            $this->logDownloadDebug('files_prepared', ['count' => count($files), 'names' => array_keys($files)]);

            if (empty($files)) {
                $this->logDownloadDebug('no_files_prepared');
                $this->flash('photo_gallery_download_error', 'Unable to prepare the selected files. Please try again.');
                $this->redirect('/photos');
            }

            $zipFile = $this->createZipArchive($files);
            if (!$zipFile || !is_file($zipFile)) {
                $this->logDownloadDebug('zip_creation_failed');
                $this->flash('photo_gallery_download_error', 'Failed to create the download.');
                $this->redirect('/photos');
            }

            $this->logDownloadDebug('zip_ready', ['zip' => $zipFile, 'size' => @filesize($zipFile)]);
            header('Content-Type: application/zip');
            header('Content-Length: ' . filesize($zipFile));
            header('Content-Disposition: attachment; filename="photo-selection-' . date('Ymd-His') . '.zip"');
            header('Pragma: no-cache');
            header('Expires: 0');
            readfile($zipFile);
            @unlink($zipFile);
            exit;
        } catch (\Throwable $e) {
            // Surface a helpful message and log to temp for debugging
            $this->flash('photo_gallery_download_error', 'Unable to create the download. ' . $e->getMessage());
            $this->logDownloadDebug('exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);
            $this->redirect('/photos');
        }
    }

    private function downloadFilename(array $photo): string
    {
        $subject = strtolower(trim((string)($photo['subject'] ?? 'photo')));
        $subject = preg_replace('/[^a-z0-9]+/', '-', $subject);
        $subject = trim($subject, '-');
        if ($subject === '') {
            $subject = 'photo';
        }
        return sprintf('%s-%d.jpg', $subject, (int)$photo['id']);
    }

    /**
     * Create a ZIP archive of the provided files.
     * Falls back to a pure-PHP implementation if ZipArchive is unavailable.
     *
     * @param array<string,string> $files filename => absolute path
     * @return string|null Absolute path to the created zip file, or null on failure
     */
    private function createZipArchive(array $files): ?string
    {
        $this->logDownloadDebug('zip_create_start', ['file_count' => count($files)]);
        if (empty($files)) {
            return null;
        }

        $zipFile = tempnam(sys_get_temp_dir(), 'photos_zip_');
        if (!$zipFile) {
            $this->logDownloadDebug('zip_tempnam_failed');
            return null;
        }

        if (class_exists(\ZipArchive::class)) {
            try {
                $this->logDownloadDebug('ziparchive_start');
                $zip = new \ZipArchive();
                if ($zip->open($zipFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                    $this->logDownloadDebug('ziparchive_open_failed', ['zip' => $zipFile]);
                    @unlink($zipFile);
                } else {
                    $added = 0;
                    foreach ($files as $name => $path) {
                        if (!is_file($path)) {
                            $this->logDownloadDebug('ziparchive_missing_file', ['path' => $path]);
                            continue;
                        }
                        if ($zip->addFile($path, $name)) {
                            // Enable compression when possible
                            $zip->setCompressionName($name, \ZipArchive::CM_DEFLATE);
                            $added++;
                            $this->logDownloadDebug('ziparchive_file_added', ['name' => $name]);
                        }
                    }
                    $zip->close();
                    if ($added > 0) {
                        $this->logDownloadDebug('ziparchive_success', ['zip' => $zipFile, 'size' => @filesize($zipFile)]);
                        return $zipFile;
                    }
                    $this->logDownloadDebug('ziparchive_no_files');
                    @unlink($zipFile);
                }
            } catch (\Throwable $e) {
                $this->logDownloadDebug('ziparchive_exception', [
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ]);
                @unlink($zipFile);
            }
        }

        try {
            // Custom ZIP creation (store only, no compression)
            $handle = fopen($zipFile, 'w+b');
            if (!$handle) {
                $this->logDownloadDebug('zip_open_failed', ['zip' => $zipFile]);
                @unlink($zipFile);
                return null;
            }

            $centralDirectory = '';
            $offset = 0;
            $count = 0;

            foreach ($files as $name => $path) {
                if (!is_file($path)) {
                    $this->logDownloadDebug('zip_missing_file', ['path' => $path]);
                    continue;
                }

                $size = filesize($path);
                if ($size === false) {
                    $this->logDownloadDebug('zip_size_failed', ['path' => $path]);
                    continue;
                }

                // Compute CRC32 using core crc32 to avoid missing hash extensions
                $crcData = file_get_contents($path);
                if ($crcData === false) {
                    $this->logDownloadDebug('zip_crc_read_failed', ['path' => $path]);
                    continue;
                }
                $crc = crc32($crcData);
                $name = str_replace('\\', '/', $name);
                $nameLen = strlen($name);
                $time = $this->dosTime(filemtime($path) ?: time());

                // Local file header
                $localHeader = pack('VvvvvvVVVvv',
                    0x04034b50, // signature
                    10, // version needed
                    0, // general purpose bit flag
                    0, // compression (0 = store)
                    $time['time'], // mod time
                    $time['date'], // mod date
                    $crc,
                    $size,
                    $size,
                    $nameLen,
                    0 // extra length
                );

                fwrite($handle, $localHeader);
                fwrite($handle, $name);

                $fileHandle = fopen($path, 'rb');
                if ($fileHandle === false) {
                    $this->logDownloadDebug('zip_open_file_failed', ['path' => $path]);
                    continue;
                }
                while (!feof($fileHandle)) {
                    $chunk = fread($fileHandle, 1024 * 1024);
                    if ($chunk === false) {
                        break;
                    }
                    fwrite($handle, $chunk);
                }
                fclose($fileHandle);

                $centralHeader = '';
                $centralHeader .= pack('V', 0x02014b50); // signature
                $centralHeader .= pack('v', 0);          // version made by
                $centralHeader .= pack('v', 10);         // version needed
                $centralHeader .= pack('v', 0);          // general purpose bit flag
                $centralHeader .= pack('v', 0);          // compression
                $centralHeader .= pack('v', $time['time']); // mod time
                $centralHeader .= pack('v', $time['date']); // mod date
                $centralHeader .= pack('V', $crc);       // crc32
                $centralHeader .= pack('V', $size);      // compressed size
                $centralHeader .= pack('V', $size);      // uncompressed size
                $centralHeader .= pack('v', $nameLen);   // file name length
                $centralHeader .= pack('v', 0);          // extra length
                $centralHeader .= pack('v', 0);          // file comment length
                $centralHeader .= pack('v', 0);          // disk number start
                $centralHeader .= pack('v', 0);          // internal file attrs
                $centralHeader .= pack('V', 32);         // external file attrs
                $centralHeader .= pack('V', $offset);    // local header offset

                $centralDirectory .= $centralHeader . $name;
                $offset = ftell($handle);
                $count++;
                $this->logDownloadDebug('zip_file_added', ['name' => $name, 'size' => $size, 'crc' => $crc]);
            }

            $cdSize = strlen($centralDirectory);
            $endRecord = '';
            $endRecord .= pack('V', 0x06054b50); // signature
            $endRecord .= pack('v', 0);          // disk number
            $endRecord .= pack('v', 0);          // start disk
            $endRecord .= pack('v', $count);     // records on this disk
            $endRecord .= pack('v', $count);     // total records
            $endRecord .= pack('V', $cdSize);    // central directory size
            $endRecord .= pack('V', $offset);    // central directory offset
            $endRecord .= pack('v', 0);          // comment length

            fwrite($handle, $centralDirectory);
            fwrite($handle, $endRecord);
            fclose($handle);

            if ($count === 0) {
                $this->logDownloadDebug('zip_no_files_written');
                @unlink($zipFile);
                return null;
            }

            $this->logDownloadDebug('zip_create_success', ['zip' => $zipFile, 'size' => @filesize($zipFile)]);
            return $zipFile;
        } catch (\Throwable $e) {
            $this->logDownloadDebug('zip_exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            @unlink($zipFile);
            return null;
        }

    }

    private function logDownloadDebug(string $event, array $context = []): void
    {
        try {
            $row = json_encode([
                'time' => date('c'),
                'event' => $event,
                'context' => $context,
            ]) . PHP_EOL;

            $log = base_path('var' . DIRECTORY_SEPARATOR . 'photo_download_debug.log');
            $dir = dirname($log);
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            file_put_contents($log, $row, FILE_APPEND | LOCK_EX);
        } catch (\Throwable $e) {
            // ignore
        }
    }

    /**
     * Convert a Unix timestamp to DOS time/date components.
     *
     * @return array{time:int,date:int}
     */
    private function dosTime(int $timestamp): array
    {
        $dt = getdate($timestamp);
        $year = max(1980, (int)$dt['year']) - 1980;
        $month = (int)$dt['mon'];
        $day = (int)$dt['mday'];
        $hours = (int)$dt['hours'];
        $minutes = (int)$dt['minutes'];
        $seconds = (int)$dt['seconds'];

        $dosTime = ($hours << 11) | ($minutes << 5) | ($seconds >> 1);
        $dosDate = ($year << 9) | ($month << 5) | $day;

        return ['time' => $dosTime, 'date' => $dosDate];
    }

    private function ensureAuthenticated(): void
    {
        if ($this->app->auth()->isAuthenticated()) {
            return;
        }
        $this->redirect('/login?redirect=' . urlencode($this->request->uri()));
    }

    private function flash(string $key, ?string $value): void
    {
        if ($value === null) {
            unset($_SESSION[$key]);
            return;
        }
        $_SESSION[$key] = $value;
    }

    private function pullFlash(string $key): ?string
    {
        if (!isset($_SESSION[$key])) {
            return null;
        }
        $value = $_SESSION[$key];
        unset($_SESSION[$key]);
        return is_string($value) ? $value : null;
    }
}
