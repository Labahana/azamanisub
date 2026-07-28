<?php
$pageTitle = 'Electricity API Settings';
require_once '../includes/header.php';

$admin = new Admin();
$configs = $admin->getApiConfigs();
$service_name = 'electricity';
$config = $configs[$service_name] ?? [];

$providerModel = new ApiProvider();
$providers = $providerModel->getProvidersByService($service_name);
$current_provider_id = $config['provider_id'] ?? '';

$provider_name = $config['provider_name'] ?? 'vtpass'; 
$base_url = $config['base_url'] ?? '';
$endpoint_path = $config['endpoint_path'] ?? '/api/electricity/';
$api_key = $config['api_key'] ?? '';
$api_secret = $config['api_secret'] ?? '';
$username = $config['username'] ?? '';
$status = $config['status'] ?? 'active';
$test_mode = $config['test_mode'] ?? 1;

$providersJs = [];
foreach ($providers as $p) {
    $providersJs[$p['id']] = $p['base_url'];
}
?>

<div class="card api-card">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h3>Electricity API Settings</h3>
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
            <small style="color: #666;">Provider root only — e.g. <code>https://api.example.com</code>. Use <strong>https</strong> (not http) to avoid redirects. Do <strong>not</strong> include <code>/api/electricity</code> here.</small>
        </div>

        <div class="form-group">
            <label>Endpoint Path</label>
            <input type="text" name="endpoint_path" class="form-control" value="<?php echo e($endpoint_path); ?>" placeholder="/api/electricity/">
            <small style="color: #666;">Purchase path: <code>/api/electricity/</code>. Verify is auto-built as <code>/api/electricity/verify</code>.</small>
        </div>

        <div class="form-group">
            <label>API Key / Public Key</label>
            <input type="text" name="api_key" class="form-control" value="<?php echo e($api_key); ?>" placeholder="Same key used for airtime/data on your provider">
            <small style="color: #666;">Required. Paste the key only — not <code>Token ...</code>. Sent as <code>Authorization: Token YOUR_KEY</code>.</small>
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
            <button type="submit" class="btn-submit">Save Electricity Settings</button>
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
        submitBtn.textContent = 'Save Electricity Settings';
    }
});
</script>
