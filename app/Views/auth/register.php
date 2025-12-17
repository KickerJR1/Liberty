<?php
?>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-lg-8">
      <div class="card shadow-sm">
        <div class="card-body">
          <h3 class="mb-4">Request Access</h3>
          <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
          <?php elseif (!empty($requireVerification)): ?>
            <div class="alert alert-info">
              After submitting, you'll receive an email with a verification link. Please verify before an administrator can review your request.
            </div>
          <?php endif; ?>

          <form method="POST" novalidate>
            <?php
            $fields = [
              'username' => 'Username',
              'email' => 'Email',
              'fname' => 'First Name',
              'lname' => 'Last Name',
              'phone' => 'Phone',
              'school' => 'School',
              'parents' => 'Parents',
              'address' => 'Address',
              'city' => 'City',
              'state' => 'State',
              'zip' => 'ZIP Code',
              'dob' => 'Date of Birth',
            ];
            ?>

            <div class="row g-3">
              <div class="col-md-3">
                <label class="form-label"><?= $fields['username'] ?> *</label>
                <input type="text" name="username" class="form-control <?= isset($errors['username']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($input['username'] ?? '') ?>" required>
                <?php if (!empty($errors['username'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['username']) ?></div><?php endif; ?>
              </div>
              <div class="col-md-9">
                <label class="form-label"><?= $fields['email'] ?> *</label>
                <input type="text" name="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($input['email'] ?? '') ?>" required>
                <?php if (!empty($errors['email'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['email']) ?></div><?php endif; ?>
              </div>

              <div class="col-md-6">
                <label class="form-label"><?= $fields['fname'] ?> *</label>
                <input type="text" name="fname" class="form-control <?= isset($errors['fname']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($input['fname'] ?? '') ?>" required>
                <?php if (!empty($errors['fname'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['fname']) ?></div><?php endif; ?>
              </div>
              <div class="col-md-6">
                <label class="form-label"><?= $fields['lname'] ?> *</label>
                <input type="text" name="lname" class="form-control <?= isset($errors['lname']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($input['lname'] ?? '') ?>" required>
                <?php if (!empty($errors['lname'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['lname']) ?></div><?php endif; ?>
              </div>

              <div class="col-md-6">
                <label class="form-label">Password *</label>
                <div class="input-group">
                  <input type="password" id="password" name="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" required>
                  <button class="btn btn-outline-secondary toggle-visibility" type="button" data-target="password" aria-label="Toggle password visibility">
                    <i class="bi bi-eye"></i>
                  </button>
                  <?php if (!empty($errors['password'])): ?><div class="invalid-feedback d-block"><?= htmlspecialchars($errors['password']) ?></div><?php endif; ?>
                </div>
              </div>
              <div class="col-md-6">
                <label class="form-label">Confirm Password *</label>
                <div class="input-group">
                  <input type="password" id="password_confirm" name="password_confirm" class="form-control <?= isset($errors['password_confirm']) ? 'is-invalid' : '' ?>" required>
                  <button class="btn btn-outline-secondary toggle-visibility" type="button" data-target="password_confirm" aria-label="Toggle password visibility">
                    <i class="bi bi-eye"></i>
                  </button>
                  <?php if (!empty($errors['password_confirm'])): ?><div class="invalid-feedback d-block"><?= htmlspecialchars($errors['password_confirm']) ?></div><?php endif; ?>
                </div>
              </div>

              <div class="col-12 d-flex justify-content-end">
                <button type="button" class="btn btn-outline-info btn-sm" data-bs-toggle="modal" data-bs-target="#passwordPolicyModal">
                  Password complexity requirements
                </button>
              </div>

              <?php foreach (['phone','school','parents','address','city','state','zip'] as $key): ?>
                <div class="col-md-6">
                  <label class="form-label"><?= $fields[$key] ?></label>
                  <input type="text" name="<?= $key ?>" class="form-control" value="<?= htmlspecialchars($input[$key] ?? '') ?>">
                </div>
              <?php endforeach; ?>

              <div class="col-md-6">
                <label class="form-label">Date of Birth</label>
                <input type="date" name="dob" class="form-control" value="<?= htmlspecialchars($input['dob'] ?? '') ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label">Age Group *</label>
                <select name="age_group" class="form-select <?= isset($errors['age_group']) ? 'is-invalid' : '' ?>" required>
                  <option value="">Choose...</option>
                  <?php foreach (['Junior','Teen','Adult'] as $group): ?>
                    <option value="<?= $group ?>" <?= (isset($input['age_group']) && $input['age_group'] === $group) ? 'selected' : '' ?>>
                      <?= $group ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['age_group'])): ?><div class="invalid-feedback"><?= htmlspecialchars($errors['age_group']) ?></div><?php endif; ?>
              </div>

              <div class="col-12">
                <label class="form-label">Interests</label>
                <textarea name="interests" class="form-control" rows="3"><?= htmlspecialchars($input['interests'] ?? '') ?></textarea>
              </div>
            </div>

            <div class="mt-4 d-flex justify-content-between align-items-center">
              <p class="text-muted mb-0">Fields marked with * are required.</p>
              <button class="btn btn-primary">Submit Request</button>
            </div>
          </form>
          <script>
            (function() {
              const buttons = document.querySelectorAll('.toggle-visibility');
              buttons.forEach(btn => {
                btn.addEventListener('click', () => {
                  const targetId = btn.getAttribute('data-target');
                  const input = document.getElementById(targetId);
                  if (!input) return;
                  const isPassword = input.getAttribute('type') === 'password';
                  input.setAttribute('type', isPassword ? 'text' : 'password');
                  const icon = btn.querySelector('i');
                  if (icon) {
                    icon.classList.toggle('bi-eye');
                    icon.classList.toggle('bi-eye-slash');
                  }
                });
              });

              <?php if (!empty($success)): ?>
              setTimeout(() => {
                window.location.href = '/';
              }, 20000);
              <?php endif; ?>
            })();
          </script>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Password Policy Modal -->
<div class="modal fade" id="passwordPolicyModal" tabindex="-1" aria-labelledby="passwordPolicyModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="passwordPolicyModalLabel">Password Complexity</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <?php
        $policy = $passwordPolicy ?? [
          'min_length' => 12,
          'uppercase' => 1,
          'lowercase' => 1,
          'digits' => 1,
          'special' => 0,
        ];
        ?>
        <ul class="mb-0">
          <li>Minimum length: <?= (int)$policy['min_length'] ?> characters</li>
          <li>Uppercase letters: <?= (int)$policy['uppercase'] ?> required</li>
          <li>Lowercase letters: <?= (int)$policy['lowercase'] ?> required</li>
          <li>Digits: <?= (int)$policy['digits'] ?> required</li>
          <li>Special characters: <?= (int)$policy['special'] ?> required</li>
        </ul>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>


