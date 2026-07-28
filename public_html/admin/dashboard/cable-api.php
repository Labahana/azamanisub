<?php
$pageTitle = 'Cable TV API Settings';
require_once '../includes/header.php';

$admin = new Admin();
$configs = $admin->getApiConfigs();
$service_name = 'cable_tv';
$config = $configs[$service_name] ?? [];

$providerModel = new ApiProvider();
$providers = $providerModel->getProvidersByService($service_name); // Fetch filtered providers
$current_provider_id = $config['provider_id'] ?? '';

$provider_name = $config['provider_name'] ?? 'vtpass'; // Default fallback
$base_url = $config['base_url'] ?? '';
$endpoint_path = $config['endpoint_path'] ?? '/api/cable/';
$api_key = $config['api_key'] ?? '';
$api_secret = $config['api_secret'] ?? '';
$username = $config['username'] ?? '';
$status = $config['status'] ?? 'active';
$test_mode = $config['test_mode'] ?? 1;

// Prepare providers for JS
$providersJs = [];
foreach ($providers as $p) {
    $providersJs[$p['id']] = $p['base_url'];
}
?>

<div class="card api-card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h3>Cable TV API Settings</h3>
        <a href="add-provider.php" class="btn btn-sm btn-secondary">+ Add Provider</a>
    </div>

    <form class="apiSettingsForm" data-service="<?php echo $service_name; ?>">
        <input type="hidden" name="service_type" value="<?php echo $service_name; ?>">
        <div id="form-message-<?php echo $service_name; ?>"></div>
        
        <div class="form-group">
            <label>API Provider</label>
            <select name="provider_id" id="provider_select" class="form-control">
                <option value="">-- Custom / Manual --</option>
                <?php foreach ($providers as $provider): ?>
                    <option value="<?php echo $provider['id']; ?>" <?php echo ($current_provider_id == $provider['id']) ? 'selected' : ''; ?>>
                        <?php echo e($provider['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <input type="hidden" name="provider_name" id="provider_name_input" value="<?php echo e($provider_name); ?>">
        </div>

        <div class="form-group">
            <label>Base URL</label>
            <input type="url" name="base_url" class="form-control" value="<?php echo e($base_url); ?>" placeholder="https://your-provider.com" required>
            <small style="color: #666;">Provider root URL (no trailing path)</small>
        </div>

        <div class="form-group">
            <label>Endpoint Path</label>
            <input type="text" name="endpoint_path" class="form-control" value="<?php echo e($endpoint_path); ?>" placeholder="/api/cable/">
            <small style="color: #666;">Defaults to <code>/api/cable/</code>. Verify uses <code>/api/cable/verify</code>.</small>
        </div>

        <div class="form-group">
            <label>API Key / Public Key</label>
            <input type="text" name="api_key" class="form-control" value="<?php echo e($api_key); ?>">
        </div>
        <div class="form-group">
            <label>API Secret / Secret Key</label>
            <input type="password" name="api_secret" class="form-control" value="<?php echo e($api_secret); ?>">
        </div>
        <div class="form-group">
            <label>Username (if required)</label>
            <input type="text" name="username" class="form-control" value="<?php echo e($username); ?>">
        </div>
        <div class="form-group">
            <label>Status</label>
            <select name="status" class="form-control">
                <option value="active" <?php echo ($status == 'active' ? 'selected' : ''); ?>>Active</option>
                <option value="inactive" <?php echo ($status == 'inactive' ? 'selected' : ''); ?>>Inactive</option>
            </select>
        </div>
        <div class="form-group">
            <input type="hidden" name="test_mode" value="0">
        </div>
        <div class="form-group">
            <button type="submit" class="btn-submit">Save Cable TV Settings</button>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>



<script>
const providersMap = <?php echo json_encode($providersJs); ?>;
const providerSelect = document.getElementById('provider_select');
const providerNameInput = document.getElementById('provider_name_input');

providerSelect.addEventListener('change', function() {
    const selectedId = this.value;
    if (selectedId && providersMap[selectedId]) {
        providerNameInput.value = this.options[this.selectedIndex].text.trim();
    }
});

document.querySelector('.apiSettingsForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    if (providerSelect.value) {
        providerNameInput.value = providerSelect.options[providerSelect.selectedIndex].text.trim();
    }
    
    const submitBtn = this.querySelector('.btn-submit');
    submitBtn.disabled = true;
    submitBtn.textContent = 'Saving...';
    
    const formData = new FormData(this);
    const csrfToken = "<?php echo Security::generateCsrfToken(); ?>";
    formData.append('csrf_token', csrfToken);
    
    try {
        const res = await fetch('<?php echo url("ajax/admin-update-api-settings.php"); ?>', { method: 'POST', body: formData });
        const data = await res.json();
        
        if (data.success) {
            adminModal.success(data.message);
        } else {
            adminModal.error(data.message);
        }
    } catch (err) {
        adminModal.error('An unexpected error occurred.');
        console.error(err);
    } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Save Cable TV Settings';
    }
});
</script>
