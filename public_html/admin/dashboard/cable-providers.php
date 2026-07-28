<?php
$pageTitle = 'Cable TV Providers';
require_once '../includes/header.php';

$admin = new Admin();
$providers = $admin->getCableProviders();
?>

<div class="page-header-flex">
    <h1>Cable TV Providers</h1>
</div>

<p style="margin-bottom: 20px; color: #666;">
    Manage cable networks shown to users (DStv, GOtv, StarTimes, ShowMax). Names are matched to provider API labels automatically.
</p>

<div class="card" style="margin-bottom: 24px;">
    <h3>Add Provider</h3>
    <form id="addProviderForm" class="row" style="gap: 12px; align-items: end;">
        <?php Security::getCsrfInput(); ?>
        <div class="form-group" style="flex: 1; margin-bottom: 0;">
            <label>Provider Name</label>
            <input type="text" name="name" class="form-control" required placeholder="e.g. dstv">
        </div>
        <button type="submit" class="btn-submit">Add Provider</button>
    </form>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($providers)): ?>
                    <tr><td colspan="2" class="text-center">No cable providers found.</td></tr>
                <?php else: ?>
                    <?php foreach ($providers as $provider): ?>
                        <tr>
                            <td>
                                <form class="editProviderForm" data-id="<?php echo e($provider['id']); ?>">
                                    <input type="text" name="name" class="form-control" value="<?php echo e($provider['name']); ?>" required>
                                </form>
                            </td>
                            <td style="white-space: nowrap;">
                                <button type="button" class="btn-secondary save-provider-btn" data-id="<?php echo e($provider['id']); ?>">Save</button>
                                <button type="button" class="btn-danger delete-provider-btn" data-id="<?php echo e($provider['id']); ?>" data-name="<?php echo e($provider['name']); ?>">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
const csrfToken = '<?php echo Security::generateCsrfToken(); ?>';

document.getElementById('addProviderForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    formData.append('action', 'create');
    formData.append('csrf_token', csrfToken);

    try {
        const res = await fetch('<?php echo url("ajax/admin-save-cable-provider.php"); ?>', { method: 'POST', body: formData });
        const data = await res.json();
        if (data.success) {
            adminModal.success(data.message, { onClose: () => location.reload() });
        } else {
            adminModal.error(data.message);
        }
    } catch (err) {
        adminModal.error('Network error.');
    }
});

document.querySelectorAll('.save-provider-btn').forEach(btn => {
    btn.addEventListener('click', async function() {
        const id = this.dataset.id;
        const form = document.querySelector(`.editProviderForm[data-id="${id}"]`);
        const formData = new FormData(form);
        formData.append('action', 'update');
        formData.append('id', id);
        formData.append('csrf_token', csrfToken);

        try {
            const res = await fetch('<?php echo url("ajax/admin-save-cable-provider.php"); ?>', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) adminModal.success(data.message);
            else adminModal.error(data.message);
        } catch (err) {
            adminModal.error('Network error.');
        }
    });
});

document.querySelectorAll('.delete-provider-btn').forEach(btn => {
    btn.addEventListener('click', async function() {
        const confirmed = await adminModal.confirm({
            title: 'Delete Provider',
            message: `Delete "${this.dataset.name}"? Plans linked to it may break.`,
            type: 'danger',
            confirmText: 'Delete'
        });
        if (!confirmed) return;

        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', this.dataset.id);
        formData.append('csrf_token', csrfToken);

        try {
            const res = await fetch('<?php echo url("ajax/admin-save-cable-provider.php"); ?>', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) {
                adminModal.success(data.message, { onClose: () => location.reload() });
            } else {
                adminModal.error(data.message);
            }
        } catch (err) {
            adminModal.error('Network error.');
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
