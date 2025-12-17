<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for index.
 */
/**
 * WCAG 2.1 AA contrast helpers (server-side).
 * Computes a readable text color for a given background (HEX/RGB/RGBA).
 */
if (!function_exists('getContrastingTextColor')) {
    /**
     * @param string $backgroundColor HEX/RGB/RGBA background.
     * @param string $pageBaseBackgroundColor Base behind the RGBA (default white).
     */
    function getContrastingTextColor(string $backgroundColor, string $pageBaseBackgroundColor = '#ffffff'): string
    {
        $bg = parseColor($backgroundColor) ?? parseColor($pageBaseBackgroundColor) ?? [255, 255, 255, 1];
        if ($bg[3] < 1) {
            $base = parseColor($pageBaseBackgroundColor) ?? [255, 255, 255, 1];
            $bg = composite($bg, $base);
        }
        [$r, $g, $b] = $bg;
        $lBg = relativeLuminance($r, $g, $b);
        $contrastWithBlack = contrastRatio($lBg, 0.0);
        $contrastWithWhite = contrastRatio($lBg, 1.0);

        if ($contrastWithBlack >= 4.5 && $contrastWithWhite >= 4.5) {
            return ($contrastWithBlack >= $contrastWithWhite) ? '#000000' : '#FFFFFF';
        }
        if ($contrastWithBlack >= 4.5) {
            return '#000000';
        }
        if ($contrastWithWhite >= 4.5) {
            return '#FFFFFF';
        }

        $palette = ['#111111', '#222222', '#333333', '#444444', '#555555', '#666666', '#777777', '#888888', '#999999', '#AAAAAA', '#BBBBBB', '#CCCCCC', '#DDDDDD', '#EEEEEE'];
        $best = '#000000';
        $bestContrast = 0;
        foreach ($palette as $candidate) {
            $c = parseColor($candidate);
            if (!$c) continue;
            $lc = relativeLuminance($c[0], $c[1], $c[2]);
            $ratio = contrastRatio($lBg, $lc);
            if ($ratio > $bestContrast) {
                $bestContrast = $ratio;
                $best = $candidate;
            }
            if ($ratio >= 4.5) {
                break;
            }
        }
        return $best;
    }

    /**
     * @return array{0:int,1:int,2:int,3:float}|null
     */
    function parseColor(string $value): ?array
    {
        $v = trim($value);
        if (preg_match('/^#?([0-9a-f]{6})$/i', $v, $m)) {
            $hex = $m[1];
            return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2)), 1.0];
        }
        if (preg_match('/rgba?\s*\(\s*([0-9.]+)\s*,\s*([0-9.]+)\s*,\s*([0-9.]+)(?:\s*,\s*([0-9.]+))?\s*\)/i', $v, $m)) {
            return [(int)$m[1], (int)$m[2], (int)$m[3], isset($m[4]) ? (float)$m[4] : 1.0];
        }
        return null;
    }

    function relativeLuminance(float $r, float $g, float $b): float
    {
        $srgb = [$r / 255, $g / 255, $b / 255];
        $linear = array_map(function ($c) {
            return ($c <= 0.03928) ? ($c / 12.92) : pow(($c + 0.055) / 1.055, 2.4);
        }, $srgb);
        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    }

    function contrastRatio(float $l1, float $l2): float
    {
        $lighter = max($l1, $l2);
        $darker = min($l1, $l2);
        return ($lighter + 0.05) / ($darker + 0.05);
    }

    /**
     * @param array{0:int,1:int,2:int,3:float} $fg
     * @param array{0:int,1:int,2:int,3:float} $bg
     * @return array{0:int,1:int,2:int,3:float}
     */
    function composite(array $fg, array $bg): array
    {
        $alpha = $fg[3];
        return [
            (int)round($fg[0] * $alpha + $bg[0] * (1 - $alpha)),
            (int)round($fg[1] * $alpha + $bg[1] * (1 - $alpha)),
            (int)round($fg[2] * $alpha + $bg[2] * (1 - $alpha)),
            1.0
        ];
    }
}
?>
<div class="container py-4 prayer-content" style="--content-text-color: <?= htmlspecialchars(getContrastingTextColor('#ffffff')) ?>;">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <h2 class="mb-1">Prayer Requests</h2>
      <p class="text-muted mb-0">Review and acknowledge requests submitted through the site.</p>
    </div>
    <div class="d-flex flex-column align-items-end gap-2">
      <div class="btn-group" role="group" aria-label="Export prayer requests">
        <button type="button" class="btn btn-outline-primary export-btn" data-scope="active">Active</button>
        <button type="button" class="btn btn-outline-primary export-btn" data-scope="inactive">Inactive</button>
        <button type="button" class="btn btn-outline-primary export-btn" data-scope="all">Active &amp; Inactive</button>
      </div>
      <small class="text-muted">Download prayer requests</small>
    </div>
  </div>

  <style>
    .nav-tabs .nav-link:not(.active) {
      background-color: #e0e0e0;
      color: #333;
    }
    /* Ensure muted text in content inherits the computed contrast color */
    .prayer-content .text-muted {
      color: inherit !important;
    }
  </style>

  <ul class="nav nav-tabs mb-3" id="prayerTabs" role="tablist">
    <li class="nav-item" role="presentation">
      <button class="nav-link active" id="pending-tab" data-bs-toggle="tab" data-bs-target="#pending-tab-pane" type="button" role="tab">
        Pending (<?= count($pendingRequests) ?>)
      </button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link" id="ack-tab" data-bs-toggle="tab" data-bs-target="#ack-tab-pane" type="button" role="tab">
        Acknowledged (<?= count($acknowledgedRequests) ?>)
      </button>
    </li>
  </ul>

  <div class="tab-content">
    <div class="tab-pane fade show active" id="pending-tab-pane" role="tabpanel">
      <?php if (empty($pendingRequests)): ?>
        <div class="alert alert-info">No pending requests right now.</div>
      <?php else: ?>
        <div class="list-group">
          <?php foreach ($pendingRequests as $request): ?>
            <div class="list-group-item">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <h5 class="mb-1"><?= htmlspecialchars($request['requester_name']) ?></h5>
                  <p class="text-muted small mb-1">
                    Submitted <?= date('M j, Y g:i a', strtotime($request['created_at'])) ?>
                    <?php if (!empty($request['requester_email'])): ?>
                      A›ƒ,ªA› <a href="mailto:<?= htmlspecialchars($request['requester_email']) ?>"><?= htmlspecialchars($request['requester_email']) ?></a>
                    <?php endif; ?>
                    <?php if (!empty($request['requester_phone'])): ?>
                      A›ƒ,ªA› <?= htmlspecialchars($request['requester_phone']) ?>
                    <?php endif; ?>
                  </p>
                  <p class="mb-0"><?= nl2br(htmlspecialchars($request['request_text'])) ?></p>
                </div>
                <form method="POST" action="/pastor/prayer-requests/<?= (int)$request['id'] ?>/ack">
                  <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
                  <button class="btn btn-sm btn-outline-success">Acknowledge</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="tab-pane fade" id="ack-tab-pane" role="tabpanel">
      <?php if (empty($acknowledgedRequests)): ?>
        <div class="alert alert-info">No acknowledged requests yet.</div>
      <?php else: ?>
        <div class="list-group">
          <?php foreach ($acknowledgedRequests as $request): ?>
            <div class="list-group-item">
              <div class="d-flex justify-content-between align-items-start">
                <div>
                  <h5 class="mb-1"><?= htmlspecialchars($request['requester_name']) ?></h5>
                  <p class="text-muted small mb-1">
                    Submitted <?= date('M j, Y g:i a', strtotime($request['created_at'])) ?> A›ƒ,ªA›
                    Acknowledged <?= $request['acknowledged_at'] ? date('M j, Y g:i a', strtotime($request['acknowledged_at'])) : 'A›ƒ,ªƒ??' ?>
                    <?php if (!empty($request['acknowledged_user'])): ?>
                      by <?= htmlspecialchars($request['acknowledged_user']) ?>
                    <?php endif; ?>
                  </p>
                  <p class="mb-0"><?= nl2br(htmlspecialchars($request['request_text'])) ?></p>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
  /**
   * WCAG 2.1 AA contrast helper (client-side).
   * Accepts HEX/RGB/RGBA and returns a readable text color.
   */
  function getContrastingTextColor(backgroundColor, pageBaseBackgroundColor = '#ffffff') {
    const bg = parseColor(backgroundColor) || parseColor(pageBaseBackgroundColor) || [255, 255, 255, 1];
    let [r, g, b, a] = bg;
    if (a < 1) {
      const base = parseColor(pageBaseBackgroundColor) || [255, 255, 255, 1];
      [r, g, b] = composite([r, g, b, a], base);
    }
    const lBg = relativeLuminance(r, g, b);
    const contrastWithBlack = contrastRatio(lBg, 0);
    const contrastWithWhite = contrastRatio(lBg, 1);
    if (contrastWithBlack >= 4.5 && contrastWithWhite >= 4.5) {
      return contrastWithBlack >= contrastWithWhite ? '#000000' : '#FFFFFF';
    }
    if (contrastWithBlack >= 4.5) return '#000000';
    if (contrastWithWhite >= 4.5) return '#FFFFFF';
    const palette = ['#111111', '#222222', '#333333', '#444444', '#555555', '#666666', '#777777', '#888888', '#999999', '#AAAAAA', '#BBBBBB', '#CCCCCC', '#DDDDDD', '#EEEEEE'];
    let best = '#000000';
    let bestContrast = 0;
    for (const candidate of palette) {
      const c = parseColor(candidate);
      if (!c) continue;
      const lc = relativeLuminance(c[0], c[1], c[2]);
      const ratio = contrastRatio(lBg, lc);
      if (ratio > bestContrast) {
        bestContrast = ratio;
        best = candidate;
      }
      if (ratio >= 4.5) break;
    }
    return best;
  }

  function parseColor(value) {
    const v = (value || '').trim();
    const hex = v.match(/^#?([0-9a-f]{6})$/i);
    if (hex) {
      const h = hex[1];
      return [parseInt(h.slice(0, 2), 16), parseInt(h.slice(2, 4), 16), parseInt(h.slice(4, 6), 16), 1];
    }
    const rgb = v.match(/rgba?\s*\(\s*([0-9.]+)\s*,\s*([0-9.]+)\s*,\s*([0-9.]+)(?:\s*,\s*([0-9.]+))?\s*\)/i);
    if (rgb) {
      return [parseFloat(rgb[1]), parseFloat(rgb[2]), parseFloat(rgb[3]), rgb[4] !== undefined ? parseFloat(rgb[4]) : 1];
    }
    return null;
  }

  function relativeLuminance(r, g, b) {
    const srgb = [r / 255, g / 255, b / 255];
    const linear = srgb.map(c => c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4));
    return 0.2126 * linear[0] + 0.7152 * linear[1] + 0.0722 * linear[2];
  }

  function contrastRatio(l1, l2) {
    const lighter = Math.max(l1, l2);
    const darker = Math.min(l1, l2);
    return (lighter + 0.05) / (darker + 0.05);
  }

  function composite(fg, bg) {
    const [fr, fgC, fb, fa] = fg;
    const [br, bgC, bb] = bg;
    return [
      fr * fa + br * (1 - fa),
      fgC * fa + bgC * (1 - fa),
      fb * fa + bb * (1 - fa)
    ];
  }

  (() => {
    const buttons = document.querySelectorAll('.export-btn');
    const content = document.querySelector('.prayer-content');
    const getEffectiveBackgroundColor = (el) => {
      let node = el;
      while (node) {
        const bg = window.getComputedStyle(node).backgroundColor;
        if (bg && bg !== 'transparent' && bg !== 'rgba(0, 0, 0, 0)') {
          return bg;
        }
        node = node.parentElement;
      }
      return window.getComputedStyle(document.body).backgroundColor || '#ffffff';
    };

    const applyContrastToElements = (scopeEl) => {
      if (!scopeEl) return;
      const baseBg = window.getComputedStyle(document.body).backgroundColor || '#ffffff';
      const exclude = ['BUTTON', 'INPUT', 'SELECT', 'OPTION', 'TEXTAREA'];
      scopeEl.querySelectorAll('*').forEach((el) => {
        if (exclude.includes(el.tagName)) return;
        if (el.closest('.navbar') || el.closest('header') || el.closest('footer') || el.closest('.nav-tabs')) return;
        const bg = getEffectiveBackgroundColor(el);
        const textColor = getContrastingTextColor(bg, baseBg);
        el.style.setProperty('color', textColor, 'important');
      });
    };

    if (content) {
      requestAnimationFrame(() => {
        applyContrastToElements(content);
      });
    }

    buttons.forEach(btn => {
      btn.addEventListener('click', () => {
        const scope = btn.getAttribute('data-scope') || 'active';
        const choice = window.prompt('Download as "csv" or "text"?', 'csv');
        if (!choice) {
          return;
        }
        const fmt = choice.trim().toLowerCase();
        const format = (fmt === 'text' || fmt === 'txt') ? 'txt' : (fmt === 'csv' ? 'csv' : null);
        if (!format) {
          alert('Please enter "csv" or "text".');
          return;
        }
        const url = `/pastor/prayer-requests/export?scope=${encodeURIComponent(scope)}&format=${format}`;
        window.location.href = url;
      });
    });
  })();
</script>
