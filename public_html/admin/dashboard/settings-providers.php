<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/autoload.php';

Security::initSession();
Auth::requireAdmin();

$pdo = Database::getInstance();
$providers = $pdo->query(
    'SELECT * FROM api_providers ORDER BY name ASC, priority ASC'
)->fetchAll();

$activeNav         = 'settings';
$settingsActiveKey = 'providers';
$pageTitle         = 'Providers';

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="max-w-5xl">
    <?php require dirname(__DIR__) . '/includes/settings-back.php'; ?>

    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-4">
        <p class="text-slate-500 text-sm"><?= count($providers) ?> provider<?= count($providers) === 1 ? '' : 's' ?></p>
        <a href="<?= url('admin/dashboard/add-api-provider.php') ?>" class="btn-primary">Add API Provider</a>
    </div>

    <div class="glass-card p-5 overflow-x-auto">
        <?php if (!$providers): ?>
            <p class="text-slate-400 text-sm text-center py-8">
                No API providers yet. Click <strong>Add API Provider</strong> to register one.
            </p>
        <?php else: ?>
        <table class="w-full text-sm">
            <thead class="text-slate-400 border-b border-slate-200">
                <tr>
                    <th class="text-left py-2">Provider Name</th>
                    <th class="text-left py-2">API URL</th>
                    <th class="text-left py-2">Supported Services</th>
                    <th class="text-left py-2">Status</th>
                    <th class="text-left py-2">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($providers as $p):
                $services = api_provider_services_list($p);
            ?>
                <tr class="border-b border-slate-200">
                    <td class="py-2 font-medium"><?= e($p['name']) ?></td>
                    <td class="py-2 text-slate-500 max-w-xs truncate" title="<?= e(provider_summary_url($p)) ?>">
                        <?= e(provider_summary_url($p)) ?>
                    </td>
                    <td class="py-2">
                        <div class="flex flex-wrap gap-1">
                            <?php if ($services): ?>
                                <?php foreach ($services as $svc): ?>
                                    <span class="inline-block px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-600 text-xs font-medium">
                                        <?= e(API_PROVIDER_SERVICES[$svc] ?? ucfirst($svc)) ?>
                                    </span>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span class="text-slate-400">—</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="py-2"><?= $p['is_active'] ? 'Active' : 'Inactive' ?></td>
                    <td class="py-2">
                        <div class="table-actions">
                            <a href="<?= url('admin/dashboard/edit-api-provider.php?id=' . (int) $p['id']) ?>" class="table-action-link">Edit</a>
                            <form data-ajax-form action="<?= url('admin/ajax/delete-provider.php') ?>" method="post" data-reload
                                  data-confirm-title="Delete Provider"
                                  data-confirm-message="Delete “<?= e($p['name']) ?>”? This cannot be undone."
                                  class="inline">
                                <?= Security::csrfField() ?>
                                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                <button type="submit" class="table-action-delete">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php';
