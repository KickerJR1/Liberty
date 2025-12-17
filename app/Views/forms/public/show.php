<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for show.
 */
use App\Core\Config;

$form = $form ?? [];
$rendered = $rendered ?? '';
$validation = $validation ?? [];
$errors = $errors ?? [];
$captcha = $captcha ?? '';
$pages = $pages ?? [];
$isMulti = !empty($form['multi_page']);
$canDownloadQr = false;

if (!empty($currentUser) && isset($auth)) {
    $userId = (int)($currentUser['id'] ?? 0);
    if ($userId > 0) {
        $roles = array_map('strtolower', $auth->getUserRoles($userId));
        $roleLookup = array_map(function ($role) {
            return str_replace([' ', '-'], '_', $role);
        }, $roles);
        $roleSet = array_unique(array_merge($roles, $roleLookup));
        $canDownloadQr = in_array('administrator', $roleSet, true) || in_array('form_admin', $roleSet, true);
    }
}

$baseUrl = rtrim((string)Config::get('app.url', ''), '/');
if ($baseUrl === '') {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($host) {
        $scheme = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
        $baseUrl = $scheme . '://' . $host;
    }
}
$formUrl = $baseUrl . '/forms/' . rawurlencode((string)($form['slug'] ?? ''));
?>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-8 position-relative">
      <div class="card shadow-sm">
        <div class="card-body p-4">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <div>
              <h1 class="h3 fw-bold mb-0"><?= htmlspecialchars($form['name'] ?? 'Form') ?></h1>
              <?php if (!empty($form['description'])): ?>
                <p class="text-muted mb-0"><?= nl2br(htmlspecialchars($form['description'])) ?></p>
              <?php endif; ?>
            </div>
            <div class="text-end" style="min-width: 180px;">
              <div id="formQrWrapper" class="d-inline-block text-center">
                <canvas id="formQrCanvas" width="160" height="160" class="border rounded"></canvas>
                <?php if ($canDownloadQr): ?>
                  <div class="mt-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="downloadQrBtn">
                      <i class="bi bi-download"></i> Download QR
                    </button>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <?php if ($isMulti): ?>
            <ul class="nav nav-tabs mb-3" id="formTabs" role="tablist">
              <?php foreach ($pages as $idx => $page): ?>
                <li class="nav-item" role="presentation">
                  <button class="nav-link <?= $idx === 0 ? 'active' : '' ?>" data-page="<?= (int)$page['page_number'] ?>" type="button" role="tab">
                    <?= htmlspecialchars($page['title'] ?: 'Page ' . ($idx + 1)) ?>
                  </button>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>

          <form method="POST" action="/forms/<?= htmlspecialchars($form['slug'] ?? '') ?>/submit" class="mt-3 needs-validation" novalidate id="publicForm">
            <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <?= $rendered ?>
            <?php if ($captcha): ?>
              <?= $captcha ?>
            <?php endif; ?>
            <div class="mt-4 d-flex justify-content-between align-items-center <?= $isMulti ? '' : 'd-none' ?>" id="pagerControls">
              <button class="btn btn-outline-secondary" type="button" id="prevPageBtn"><i class="bi bi-arrow-left"></i> Back</button>
              <button class="btn btn-outline-primary" type="button" id="nextPageBtn">Next <i class="bi bi-arrow-right"></i></button>
            </div>
            <div class="mt-4 d-flex justify-content-end" id="submitWrapper">
              <button class="btn btn-primary px-4" type="submit" id="submitBtn"><i class="bi bi-send"></i> Submit</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<?php if (!empty($form['custom_css'])): ?>
  <style><?= $form['custom_css'] ?></style>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
