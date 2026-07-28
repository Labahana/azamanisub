<?php
// Handle AJAX actions BEFORE loading header (to avoid HTML output in JSON)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Bootstrap the app without header output
    if (!defined('APP_RUNNING')) {
        require_once '../config/config.php';
        require_once '../config/constants.php';
        require_once '../config/autoload.php';
        require_once '../includes/helpers.php';
    }
    
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    header('Content-Type: application/json');
    
    if (!Auth::isLoggedIn()) {
        echo json_encode(['success' => false, 'message' => 'Not logged in']);
        exit;
    }
    
    $auth = new Auth();
    $currentUser = $auth->user();
    $userId = $currentUser['id'];
    $pdo = Database::getInstance()->getConnection();
    
    if (!Security::validateCsrfToken()) {
        echo json_encode(['success' => false, 'message' => 'Invalid security token']);
        exit;
    }
    
    $action = $_POST['action'];
    
    if ($action === 'generate') {
        $keyName = filter_input(INPUT_POST, 'key_name', FILTER_SANITIZE_STRING) ?: 'My API Key';
        try {
            $result = ResellerAPI::generateApiKey($userId, $keyName);
            
            // Auto-upgrade user to Reseller role upon generating their first key
            // This ensures they get the API pricing
            $upgradeStmt = $pdo->prepare("UPDATE users SET role = 'reseller' WHERE id = ? AND role = 'user'");
            $upgradeStmt->execute([$userId]);
            
            echo json_encode($result);
        } catch (Exception $e) {
            error_log("API Key Generation Error: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }
    
    if ($action === 'toggle') {
        $keyId = filter_input(INPUT_POST, 'key_id', FILTER_VALIDATE_INT);
        $status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING);
        
        $stmt = $pdo->prepare("UPDATE reseller_api_keys SET status = ? WHERE id = ? AND user_id = ?");
        $result = $stmt->execute([$status, $keyId, $userId]);
        echo json_encode(['success' => $result]);
        exit;
    }
    
    if ($action === 'delete') {
        $keyId = filter_input(INPUT_POST, 'key_id', FILTER_VALIDATE_INT);
        $stmt = $pdo->prepare("UPDATE reseller_api_keys SET status = 'revoked' WHERE id = ? AND user_id = ?");
        $result = $stmt->execute([$keyId, $userId]);
        echo json_encode(['success' => $result]);
        exit;
    }
    
    if ($action === 'regenerate_secret') {
        $keyId = filter_input(INPUT_POST, 'key_id', FILTER_VALIDATE_INT);
        $newSecret = 'sk_' . bin2hex(random_bytes(28));
        $stmt = $pdo->prepare("UPDATE reseller_api_keys SET secret_key = ? WHERE id = ? AND user_id = ?");
        $result = $stmt->execute([$newSecret, $keyId, $userId]);
        echo json_encode(['success' => $result, 'secret_key' => $newSecret]);
        exit;
    }
    
    exit;
}

// Regular page load
$pageTitle = 'API Keys';
require_once 'includes/header.php';

$userId = $currentUser['id'];
$pdo = Database::getInstance()->getConnection();

// Fetch user's API keys
$stmt = $pdo->prepare("SELECT * FROM reseller_api_keys WHERE user_id = ? AND status != 'revoked' ORDER BY created_at DESC");
$stmt->execute([$userId]);
$apiKeys = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Data Plans
$dataPlans = $pdo->query("
    SELECT dp.*, n.name as network_name, n.id as network_id 
    FROM data_plans dp 
    JOIN networks n ON dp.network_id = n.id 
    WHERE dp.status = 'active' 
    ORDER BY n.name, dp.price ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Fetch Cable Plans
$cablePlans = $pdo->query("
    SELECT cp.*, p.name as provider_name 
    FROM cable_plans cp 
    JOIN cable_providers p ON cp.provider_id = p.id 
    WHERE cp.status = 'active' 
    ORDER BY p.name, cp.price ASC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
.api-keys-container { max-width: 900px; margin: 0 auto; }
.api-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
.btn-generate { background: var(--primary-color); color: white; padding: 12px 24px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; }
.btn-generate:hover { background: var(--primary-hover, #005bb5); }
.api-card { background: white; border-radius: 12px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
.api-card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
.api-card h3 { margin: 0; font-size: 18px; }
.api-status { padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
.api-status.active { background: #d4edda; color: #155724; }
.api-status.inactive { background: #fff3cd; color: #856404; }
.key-field { background: #f8f9fa; padding: 12px 15px; border-radius: 8px; font-family: monospace; word-break: break-all; margin: 10px 0; display: flex; justify-content: space-between; align-items: center; }
.key-value { flex: 1; }
.key-label { font-size: 12px; color: #6c757d; margin-bottom: 5px; }
.btn-copy { background: var(--primary-color); color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 12px; }
.api-actions { display: flex; gap: 10px; margin-top: 15px; padding-top: 15px; border-top: 1px solid #eee; }
.btn-action { padding: 8px 16px; border-radius: 6px; border: none; cursor: pointer; font-size: 13px; }
.btn-danger { background: #dc3545; color: white; }
.btn-secondary { background: #6c757d; color: white; }
.no-keys { text-align: center; padding: 50px 20px; background: #f8f9fa; border-radius: 12px; }
.no-keys p { color: #6c757d; margin-bottom: 20px; }
.docs-link { margin-top: 20px; text-align: center; }
.docs-link a { color: var(--primary-color); text-decoration: none; font-weight: 600; }
.modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; justify-content: center; align-items: center; }
.modal.show { display: flex; }
.modal-content { background: white; padding: 30px; border-radius: 12px; max-width: 400px; width: 90%; }
.modal-content h3 { margin-top: 0; }
.form-group { margin-bottom: 15px; }
.form-group label { display: block; margin-bottom: 5px; font-weight: 500; }
.form-group input { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; }
.modal-actions { display: flex; gap: 10px; margin-top: 20px; }
.modal-actions button { flex: 1; padding: 12px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; }
.btn-primary { background: var(--primary-color); color: white; }
.btn-cancel { background: #e9ecef; color: #495057; }
.usage-stats { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-top: 10px; }
.stat-item { font-size: 13px; color: #6c757d; }
</style>

<div class="page-header">
    <h1>🔑 API Keys</h1>
    <p>Manage your reseller API credentials</p>
</div>

<div class="api-keys-container">
    <div class="api-header">
        <div>
            <strong><?php echo count($apiKeys); ?>/3</strong> keys created
        </div>
        <?php if (count($apiKeys) < 3): ?>
        <button class="btn-generate" onclick="showGenerateModal()">+ Generate New Key</button>
        <?php endif; ?>
    </div>

    <?php if (empty($apiKeys)): ?>
    <div class="no-keys">
        <h3>🚀 Get Started with API Integration</h3>
        <p>Generate your first API key to start integrating with our services programmatically.</p>
        <button class="btn-generate" onclick="showGenerateModal()">Generate API Key</button>
    </div>
    <?php else: ?>
    
    <?php foreach ($apiKeys as $key): ?>
    <div class="api-card" data-key-id="<?php echo $key['id']; ?>">
        <div class="api-card-header">
            <h3><?php echo e($key['name']); ?></h3>
            <span class="api-status <?php echo $key['status']; ?>"><?php echo ucfirst($key['status']); ?></span>
        </div>
        
        <div class="key-field">
            <div class="key-value">
                <div class="key-label">API Key</div>
                <code><?php echo e($key['api_key']); ?></code>
            </div>
            <button class="btn-copy" onclick="copyToClipboard('<?php echo e($key['api_key']); ?>')">Copy</button>
        </div>
        
        <div class="key-field">
            <div class="key-value">
                <div class="key-label">Secret Key</div>
                <code>••••••••••••••••<?php echo substr($key['secret_key'], -8); ?></code>
            </div>
            <button class="btn-copy" onclick="regenerateSecret(<?php echo $key['id']; ?>)">Regenerate</button>
        </div>
        
        <div class="usage-stats">
            <div class="stat-item">📊 Requests: <?php echo number_format($key['request_count']); ?></div>
            <div class="stat-item">🕐 Last used: <?php echo $key['last_used_at'] ? date('M j, Y', strtotime($key['last_used_at'])) : 'Never'; ?></div>
        </div>
        
        <div class="api-actions">
            <?php if ($key['status'] === 'active'): ?>
            <button class="btn-action btn-secondary" onclick="toggleKey(<?php echo $key['id']; ?>, 'inactive')">Disable</button>
            <?php else: ?>
            <button class="btn-action btn-primary" onclick="toggleKey(<?php echo $key['id']; ?>, 'active')">Enable</button>
            <?php endif; ?>
            <button class="btn-action btn-danger" onclick="deleteKey(<?php echo $key['id']; ?>)">Delete</button>
        </div>
    </div>
    <?php endforeach; ?>
    
    <?php endif; ?>
    
    <div class="docs-link">
        <a href="<?php echo url('docs/api.php'); ?>">📚 View API Documentation →</a>
    </div>

    <!-- Pricing Tables -->
    <div style="margin-top: 50px;">
        <h2 style="margin-bottom: 20px;">💼 API Pricing & Plans</h2>
        
        <!-- Data Plans Tables (Grouped by Network) -->
        <h3 style="margin-bottom: 15px;">Data Plans</h3>
        
        <?php
        // Group plans by network
        $groupedPlans = [];
        foreach ($dataPlans as $plan) {
            $groupedPlans[$plan['network_name']][] = $plan;
        }
        ?>

        <?php foreach ($groupedPlans as $networkName => $plans): ?>
        <h4 style="margin: 20px 0 10px; color: var(--primary-color);"><?php echo e($networkName); ?></h4>
        <div class="card" style="padding: 0; overflow: hidden; border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.05); border-radius: 12px; margin-bottom: 20px;">
            <div class="table-responsive">
                <table class="table" style="width: 100%; border-collapse: collapse;">
                    <thead style="background: #f8f9fa;">
                        <tr>
                            <th style="padding: 15px; text-align: left; border-bottom: 2px solid #eee;">PlanId</th>
                            <th style="padding: 15px; text-align: left; border-bottom: 2px solid #eee;">Plan</th>
                            <th style="padding: 15px; text-align: left; border-bottom: 2px solid #eee;">Price (₦)</th>
                            <th style="padding: 15px; text-align: left; border-bottom: 2px solid #eee;">API (₦)</th>
                            <th style="padding: 15px; text-align: left; border-bottom: 2px solid #eee;">Reseller (₦)</th>
                            <th style="padding: 15px; text-align: left; border-bottom: 2px solid #eee;">Validity</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($plans as $plan): ?>
                        <tr style="border-bottom: 1px solid #eee;">
                            <td style="padding: 12px 15px; font-family: monospace;"><?php echo $plan['id']; ?></td>
                            <td style="padding: 12px 15px; font-weight: 500;"><?php echo e($plan['name']); ?></td>
                            <td style="padding: 12px 15px;"><?php echo number_format($plan['price'], 2); ?></td>
                            <td style="padding: 12px 15px; font-weight: bold; color: var(--success-color, #28a745);">
                                <?php echo number_format($plan['api_price'] > 0 ? $plan['api_price'] : $plan['price'], 2); ?>
                            </td>
                            <td style="padding: 12px 15px; font-weight: bold; color: var(--success-color, #28a745);">
                                <?php echo number_format($plan['api_price'] > 0 ? $plan['api_price'] : $plan['price'], 2); ?>
                            </td>
                            <td style="padding: 12px 15px;"><?php echo e($plan['validity']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endforeach; ?>

        <!-- Cable Plans Table -->
        <h3 style="margin-bottom: 15px;">Cable TV Plans</h3>
        <div class="card" style="padding: 0; overflow: hidden; border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.05); border-radius: 12px;">
            <div class="table-responsive">
                <table class="table" style="width: 100%; border-collapse: collapse;">
                    <thead style="background: #f8f9fa;">
                        <tr>
                            <th style="padding: 15px; text-align: left; border-bottom: 2px solid #eee;">PlanId</th>
                            <th style="padding: 15px; text-align: left; border-bottom: 2px solid #eee;">Plan</th>
                            <th style="padding: 15px; text-align: left; border-bottom: 2px solid #eee;">Provider</th>
                            <th style="padding: 15px; text-align: left; border-bottom: 2px solid #eee;">Price (₦)</th>
                            <th style="padding: 15px; text-align: left; border-bottom: 2px solid #eee;">API (₦)</th>
                            <th style="padding: 15px; text-align: left; border-bottom: 2px solid #eee;">Reseller (₦)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($cablePlans)): ?>
                        <tr><td colspan="6" style="padding: 20px; text-align: center; color: #6c757d;">No cable plans available.</td></tr>
                        <?php else: ?>
                            <?php foreach ($cablePlans as $plan): ?>
                            <tr style="border-bottom: 1px solid #eee;">
                                <td style="padding: 12px 15px; font-family: monospace;"><?php echo $plan['id']; ?></td>
                                <td style="padding: 12px 15px; font-weight: 500;"><?php echo e($plan['name']); ?></td>
                                <td style="padding: 12px 15px;"><?php echo e($plan['provider_name']); ?></td>
                                <td style="padding: 12px 15px;"><?php echo number_format($plan['price'], 2); ?></td>
                                <td style="padding: 12px 15px; font-weight: bold; color: var(--success-color, #28a745);">
                                    <?php echo number_format($plan['api_price'] > 0 ? $plan['api_price'] : $plan['price'], 2); ?>
                                </td>
                                <td style="padding: 12px 15px; font-weight: bold; color: var(--success-color, #28a745);">
                                    <?php echo number_format($plan['api_price'] > 0 ? $plan['api_price'] : $plan['price'], 2); ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Generate Key Modal -->
<div class="modal" id="generateModal">
    <div class="modal-content">
        <h3>Generate New API Key</h3>
        <form id="generateForm">
            <?php Security::getCsrfInput(); ?>
            <input type="hidden" name="action" value="generate">
            <div class="form-group">
                <label>Key Name</label>
                <input type="text" name="key_name" placeholder="e.g., Production Key" required>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="hideGenerateModal()">Cancel</button>
                <button type="submit" class="btn-primary">Generate</button>
            </div>
        </form>
    </div>
</div>

<!-- Secret Key Display Modal -->
<div class="modal" id="secretModal">
    <div class="modal-content">
        <h3>⚠️ Save Your Secret Key</h3>
        <p style="color: #dc3545; font-size: 14px;">This is the only time you'll see this secret key. Save it securely!</p>
        <div class="key-field" style="background: #fff3cd;">
            <code id="newSecretKey"></code>
        </div>
        <div class="modal-actions">
            <button class="btn-primary" onclick="copyNewSecret()">Copy & Close</button>
        </div>
    </div>
</div>

<script>
function showGenerateModal() {
    document.getElementById('generateModal').classList.add('show');
}

function hideGenerateModal() {
    document.getElementById('generateModal').classList.remove('show');
}

document.getElementById('generateForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    
    try {
        const res = await fetch('', { method: 'POST', body: formData });
        const data = await res.json();
        
        if (data.success) {
            // Show secret key modal
            document.getElementById('newSecretKey').textContent = data.secret_key;
            hideGenerateModal();
            document.getElementById('secretModal').classList.add('show');
        } else {
            alert(data.message || 'Failed to generate key');
        }
    } catch (err) {
        alert('Error generating key');
    }
});

function copyNewSecret() {
    const secret = document.getElementById('newSecretKey').textContent;
    navigator.clipboard.writeText(secret);
    document.getElementById('secretModal').classList.remove('show');
    location.reload();
}

function copyToClipboard(text) {
    navigator.clipboard.writeText(text);
    alert('Copied to clipboard!');
}

async function toggleKey(keyId, status) {
    const formData = new FormData();
    formData.append('action', 'toggle');
    formData.append('key_id', keyId);
    formData.append('status', status);
    formData.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
    
    const res = await fetch('', { method: 'POST', body: formData });
    const data = await res.json();
    if (data.success) location.reload();
}

async function deleteKey(keyId) {
    if (!confirm('Are you sure you want to delete this API key?')) return;
    
    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('key_id', keyId);
    formData.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
    
    const res = await fetch('', { method: 'POST', body: formData });
    const data = await res.json();
    if (data.success) location.reload();
}

async function regenerateSecret(keyId) {
    if (!confirm('Regenerate secret key? This will invalidate the old secret.')) return;
    
    const formData = new FormData();
    formData.append('action', 'regenerate_secret');
    formData.append('key_id', keyId);
    formData.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
    
    const res = await fetch('', { method: 'POST', body: formData });
    const data = await res.json();
    if (data.success) {
        document.getElementById('newSecretKey').textContent = data.secret_key;
        document.getElementById('secretModal').classList.add('show');
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>
