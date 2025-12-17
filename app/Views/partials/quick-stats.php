<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Views
 * @brief    View for quick-stats.
 */
$quickStatsData = $quickStatsData ?? $stats ?? [];
$quickStatsClosable = $quickStatsClosable ?? false;
$quickStatsWrap = $quickStatsWrap ?? true;

if (!function_exists('render_quick_stats_list')) {
    function render_quick_stats_list(array $data): void
    {
        ?>
        <ul class="list-group list-group-flush">
            <li class="list-group-item d-flex justify-content-between">
                <span>Registered Users</span>
                <strong><?= (int)($data['users'] ?? 0) ?></strong>
            </li>
            <li class="list-group-item d-flex justify-content-between">
                <span>Published Pages</span>
                <strong><?= (int)($data['pages'] ?? 0) ?></strong>
            </li>
            <li class="list-group-item d-flex justify-content-between">
                <span>Active Roles</span>
                <strong><?= (int)($data['roles'] ?? 0) ?></strong>
            </li>
            <li class="list-group-item d-flex justify-content-between">
                <span>Authenticated Users Online</span>
                <strong><?= (int)($data['active'] ?? 0) ?></strong>
            </li>
            <li class="list-group-item d-flex justify-content-between align-items-center">
                <span>Pending Account Requests</span>
                <strong>
                    <?php if (!empty($data['pending_requests'])): ?>
                        <a href="/admin/account-requests" class="text-decoration-none">
                            <?= (int)$data['pending_requests'] ?>
                        </a>
                    <?php else: ?>
                        0
                    <?php endif; ?>
                </strong>
            </li>
        </ul>
        <?php
    }
}
?>

<?php if (!empty($quickStatsData)): ?>
    <?php if ($quickStatsWrap): ?>
        <div class="card shadow-sm" data-quick-stats>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="card-title mb-0">Quick Stats</h5>
                    <?php if ($quickStatsClosable): ?>
                        <button type="button" class="btn-close" aria-label="Close" data-close-quick-stats></button>
                    <?php endif; ?>
                </div>
                <?php render_quick_stats_list($quickStatsData); ?>
            </div>
        </div>
    <?php else: ?>
        <?php render_quick_stats_list($quickStatsData); ?>
    <?php endif; ?>
<?php endif; ?>

<?php if ($quickStatsClosable && empty($GLOBALS['quick_stats_script_loaded'])): ?>
    <?php $GLOBALS['quick_stats_script_loaded'] = true; ?>
    <script>
        (function () {
            document.addEventListener('click', function (event) {
                const trigger = event.target.closest('[data-close-quick-stats]');
                if (!trigger) {
                    return;
                }
                const panel = trigger.closest('[data-quick-stats]');
                if (panel) {
                    panel.classList.add('d-none');
                }
                fetch('/session/quick-stats', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: 'hidden=1'
                }).catch(() => {});
            }, { once: false });
        })();
    </script>
<?php endif; ?>

