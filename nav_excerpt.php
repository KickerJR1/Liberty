    <div class="collapse navbar-collapse w-100" id="mainNavbar">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <?php foreach ($navItems as $item): ?>
          <?php
            $href = $item['url'] ?: '#';
            $isActive = trim($href, '/') === $currentPath || ($href === '/' && $currentPath === '');
          ?>
          <?php if (empty($item['children'])): ?>
            <li class="nav-item">
              <a class="nav-link <?= $isActive ? 'active fw-semibold text-primary' : ''; ?>"
                 href="<?= htmlspecialchars($href); ?>">
                <?php if (!empty($item['icon'])): ?>
                  <i class="bi <?= htmlspecialchars($item['icon']); ?>"></i>
                <?php endif; ?>
                <?= htmlspecialchars($item['title'] ?? '') ?>
              </a>
            </li>
          <?php else: ?>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle <?= $isActive ? 'active fw-semibold text-primary' : ''; ?>"
                 href="#" id="dropdown-<?= $item['id']; ?>" role="button"
                 data-bs-toggle="dropdown" aria-expanded="false">
                <?php if (!empty($item['icon'])): ?>
                  <i class="bi <?= htmlspecialchars($item['icon']); ?>"></i>
                <?php endif; ?>
                <?= htmlspecialchars($item['title'] ?? '') ?>
              </a>
              <ul class="dropdown-menu" aria-labelledby="dropdown-<?= $item['id']; ?>">
                <?php foreach ($item['children'] as $child): ?>
                  <?php
                    $childHref = $child['url'] ?: '#';
                    $childActive = trim($childHref, '/') === $currentPath;
                  ?>
                  <li>
                    <a class="dropdown-item <?= $childActive ? 'active fw-semibold' : ''; ?>"
                       href="<?= htmlspecialchars($childHref); ?>">
                      <?php if (!empty($child['icon'])): ?>
                        <i class="bi <?= htmlspecialchars($child['icon']); ?> me-1"></i>
                      <?php endif; ?>
                      <?= htmlspecialchars($child['title'] ?? '') ?>
                    </a>
                  </li>
                <?php endforeach; ?>
              </ul>
            </li>
          <?php endif; ?>
        <?php endforeach; ?>
      </ul>

      <div class="d-flex align-items-center gap-2">
        <?php if ($auth->isAuthenticated() && $currentUser): ?>
          <?php
            $roleNames = $auth->getUserRoles($currentUser['id']);
            $roleSlugs = array_map('strtolower', $roleNames);
            $showAccountRequests = ($pendingAccountRequests ?? 0) > 0
              && (in_array('administrator', $roleSlugs, true) || in_array('pastor', $roleSlugs, true));
            $badgeBg = '#0D6EFD';
            $badgeText = '#FFFFFF';
            foreach ($roleNames as $roleName) {
                $slug = strtolower($roleName);
                if (isset($roleColorMap[$slug])) {
                    $bgCandidate = $sanitizeColor($roleColorMap[$slug]['bg'] ?? '#0D6EFD', '#0D6EFD');
                    $textCandidate = $sanitizeColor($roleColorMap[$slug]['text'] ?? '#FFFFFF', '#FFFFFF');
                    $badgeBg = $bgCandidate;
                    $badgeText = $textCandidate;
                    break;
                }
            }
          ?>
          <?php if ($showAccountRequests): ?>
            <a href="/admin/account-requests"
               class="btn btn-sm btn-warning d-flex align-items-center gap-1"
               title="Pending account requests">
              <i class="bi bi-person-arms-up"></i>
              <span><?= (int)$pendingAccountRequests ?></span>
            </a>
          <?php endif; ?>
          <?php if (!empty($sidebarUpdates)): ?>
            <?php
              $updatesDismissedFlag = !empty($updatesDismissed);
              $recentCount = (int)($sidebarUpdatesRecentCount ?? 0);
