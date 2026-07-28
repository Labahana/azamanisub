<?php
$pageTitle = 'Electricity DISCOs';
require_once '../includes/header.php';

$admin = new Admin();
$discos = $admin->getElectricityDiscos();
?>

<div class="page-header-flex">
    <h1>Electricity DISCOs</h1>
    <a href="#add-disco" class="btn-submit">Add DISCO</a>
</div>

<p style="margin-bottom: 20px; color: #666;">
    Set the provider API code for each disco (e.g. <code>ikedc</code>, <code>ekedc</code>). Slugs like <code>ikeja-electric</code> are auto-mapped if you prefer.
</p>

<div class="card" id="add-disco" style="margin-bottom: 24px;">
    <h3>Add DISCO</h3>
    <form id="addDiscoForm">
        <?php Security::getCsrfInput(); ?>
        <div class="form-group">
            <label>Display Name</label>
            <input type="text" name="name" class="form-control" required placeholder="e.g. Ikeja Electric">
        </div>
        <div class="form-group">
            <label>Provider API Code</label>
            <input type="text" name="code" class="form-control" required placeholder="e.g. ikedc">
            <small style="color: #666;">Sent to your provider as <code>provider_code</code></small>
        </div>
        <div class="form-group">
            <label>Status</label>
            <select name="status" class="form-control">
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select>
        </div>
        <button type="submit" class="btn-submit">Add DISCO</button>
    </form>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>API Code</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($discos)): ?>
                    <tr><td colspan="4" class="text-center">No DISCOs found.</td></tr>
                <?php else: ?>
                    <?php foreach ($discos as $disco): ?>
                        <tr>
                            <td colspan="4" style="padding: 0;">
                                <form class="editDiscoForm" data-id="<?php echo e($disco['id']); ?>" style="display: contents;">
                                    <td style="padding: 12px;">
                                        <input type="text" name="name" class="form-control" value="<?php echo e($disco['name']); ?>" required>
                                    </td>
                                    <td style="padding: 12px;">
                                        <input type="text" name="code" class="form-control" value="<?php echo e($disco['code']); ?>" required>
                                    </td>
                                    <td style="padding: 12px;">
                                        <select name="status" class="form-control">
                                            <option value="active" <?php echo ($disco['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                                            <option value="inactive" <?php echo ($disco['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                        </select>
                                    </td>
                                    <td style="padding: 12px; white-space: nowrap;">
                                        <button type="button" class="btn-secondary save-disco-btn" data-id="<?php echo e($disco['id']); ?>">Save</button>
                                        <button type="button" class="btn-danger delete-disco-btn" data-id="<?php echo e($disco['id']); ?>" data-name="<?php echo e($disco['name']); ?>">Delete</button>
                                    </td>
                                </form>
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

document.getElementById('addDiscoForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    formData.append('action', 'create');
    formData.append('csrf_token', csrfToken);

    try {
        const res = await fetch('<?php echo url("ajax/admin-save-electricity-disco.php"); ?>', { method: 'POST', body: formData });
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

document.querySelectorAll('.save-disco-btn').forEach(btn => {
    btn.addEventListener('click', async function() {
        const id = this.dataset.id;
        const form = document.querySelector(`.editDiscoForm[data-id="${id}"]`);
        const formData = new FormData(form);
        formData.append('action', 'update');
        formData.append('id', id);
        formData.append('csrf_token', csrfToken);

        try {
            const res = await fetch('<?php echo url("ajax/admin-save-electricity-disco.php"); ?>', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.success) adminModal.success(data.message);
            else adminModal.error(data.message);
        } catch (err) {
            adminModal.error('Network error.');
        }
    });
});

document.querySelectorAll('.delete-disco-btn').forEach(btn => {
    btn.addEventListener('click', async function() {
        const confirmed = await adminModal.confirm({
            title: 'Delete DISCO',
            message: `Delete "${this.dataset.name}"?`,
            type: 'danger',
            confirmText: 'Delete'
        });
        if (!confirmed) return;

        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', this.dataset.id);
        formData.append('csrf_token', csrfToken);

        try {
            const res = await fetch('<?php echo url("ajax/admin-save-electricity-disco.php"); ?>', { method: 'POST', body: formData });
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
