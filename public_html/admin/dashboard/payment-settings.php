<?php
$pageTitle = 'Payment Gateway Settings';
require_once '../includes/header.php';

$paymentGateway = new PaymentGateway();
$gateways = $paymentGateway->getAllGateways();

// Build gateway list for tabs
$gatewayNames = array_column($gateways, 'name');
$firstGateway = $gatewayNames[0] ?? '';
?>

<!-- Header -->
<div class="cred-profile-card">
    <div class="cred-avatar">💳</div>
    <div class="cred-profile-info">
        <h2>Payment Gateways</h2>
        <p>Configure and manage your payment providers</p>
    </div>
</div>

<?php if (empty($gateways)): ?>
    <div class="cred-section-card" style="text-align: center; padding: 48px;">
        <div style="font-size: 48px; margin-bottom: 16px;">💳</div>
        <h3>No Payment Gateways Found</h3>
        <p style="color: #94a3b8;">Add payment gateway records to your database to configure them here.</p>
    </div>
<?php else: ?>

<!-- Gateway Tabs -->
<div class="cred-tabs">
    <?php foreach ($gateways as $i => $gw): ?>
        <button class="cred-tab <?php echo $i === 0 ? 'active' : ''; ?>" data-tab="gw-<?php echo e($gw['name']); ?>">
            <span><?php echo $gw['name'] === 'monnify' ? '🟢' : ($gw['name'] === 'paystack' ? '🔵' : ($gw['name'] === 'paymentpoint' ? '🟣' : '⚪')); ?></span>
            <?php echo e($gw['title']); ?>
            <?php if ($gw['status'] === 'active'): ?>
                <span style="width: 8px; height: 8px; background: #10b981; border-radius: 50%; display: inline-block; margin-left: 4px;"></span>
            <?php endif; ?>
        </button>
    <?php endforeach; ?>
</div>

