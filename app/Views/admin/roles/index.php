<?php
?>
<div class="container py-5">
  <h2 class="mb-4">Role & Permission Manager</h2>

  <?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
  <?php elseif ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>
  <?php if (!empty($warning)): ?>
    <div class="alert alert-warning"><?= htmlspecialchars($warning) ?></div>
  <?php endif; ?>

  <div class="card shadow-sm">
    <div class="card-body">
      <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
        <div class="flex-grow-1">
          <form method="POST" class="row g-2 align-items-center">
            <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <div class="col-md-6 col-lg-4">
              <label class="form-label mb-1">Add Role</label>
              <input type="text" name="role_name" class="form-control" placeholder="New Role Name" required>
            </div>
            <div class="col-md-auto pt-3 pt-md-4">
              <button class="btn btn-primary" name="add_role"><i class="bi bi-plus-circle"></i> Add Role</button>
            </div>
          </form>
        </div>
        <div class="text-muted small">
          Rename, recolor, or delete roles below. Access is managed via the Menu & ACL managers.
        </div>
      </div>

      <form method="POST" id="rolesForm" class="table-responsive">
        <input type="hidden" name="_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <table class="table table-striped align-middle">
          <thead>
          <tr>
            <th>Role</th>
            <th>Rename</th>
            <th>Background</th>
            <th>Font</th>
            <th>Preview</th>
            <th class="text-center">Actions</th>
          </tr>
          </thead>
          <tbody>
          <?php foreach ($roles as $r):
            $bgColor = $r['badge_bg_color'] ?? '#0D6EFD';
            $textColor = $r['badge_text_color'] ?? '#FFFFFF';
            $roleSlug = strtolower($r['name']);
            $locked = in_array($roleSlug, ['administrator', 'super-admin'], true);
          ?>
            <tr>
              <td class="fw-semibold"><?= htmlspecialchars($r['name']) ?></td>
              <td style="min-width: 180px;">
                <input type="text"
                       name="new_name[<?= $r['id'] ?>]"
                       placeholder="Rename"
                       class="form-control form-control-sm"
                       <?= $locked ? 'disabled' : '' ?>>
              </td>
              <td>
                <input type="color"
                       class="form-control form-control-color role-color-input"
                       name="role_colors[<?= $r['id'] ?>][bg]"
                       value="<?= htmlspecialchars($bgColor) ?>"
                       data-role="<?= $r['id'] ?>"
                       data-type="bg">
                <small class="text-warning d-block" data-role-warning="<?= $r['id'] ?>"></small>
              </td>
              <td>
                <input type="color"
                       class="form-control form-control-color role-color-input"
                       name="role_colors[<?= $r['id'] ?>][text]"
                       value="<?= htmlspecialchars($textColor) ?>"
                       data-role="<?= $r['id'] ?>"
                       data-type="text">
              </td>
              <td>
                <span class="badge rounded-pill px-3 py-2 role-color-preview"
                      data-role-preview="<?= $r['id'] ?>"
                      style="background-color: <?= htmlspecialchars($bgColor) ?>; color: <?= htmlspecialchars($textColor) ?>;">
                  <?= htmlspecialchars($r['name']) ?>
                </span>
              </td>
              <?php $roleSlug = strtolower($r['name']); ?>
              <td class="text-center">
                <?php if (!$locked): ?>
                  <button class="btn btn-sm btn-outline-warning me-2" name="rename_role" value="<?= $r['id'] ?>" title="Save Name Change">
                    <i class="bi bi-pencil"></i>
                  </button>
                <?php endif; ?>
                <?php if (!in_array($roleSlug, ['administrator', 'super-admin'], true)): ?>
                  <button class="btn btn-sm btn-outline-danger" name="delete_role" value="<?= $r['id'] ?>" title="Delete Role" onclick="return confirm('Delete this role?');">
                    <i class="bi bi-trash"></i>
                  </button>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <div class="text-end">
          <button class="btn btn-success" name="save_role_colors" value="1" title="Save Changes">
            <i class="bi bi-palette"></i> Save Changes
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  (function () {
    const inputs = document.querySelectorAll('.role-color-input');
    if (!inputs.length) {
      return;
    }

    function hexToRgb(hex) {
      const clean = hex.replace('#', '');
      return [
        parseInt(clean.substring(0, 2), 16),
        parseInt(clean.substring(2, 4), 16),
        parseInt(clean.substring(4, 6), 16),
      ];
    }

    function colorDistance(a, b) {
      const [r1, g1, b1] = hexToRgb(a);
      const [r2, g2, b2] = hexToRgb(b);
      return Math.sqrt(
        Math.pow(r1 - r2, 2) +
        Math.pow(g1 - g2, 2) +
        Math.pow(b1 - b2, 2)
      );
    }

    function updatePreview(roleId) {
      const bgInput = document.querySelector(`input[name="role_colors[${roleId}][bg]"]`);
      const textInput = document.querySelector(`input[name="role_colors[${roleId}][text]"]`);
      const preview = document.querySelector(`[data-role-preview="${roleId}"]`);
      if (bgInput && textInput && preview) {
        preview.style.backgroundColor = bgInput.value;
        preview.style.color = textInput.value;
      }
    }

    function evaluateWarnings() {
      const warnings = {};
      const bgValues = [];

      inputs.forEach(input => {
        if (input.dataset.type === 'bg') {
          bgValues.push({
            roleId: input.dataset.role,
            value: input.value.toUpperCase(),
          });
        }
      });

      // Duplicate check
      const seen = {};
      bgValues.forEach(item => {
        if (!seen[item.value]) {
          seen[item.value] = [];
        }
        seen[item.value].push(item.roleId);
      });

      Object.entries(seen).forEach(([color, roleIds]) => {
        if (roleIds.length > 1) {
          roleIds.forEach(id => {
            warnings[id] = 'Same background color is used by another role.';
          });
        }
      });

      // Similarity check
      for (let i = 0; i < bgValues.length; i++) {
        for (let j = i + 1; j < bgValues.length; j++) {
          const dist = colorDistance(bgValues[i].value, bgValues[j].value);
          if (dist < 45) {
            warnings[bgValues[i].roleId] = warnings[bgValues[i].roleId] || 'Color is similar to another role.';
            warnings[bgValues[j].roleId] = warnings[bgValues[j].roleId] || 'Color is similar to another role.';
          }
        }
      }

      document.querySelectorAll('[data-role-warning]').forEach(node => {
        const roleId = node.dataset.roleWarning;
        if (warnings[roleId]) {
          node.textContent = warnings[roleId];
        } else {
          node.textContent = '';
        }
      });
    }

    inputs.forEach(input => {
      input.addEventListener('input', () => {
        updatePreview(input.dataset.role);
        evaluateWarnings();
      });
    });

    evaluateWarnings();
  })();
</script>


