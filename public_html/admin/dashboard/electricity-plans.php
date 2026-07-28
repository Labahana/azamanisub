<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/autoload.php';

Security::initSession();
Auth::requireAdmin();

$pdo = Database::getInstance();
$plans = $pdo->query(
    'SELECT ep.*, ap.name AS provider_name
     FROM electricity_plans ep
     LEFT JOIN api_providers ap ON ap.id = ep.api_provider_id
     ORDER BY ep.name'
)->fetchAll();
$activeNav = 'electricity-plans';
$pageTitle = 'Electricity';

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-6">
    <p class="text-slate-500 text-sm"><?= count($plans) ?> disco<?= count($plans) === 1 ? '' : 's' ?></p>
    <a href="<?= url('admin/dashboard/add-electricity-plan.php') ?>" class="btn-primary">Add Electricity Plan</a>
</div>

<div class="glass-card p-5 overflow-x-auto">
    <?php if (!$plans): ?>
        <p class="text-slate-400 text-sm text-center py-8">No electricity discos yet. Click <strong>Add Electricity Plan</strong> to create one.</p>
    <?php else: ?>
    <table class="w-full text-sm">
        <thead class="text-slate-400 border-b border-slate-200">
            <tr>
                <th class="text-left py-2">Disco</th>
                <th class="text-left py-2">Service ID</th>
                <th class="text-left py-2">Min Amount</th>
                <th class="text-left py-2">Provider</th>
                <th class="text-left py-2">Status</th>
                <th class="text-left py-2">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($plans as $p): ?>
            <tr class="border-b border-slate-200">
                <td class="py-2"><?= e($p['name']) ?></td>
                <td class="py-2 font-mono text-xs"><?= e($p['service_id']) ?></td>
                <td class="py-2"><?= format_money((float) $p['min_amount']) ?></td>
                <td class="py-2"><?= e($p['provider_name'] ?? '—') ?></td>
                <td class="py-2"><?= $p['is_active'] ? 'Active' : 'Inactive' ?></td>
                <td class="py-2">
                    <div class="table-actions">
                        <a href="<?= url('admin/dashboard/edit-electricity-plan.php?id=' . (int) $p['id']) ?>" class="table-action-link">Edit</a>
                        <form data-ajax-form action="<?= url('admin/ajax/delete-plan.php') ?>" method="post" data-reload
                              data-confirm-title="Delete Electricity Plan"
                              data-confirm-message="Delete “<?= e($p['name']) ?>”? This cannot be undone."
                              class="inline">
                            <?= Security::csrfField() ?>
                            <input type="hidden" name="type" value="electricity">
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
<?php require dirname(__DIR__) . '/includes/footer.php';
