<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for CountryService.
 */
namespace App\Services;

use PDO;

class CountryService
{
    private PDO $pdo;
    private bool $continentsSeeded = false;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function all(): array
    {
        $stmt = $this->pdo->query("
            SELECT id, country, image, continent, map, sort
            FROM countries
            ORDER BY sort ASC, continent ASC, country ASC
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return $rows;
    }

    public function findByName(string $country): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM countries WHERE country = :c LIMIT 1");
        $stmt->execute(['c' => $country]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM countries WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function create(array $payload, ?array $flagFile = null): int
    {
        $data = $this->validate($payload, $flagFile);
        $stmt = $this->pdo->prepare("
            INSERT INTO countries (country, image, continent, map, sort)
            VALUES (:country, :image, :continent, :map, :sort)
        ");
        $stmt->execute($data);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $payload, ?array $flagFile = null): void
    {
        $existing = $this->find($id);
        if (!$existing) {
            throw new \RuntimeException('Country not found.');
        }
        $data = $this->validate($payload, $flagFile, $existing['image'] ?? null);
        $data['id'] = $id;
        $stmt = $this->pdo->prepare("
            UPDATE countries
            SET country = :country,
                image = :image,
                continent = :continent,
                map = :map,
                sort = :sort
            WHERE id = :id
        ");
        $stmt->execute($data);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM countries WHERE id = :id");
        $stmt->execute(['id' => $id]);
    }

    public function continents(): array
    {
        $this->ensureContinentsSeeded();
        $stmt = $this->pdo->query("SELECT name FROM continents ORDER BY name ASC");
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        return $rows;
    }

    private function validate(array $payload, ?array $flagFile = null, ?string $existingImage = null): array
    {
        $country = trim($payload['country'] ?? '');
        $continent = trim($payload['continent'] ?? '');
        $image = trim($payload['image'] ?? '');
        $map = trim($payload['map'] ?? '') ?: null;
        $sort = (int)($payload['sort'] ?? 1);
        if ($sort <= 0) {
            $sort = 1;
        }

        if ($country === '') {
            throw new \InvalidArgumentException('Country name is required.');
        }
        if ($continent === '') {
            throw new \InvalidArgumentException('Continent is required.');
        }
        $finalImage = $image;
        if ($flagFile && is_array($flagFile) && ($flagFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $finalImage = $this->storeFlag($flagFile);
        }
        if ($finalImage === '' && $existingImage) {
            $finalImage = $existingImage;
        }
        if ($finalImage === '') {
            throw new \InvalidArgumentException('Flag image is required.');
        }

        return [
            'country' => $country,
            'image' => $finalImage,
            'continent' => $continent,
            'map' => $map,
            'sort' => $sort,
        ];
    }

    private function storeFlag(array $file): string
    {
        $name = $file['name'] ?? '';
        $tmp = $file['tmp_name'] ?? '';
        if (!$name || !$tmp || !is_uploaded_file($tmp)) {
            throw new \InvalidArgumentException('Invalid flag upload.');
        }
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $allowed = ['png', 'jpg', 'jpeg', 'gif', 'svg', 'webp'];
        if (!in_array($ext, $allowed, true)) {
            throw new \InvalidArgumentException('Flag must be an image file (png, jpg, gif, svg, webp).');
        }
        $targetDir = base_path('public/uploads/flags');
        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            throw new \RuntimeException('Unable to create flag upload directory.');
        }
        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', pathinfo($name, PATHINFO_FILENAME));
        $fileName = $safeName . '-' . uniqid() . '.' . $ext;
        $dest = $targetDir . DIRECTORY_SEPARATOR . $fileName;
        if (!move_uploaded_file($tmp, $dest)) {
            throw new \RuntimeException('Failed to save flag image.');
        }
        $publicPath = 'uploads/flags/' . $fileName;
        return $publicPath;
    }

    private function ensureContinentsSeeded(): void
    {
        if ($this->continentsSeeded) {
            return;
        }
        try {
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS continents (
                    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(100) NOT NULL UNIQUE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
            $names = [
                'Africa', 'Antarctica', 'Asia', 'Europe',
                'North America', 'Oceania', 'South America', 'Multinational',
            ];
            $stmt = $this->pdo->prepare("INSERT IGNORE INTO continents (name) VALUES (:name)");
            foreach ($names as $name) {
                $stmt->execute(['name' => $name]);
            }
            $this->continentsSeeded = true;
        } catch (\Throwable $e) {
            // If seeding fails, allow upstream to handle the error.
            throw $e;
        }
    }
}