<div class="cred-tab-content">
    <?php foreach ($gateways as $i => $gateway): ?>
    <div class="cred-pane <?php echo $i === 0 ? 'active' : ''; ?>" id="tab-gw-<?php echo e($gateway['name']); ?>">
        <div class="cred-section-card">
            <div class="cred-section-header">
                <div class="cred-section-icon" style="font-size: 28px;">
                    <?php echo $gateway['name'] === 'monnify' ? '🟢' : ($gateway['name'] === 'paystack' ? '🔵' : ($gateway['name'] === 'paymentpoint' ? '🟣' : '⚙️')); ?>
                </div>
                <div style="flex: 1;">
                    <h3><?php echo e($gateway['title']); ?></h3>
                    <p>Configure your <?php echo e($gateway['title']); ?> integration</p>
                </div>
                <span class="status <?php echo e($gateway['status']); ?>"><?php echo ucfirst($gateway['status']); ?></span>
            </div>

            <form class="gateway-form" data-name="<?php echo e($gateway['name']); ?>">
                <input type="hidden" name="name" value="<?php echo e($gateway['name']); ?>">

                <div class="cred-form-group">
                    <label>Status</label>
                    <select name="status" class="cred-input">
                        <option value="active" <?php echo ($gateway['status'] == 'active' ? 'selected' : ''); ?>>✅ Active</option>
                        <option value="inactive" <?php echo ($gateway['status'] == 'inactive' ? 'selected' : ''); ?>>⛔ Inactive</option>
                    </select>
                </div>

                <div class="cred-form-group">
                    <label>API Key / Public Key</label>
                    <input type="text" name="api_key" class="cred-input" value="<?php echo e($gateway['api_key']); ?>" placeholder="pk_live_...">
                </div>

                <div class="cred-form-group">
                    <label>Secret Key</label>
                    <div class="cred-input-wrapper">
                        <input type="password" name="secret_key" id="secret_<?php echo $gateway['name']; ?>" class="cred-input" value="<?php echo e($gateway['secret_key']); ?>" placeholder="sk_live_...">
                        <button type="button" class="cred-toggle-pw" onclick="toggleSecretKey('secret_<?php echo $gateway['name']; ?>', this)">👁️</button>
                    </div>
                </div>

                <?php if ($gateway['name'] == 'monnify'): ?>
                    <div class="cred-form-group">
                        <label>Contract Code</label>
                        <input type="text" name="contract_code" class="cred-input" value="<?php echo e($gateway['contract_code']); ?>" placeholder="Your Monnify Contract Code">
                    </div>
                    <div class="cred-form-group">
                        <label>Base URL</label>
                        <select name="base_url" class="cred-input">
                            <option value="https://sandbox.monnify.com" <?php echo ($gateway['base_url'] == 'https://sandbox.monnify.com') ? 'selected' : ''; ?>>🧪 Sandbox (Testing)</option>
                            <option value="https://api.monnify.com" <?php echo ($gateway['base_url'] == 'https://api.monnify.com') ? 'selected' : ''; ?>>🚀 Production (Live)</option>
                        </select>
                    </div>
                <?php elseif ($gateway['name'] == 'paymentpoint'): ?>
                    <div class="cred-form-group">
                        <label>Business ID</label>
                        <input type="text" name="contract_code" class="cred-input" value="<?php echo e($gateway['contract_code']); ?>" placeholder="e.g. 3AB2B22345EF407">
                        <small style="color:#64748b;display:block;margin-top:6px;">Saved as <code>contract_code</code> in DB, sent as <code>businessId</code> to PaymentPoint. Not the API key or Bearer secret.</small>
                    </div>
                    <div class="cred-form-group">
                        <label>Base URL</label>
                        <input type="text" name="base_url" class="cred-input" value="<?php echo e($gateway['base_url'] ?: 'https://api.paymentpoint.co'); ?>" placeholder="https://api.paymentpoint.co">
                    </div>
                <?php else: ?>
                    <div class="cred-form-group">
                        <label>Base URL</label>
                        <input type="text" name="base_url" class="cred-input" value="<?php echo e($gateway['base_url']); ?>">
                    </div>
                <?php endif; ?>

                <button type="submit" class="cred-btn cred-btn-primary gw-submit-btn">
                    <span>💾</span> Save <?php echo e($gateway['title']); ?> Settings
                </button>

                <?php if ($gateway['status'] == 'active'): ?>
                    <div style="margin-top: 16px; padding: 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
                        <small style="color: #64748b; font-weight: 600;">🔗 Webhook URL</small><br>
                        <code style="font-size: 12px; color: #6366f1; word-break: break-all;"><?php echo url('webhooks/' . $gateway['name'] . '.php'); ?></code>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>




<script>
// Tab switching
document.querySelectorAll('.cred-tab').forEach(tab => {
    tab.addEventListener('click', function() {
        document.querySelectorAll('.cred-tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.cred-pane').forEach(p => p.classList.remove('active'));
        this.classList.add('active');
        document.getElementById('tab-' + this.dataset.tab).classList.add('active');
    });
});

// Toggle secret key visibility
function toggleSecretKey(id, btn) {
    const input = document.getElementById(id);
    if (input.type === 'password') {
        input.type = 'text';
        btn.textContent = '🙈';
    } else {
        input.type = 'password';
        btn.textContent = '👁️';
    }
}

// AJAX form submission for each gateway
document.querySelectorAll('.gateway-form').forEach(form => {
    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        const gatewayName = this.dataset.name;
        const submitBtn = this.querySelector('.gw-submit-btn');
        const originalHTML = submitBtn.innerHTML;

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span>⏳</span> Saving...';

        const formData = new FormData(this);
        formData.append('csrf_token', '<?php echo Security::generateCsrfToken(); ?>');

        try {
            const res = await fetch('<?php echo url("ajax/admin-update-payment-gateway.php"); ?>', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();

            if (data.success) {
                adminModal.success(data.message, {
                    title: 'Gateway Updated!',
                    reload: true
                });
            } else {
                adminModal.error(data.message);
            }
        } catch (err) {
            adminModal.error('Connection error. Please try again.');
            console.error(err);
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalHTML;
        }
    });
});
</script>
