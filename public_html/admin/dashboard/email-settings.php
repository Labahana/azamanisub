<?php
$pageTitle = 'Email Settings';
require_once '../includes/header.php';

$mailer = new Mailer();

// Fetch current settings
$pdo = Database::getInstance()->getConnection();
$settingsStmt = $pdo->query("SELECT * FROM email_settings LIMIT 1");
$settings = $settingsStmt->fetch(PDO::FETCH_ASSOC) ?: [];
?>



<div class="page-header-flex">
    <h1>ðŸ“§ Email Settings</h1>
    <a href="email-templates.php" class="btn-secondary">Manage Templates</a>
</div>

<form id="emailSettingsForm">
    <input type="hidden" name="action" value="update_settings">
    
    <!-- Master Toggle -->
    <div class="master-toggle">
        <div>
            <h3>Email Notifications</h3>
            <p>Enable or disable all email notifications globally</p>
        </div>
        <label class="toggle-switch">
            <input type="checkbox" name="emails_enabled" <?php echo ($settings['emails_enabled'] ?? 0) ? 'checked' : ''; ?>>
            <span class="toggle-slider"></span>
        </label>
    </div>
    
    <div class="card">
        <h3 style="margin-top: 0;">SMTP Configuration</h3>
        
        <div class="settings-grid">
            <div class="form-group">
                <label>SMTP Host</label>
                <input type="text" name="smtp_host" class="form-control" value="<?php echo e($settings['smtp_host'] ?? 'smtp.gmail.com'); ?>" placeholder="smtp.gmail.com">
            </div>
            
            <div class="form-group">
                <label>SMTP Port</label>
                <input type="number" name="smtp_port" class="form-control" value="<?php echo e($settings['smtp_port'] ?? 587); ?>" placeholder="587">
            </div>
            
            <div class="form-group">
                <label>SMTP Username</label>
                <input type="text" name="smtp_username" class="form-control" value="<?php echo e($settings['smtp_username'] ?? ''); ?>" placeholder="your-email@gmail.com">
            </div>
            
            <div class="form-group">
                <label>SMTP Password</label>
                <input type="password" name="smtp_password" class="form-control" placeholder="<?php echo !empty($settings['smtp_password']) ? 'â€¢â€¢â€¢â€¢â€¢â€¢â€¢â€¢' : 'Enter password'; ?>">
                <small style="color: #666;">Leave blank to keep current password</small>
            </div>
            
            <div class="form-group">
                <label>Encryption</label>
                <select name="smtp_encryption" class="form-control">
                    <option value="tls" <?php echo ($settings['smtp_encryption'] ?? '') === 'tls' ? 'selected' : ''; ?>>TLS</option>
                    <option value="ssl" <?php echo ($settings['smtp_encryption'] ?? '') === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                    <option value="none" <?php echo ($settings['smtp_encryption'] ?? '') === 'none' ? 'selected' : ''; ?>>None</option>
                </select>
            </div>
        </div>
        
        <hr style="margin: 25px 0; border: none; border-top: 1px solid #e5e7eb;">
        
        <h3>Sender Information</h3>
        
        <div class="settings-grid">
            <div class="form-group">
                <label>From Email</label>
                <input type="email" name="from_email" class="form-control" value="<?php echo e($settings['from_email'] ?? ''); ?>" placeholder="noreply@yoursite.com" required>
            </div>
            
            <div class="form-group">
                <label>From Name</label>
                <input type="text" name="from_name" class="form-control" value="<?php echo e($settings['from_name'] ?? ''); ?>" placeholder="azamanisub" required>
            </div>
            
            <div class="form-group">
                <label>Reply-To Email (Optional)</label>
                <input type="email" name="reply_to_email" class="form-control" value="<?php echo e($settings['reply_to_email'] ?? ''); ?>" placeholder="support@yoursite.com">
            </div>
        </div>
        
        <div class="form-actions">
            <button type="submit" class="btn-submit">Save Settings</button>
        </div>
    </div>
</form>

