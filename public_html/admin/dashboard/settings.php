<?php
$pageTitle = 'Site Settings';
require_once '../includes/header.php';

$admin = new Admin();
$settings = $admin->getSettings();
?>

<!-- Settings Page with Tabbed Interface -->
<div class="cred-profile-card">
    <div class="cred-avatar">âš™ï¸</div>
    <div class="cred-profile-info">
        <h2>Site Settings</h2>
        <p>Manage your platform configuration</p>
    </div>
</div>

<div class="cred-tabs">
    <button class="cred-tab active" data-tab="general">
        <span>ðŸ </span> General
    </button>
    <button class="cred-tab" data-tab="finance">
        <span>ðŸ’°</span> Finance
    </button>
    <button class="cred-tab" data-tab="contact">
        <span>ðŸ“ž</span> Contact
    </button>
    <button class="cred-tab" data-tab="notifications">
        <span>ðŸ””</span> Notifications
    </button>
</div>

<div class="cred-tab-content">
    <form id="settingsForm">

        <!-- General Tab -->
        <div class="cred-pane active" id="tab-general">
            <div class="cred-section-card">
                <div class="cred-section-header">
                    <div class="cred-section-icon">ðŸ </div>
                    <div>
                        <h3>General Settings</h3>
                        <p>Basic platform configuration</p>
                    </div>
                </div>

                <div class="cred-form-group">
                    <label for="site_name">Site Name</label>
                    <input type="text" id="site_name" name="site_name" class="cred-input" value="<?php echo e($settings['site_name'] ?? ''); ?>" placeholder="Your Platform Name">
                </div>

                <div class="cred-form-group">
                    <label for="maintenance_mode">Maintenance Mode</label>
                    <select id="maintenance_mode" name="maintenance_mode" class="cred-input">
                        <option value="0" <?php echo ($settings['maintenance_mode'] ?? '0') == '0' ? 'selected' : ''; ?>>Off â€” Site is Live</option>
                        <option value="1" <?php echo ($settings['maintenance_mode'] ?? '0') == '1' ? 'selected' : ''; ?>>On â€” Users see maintenance page</option>
                    </select>
                </div>

                <div class="cred-form-group">
                    <label for="user_registration">User Registration</label>
                    <select id="user_registration" name="user_registration" class="cred-input">
                        <option value="1" <?php echo ($settings['user_registration'] ?? '1') == '1' ? 'selected' : ''; ?>>Open â€” New users can register</option>
                        <option value="0" <?php echo ($settings['user_registration'] ?? '1') == '0' ? 'selected' : ''; ?>>Closed â€” Registration disabled</option>
                    </select>
                </div>

                <div class="cred-form-group">
                    <label for="announcement_text">Announcement Banner <small style="color: #94a3b8;">(shown to all users on dashboard, leave empty to hide)</small></label>
                    <textarea id="announcement_text" name="announcement_text" class="cred-input" rows="2" placeholder="Important announcement here..."><?php echo e($settings['announcement_text'] ?? ''); ?></textarea>
                </div>
            </div>
        </div>

        <!-- Finance Tab -->
        <div class="cred-pane" id="tab-finance">
            <div class="cred-section-card">
                <div class="cred-section-header">
                    <div class="cred-section-icon">ðŸ’°</div>
                    <div>
                        <h3>Financial Settings</h3>
                        <p>Control bonuses, funding limits, and pricing</p>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <div class="cred-form-group">
                        <label for="signup_bonus">Signup Bonus (₦)</label>
                        <input type="number" step="0.01" id="signup_bonus" name="signup_bonus" class="cred-input" value="<?php echo e($settings['signup_bonus'] ?? '0'); ?>">
                    </div>

                    <div class="cred-form-group">
                        <label for="referral_bonus">Referral Bonus (₦)</label>
                        <input type="number" step="0.01" id="referral_bonus" name="referral_bonus" class="cred-input" value="<?php echo e($settings['referral_bonus'] ?? '0'); ?>">
                    </div>
                </div>

                <div class="cred-form-group">
                    <label for="minimum_funding">Minimum Wallet Funding (₦)</label>
                    <input type="number" step="0.01" id="minimum_funding" name="minimum_funding" class="cred-input" value="<?php echo e($settings['minimum_funding'] ?? '100'); ?>" placeholder="100">
                    <small class="cred-hint">Users cannot fund below this amount</small>
                </div>
            </div>
        </div>

        <!-- Contact Tab -->
        <div class="cred-pane" id="tab-contact">
            <div class="cred-section-card">
                <div class="cred-section-header">
                    <div class="cred-section-icon">ðŸ“ž</div>
                    <div>
                        <h3>Contact Information</h3>
                        <p>How customers reach you</p>
                    </div>
                </div>

                <div class="cred-form-group">
                    <label for="contact_email">Contact Email</label>
                    <input type="email" id="contact_email" name="contact_email" class="cred-input" value="<?php echo e($settings['contact_email'] ?? ''); ?>" placeholder="support@azamanisub.com.ng">
                </div>

                <div class="cred-form-group">
                    <label for="whatsapp_number">WhatsApp Number</label>
                    <input type="text" id="whatsapp_number" name="whatsapp_number" class="cred-input" value="<?php echo e($settings['whatsapp_number'] ?? ''); ?>" placeholder="2348012345678">
                    <small class="cred-hint">Full international format without + (e.g. 2348012345678)</small>
                </div>
            </div>
        </div>

        <!-- Notifications Tab -->
        <div class="cred-pane" id="tab-notifications">
            <div class="cred-section-card">
                <div class="cred-section-header">
                    <div class="cred-section-icon">ðŸ””</div>
                    <div>
                        <h3>Login Welcome Notification</h3>
                        <p>Popup shown when users log in</p>
                    </div>
                </div>

                <div class="cred-form-group">
                    <label for="welcome_notification_enabled">Enable Welcome Popup</label>
                    <select id="welcome_notification_enabled" name="welcome_notification_enabled" class="cred-input">
                        <option value="0" <?php echo ($settings['welcome_notification_enabled'] ?? '0') == '0' ? 'selected' : ''; ?>>Off</option>
                        <option value="1" <?php echo ($settings['welcome_notification_enabled'] ?? '0') == '1' ? 'selected' : ''; ?>>On</option>
                    </select>
                </div>

                <div class="cred-form-group">
                    <label for="welcome_title">Welcome Title</label>
                    <input type="text" id="welcome_title" name="welcome_title" class="cred-input" value="<?php echo e($settings['welcome_title'] ?? 'Welcome Back!'); ?>" placeholder="Welcome Back!">
                </div>

                <div class="cred-form-group">
                    <label for="welcome_message">Admin Message <small class="cred-hint" style="display:inline;">Announcements, maintenance notices, etc.</small></label>
                    <textarea id="welcome_message" name="welcome_message" class="cred-input" rows="3" placeholder="Enter your custom message here..."><?php echo e($settings['welcome_message'] ?? ''); ?></textarea>
                </div>
            </div>
        </div>

        <!-- Save Button (visible on all tabs) -->
        <div style="margin-top: 24px;">
            <button type="submit" class="cred-btn cred-btn-primary" id="submitBtn">
                <span>ðŸ’¾</span> Save All Settings
            </button>
        </div>
    </form>
</div>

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

// AJAX save
document.getElementById('settingsForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const submitBtn = document.getElementById('submitBtn');
    const originalHTML = submitBtn.innerHTML;

    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span>â³</span> Saving...';

    const formData = new FormData(this);
    formData.append('csrf_token', '<?php echo Security::generateCsrfToken(); ?>');

    try {
        const res = await fetch('<?php echo url("ajax/update-settings.php"); ?>', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            adminModal.success(data.message, { title: 'Settings Saved!' });
        } else {
            adminModal.error(data.message);
        }

        if (data.csrf_token) {
            // Token refreshed
        }
    } catch (err) {
        adminModal.error('Connection error. Please try again.');
        console.error(err);
    } finally {
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalHTML;
    }
});
</script>