<script>
  (function () {
    const validationConfig = <?= json_encode($validation ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const formUrl = <?= json_encode($formUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const isMulti = <?= $isMulti ? 'true' : 'false' ?>;
    const formEl = document.getElementById('publicForm');
    const qrCanvas = document.getElementById('formQrCanvas');
    const downloadBtn = document.getElementById('downloadQrBtn');

    function renderQr() {
      if (!qrCanvas || !formUrl) {
        return;
      }

      if (window.QRCode && typeof window.QRCode.toCanvas === 'function') {
        QRCode.toCanvas(qrCanvas, formUrl, { margin: 1, width: 160 }, function (error) {
          if (error) {
            console.error(error);
            fallbackQr();
          }
        });
      } else {
        fallbackQr();
      }
    }

    function fallbackQr() {
      if (!qrCanvas) return;
      const ctx = qrCanvas.getContext('2d');
      if (ctx) {
        ctx.clearRect(0, 0, qrCanvas.width, qrCanvas.height);
      }
      const img = new Image();
      img.crossOrigin = 'anonymous';
      img.onload = function () {
        if (ctx) {
          ctx.drawImage(img, 0, 0, qrCanvas.width, qrCanvas.height);
        }
      };
      img.onerror = function () {
        if (ctx) {
          ctx.font = '12px Arial';
          ctx.fillText('QR unavailable', 10, 80);
        }
      };
      img.src = 'https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=' + encodeURIComponent(formUrl);
    }

    function setupDownload() {
      if (!downloadBtn || !qrCanvas) {
        return;
      }
      downloadBtn.addEventListener('click', function () {
        const dataUrl = qrCanvas.toDataURL('image/png');
        const link = document.createElement('a');
        link.href = dataUrl;
        link.download = 'form-qr.png';
        link.click();
      });
    }

    renderQr();
    setupDownload();

    document.querySelectorAll('form.needs-validation').forEach(form => {
      form.addEventListener('submit', (event) => {
        form.classList.add('was-validated');
        const badFields = [];
        if (!form.checkValidity()) {
          event.preventDefault();
          event.stopPropagation();
          form.querySelectorAll(':invalid').forEach(el => {
            const name = el.getAttribute('name') || el.id || 'Field';
            badFields.push(name);
          });
          if (badFields.length) {
            alert('Please fix the following fields:\n- ' + badFields.join('\n- '));
          }
          return;
        }

        const submitBtn = document.getElementById('submitBtn');
        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.setAttribute('aria-disabled', 'true');
          submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Submitting...';
        }
        alert('Please be patient while the form is processed.');
      }, false);
    });

    Object.keys(validationConfig).forEach(name => {
      const rules = validationConfig[name] || {};
      const input = document.querySelector('[name="' + name + '"], [name="' + name + '[]"]');
      if (!input) return;
      if (rules.required) {
        input.required = true;
      }
      if (rules.rules) {
        if (rules.rules.min_length) input.minLength = rules.rules.min_length;
        if (rules.rules.max_length) input.maxLength = rules.rules.max_length;
        if (rules.rules.type === 'number') input.type = 'number';
        if (rules.rules.type === 'email') input.type = 'email';
        if (rules.rules.type === 'phone') {
          input.type = 'tel';
          input.pattern = '[0-9\\-\\+\\s\\(\\)\\.]{7,20}';
        }
      }
    });

    function initRepeatables() {
      document.querySelectorAll('[data-repeatable="1"]').forEach(container => {
        const required = container.dataset.required === '1';
        const addBtn = container.querySelector('.repeatable-add');

        function rows() {
          return Array.from(container.querySelectorAll('.repeatable-row'));
        }

        function bindRow(row) {
          const removeBtn = row.querySelector('.repeatable-remove');
          if (removeBtn) {
            removeBtn.addEventListener('click', () => {
              const all = rows();
              if (all.length <= 1) return;
              row.remove();
              syncState();
            });
          }
        }

        function syncState() {
          const list = rows();
          list.forEach((row, idx) => {
            const input = row.querySelector('input');
            const removeBtn = row.querySelector('.repeatable-remove');
            if (input) {
              input.required = required && idx === 0;
            }
            if (removeBtn) {
              removeBtn.disabled = required ? (list.length === 1 || idx === 0) : (list.length === 1);
            }
          });
        }

        function addRow(value = '') {
          const first = rows()[0];
          if (!first) return;
          const clone = first.cloneNode(true);
          const input = clone.querySelector('input');
          if (input) {
            input.value = value;
            input.required = false;
            input.classList.remove('is-invalid');
          }
          const removeBtn = clone.querySelector('.repeatable-remove');
          if (removeBtn) {
            removeBtn.disabled = false;
          }
          container.insertBefore(clone, addBtn);
          bindRow(clone);
          syncState();
        }

        rows().forEach(bindRow);
        if (addBtn) {
          addBtn.addEventListener('click', () => addRow(''));
        }
        syncState();
      });
    }

    initRepeatables();

    if (!isMulti) {
      return;
    }

    const pages = Array.from(document.querySelectorAll('.form-page'));
    const tabs = Array.from(document.querySelectorAll('#formTabs .nav-link'));
    const prevBtn = document.getElementById('prevPageBtn');
    const nextBtn = document.getElementById('nextPageBtn');
    const submitWrapper = document.getElementById('submitWrapper');

    function showPage(index) {
      pages.forEach((page, idx) => {
        page.classList.toggle('d-none', idx !== index);
      });
      tabs.forEach((tab, idx) => {
        tab.classList.toggle('active', idx === index);
      });

      prevBtn.classList.toggle('d-none', index === 0);
      const atLast = index === pages.length - 1;
      nextBtn.classList.toggle('d-none', atLast);
      submitWrapper.classList.toggle('d-none', !atLast);
    }

    function currentIndex() {
      return pages.findIndex(p => !p.classList.contains('d-none'));
    }

    function validateCurrentPage() {
      const idx = currentIndex();
      if (idx < 0) return true;
      const page = pages[idx];
      const inputs = page.querySelectorAll('input, select, textarea');
      for (const input of inputs) {
        if (!input.checkValidity()) {
          input.reportValidity();
          return false;
        }
      }
      return true;
    }

    tabs.forEach((tab, idx) => {
      tab.addEventListener('click', (e) => {
        e.preventDefault();
        if (!validateCurrentPage()) return;
        showPage(idx);
      });
    });

    prevBtn.addEventListener('click', () => {
      const idx = currentIndex();
      if (idx > 0) showPage(idx - 1);
    });

    nextBtn.addEventListener('click', () => {
      if (!validateCurrentPage()) return;
      const idx = currentIndex();
      if (idx < pages.length - 1) showPage(idx + 1);
    });

    showPage(0);
  })();
</script>