<div class="form-actions">
    <button type="button" id="testSmtpBtn" class="btn btn-primary">
        Test SMTP Connection
    </button>
</div>

<div class="card" style="margin-top: 25px;">
    <h3 style="margin-top: 0;">Send Test Email</h3>
    <p style="color: #6b7280; margin-bottom: 15px;">Verify delivery by sending a test message to your inbox.</p>
    <div class="settings-grid">
        <div class="form-group">
            <label for="test_email">Recipient Email</label>
            <input type="email" id="test_email" class="form-control" placeholder="you@example.com">
        </div>
    </div>
    <div class="form-actions">
        <button type="button" id="sendTestEmailBtn" class="btn-submit">Send Test Email</button>
    </div>
</div>

<div class="card" style="margin-top: 25px; background: #f9fafb;">
    <h4 style="margin-top: 0;">ðŸ“– Setup Guide</h4>
    <p><strong>For Gmail:</strong></p>
    <ul style="color: #4b5563; line-height: 1.8;">
        <li>Host: <code>smtp.gmail.com</code></li>
        <li>Port: <code>587</code> (TLS) or <code>465</code> (SSL)</li>
        <li>Username: Your full Gmail address</li>
        <li>Password: Use an <a href="https://support.google.com/accounts/answer/185833" target="_blank">App Password</a> (not your regular password)</li>
    </ul>
    <p><strong>Note:</strong> You must enable "Less secure app access" or use App Passwords for Gmail.</p>
</div>

<?php require_once '../includes/footer.php'; ?>

<script>
// Save settings form
document.getElementById('emailSettingsForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const submitBtn = this.querySelector('.btn-submit');
    submitBtn.disabled = true;

    adminModal.showProcessing('Saving email settings...');

    const formData = new FormData(this);
    formData.append('csrf_token', '<?php echo Security::generateCsrfToken(); ?>');

    try {
        const response = await fetch('<?php echo url("ajax/admin-save-email-settings.php"); ?>', { method: 'POST', body: formData });
        const data = await response.json();

        if (data.success) {
            adminModal.success(data.message, { reload: true });
        } else {
            adminModal.error(data.message);
        }
    } catch (err) {
        adminModal.error('A network error occurred. Please try again.');
    } finally {
        submitBtn.disabled = false;
    }
});

// Test SMTP connection
document.getElementById('testSmtpBtn').addEventListener('click', async function() {
    this.disabled = true;

    adminModal.showProcessing('Testing SMTP connection...');

    const formData = new FormData();
    formData.append('action', 'test_connection');
    formData.append('csrf_token', '<?php echo Security::generateCsrfToken(); ?>');

    try {
        const response = await fetch('<?php echo url("ajax/admin-save-email-settings.php"); ?>', { method: 'POST', body: formData });
        const data = await response.json();

        if (data.success) {
            adminModal.success(data.message, { title: 'Connection Successful' });
        } else {
            adminModal.error(data.message, { title: 'Connection Failed' });
        }
    } catch (err) {
        adminModal.error('A network error occurred. Please try again.');
    } finally {
        this.disabled = false;
    }
});

document.getElementById('sendTestEmailBtn').addEventListener('click', async function() {
    const testEmail = document.getElementById('test_email').value.trim();
    if (!testEmail) {
        adminModal.error('Enter an email address for the test message.');
        return;
    }

    this.disabled = true;
    adminModal.showProcessing('Sending test email...');

    const formData = new FormData();
    formData.append('action', 'send_test_email');
    formData.append('test_email', testEmail);
    formData.append('csrf_token', '<?php echo Security::generateCsrfToken(); ?>');

    try {
        const response = await fetch('<?php echo url("ajax/admin-save-email-settings.php"); ?>', { method: 'POST', body: formData });
        const data = await response.json();

        if (data.success) {
            adminModal.success(data.message, { title: 'Test Email Sent' });
        } else {
            adminModal.error(data.message, { title: 'Test Email Failed' });
        }
    } catch (err) {
        adminModal.error('A network error occurred. Please try again.');
    } finally {
        this.disabled = false;
    }
});
</script>
