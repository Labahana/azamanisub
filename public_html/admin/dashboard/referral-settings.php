<?php
$pageTitle = 'Referral Settings';
require_once '../includes/header.php';

$referral = new Referral();
$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && Security::validateCsrfToken()) {
    $settings = [
        'referral_enabled' => isset($_POST['referral_enabled']) ? '1' : '0',
        'referral_signup_bonus' => floatval($_POST['referral_signup_bonus'] ?? 50),
        'referral_bonus_to_referee' => floatval($_POST['referral_bonus_to_referee'] ?? 0),
        'referral_first_purchase_bonus' => floatval($_POST['referral_first_purchase_bonus'] ?? 0),
        'referral_purchase_commission' => floatval($_POST['referral_purchase_commission'] ?? 1),
        'referral_minimum_purchase' => floatval($_POST['referral_minimum_purchase'] ?? 100),
    ];
    
    if ($referral->updateSettings($settings)) {
        $message = 'Settings saved successfully!';
        $messageType = 'success';
    } else {
        $message = 'Failed to save settings. Please try again.';
        $messageType = 'error';
    }
}

// Load current settings
$settings = [
    'enabled' => get_setting('referral_enabled', '1') === '1',
    'signup_bonus' => floatval(get_setting('referral_signup_bonus', 50)),
    'bonus_to_referee' => floatval(get_setting('referral_bonus_to_referee', 0)),
    'first_purchase_bonus' => floatval(get_setting('referral_first_purchase_bonus', 0)),
    'purchase_commission' => floatval(get_setting('referral_purchase_commission', 1)),
    'minimum_purchase' => floatval(get_setting('referral_minimum_purchase', 100)),
];
?>

<div class="page-header">
    <h1>Referral Settings</h1>
    <p>Configure your referral program parameters and rewards</p>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?>">
        <?php echo e($message); ?>
    </div>
<?php endif; ?>

<div class="settings-layout">
    <!-- Settings Form -->
    <div class="settings-form-container">
        <form method="POST" action="" class="settings-form">
            <?php Security::getCsrfInput(); ?>
            
            <div class="form-section">
                <div class="section-header">
                    <div class="section-icon">⚙️</div>
                    <div class="section-title">
                        <h3>General Settings</h3>
                        <p class="section-desc">Enable or disable the referral system</p>
                    </div>
                </div>
                
                <div class="form-group toggle-group">
                    <label class="toggle-label">
                        <div class="toggle-text">
                            <span class="toggle-title">Enable Referral System</span>
                            <span class="toggle-desc">Turn the entire referral system on or off</span>
                        </div>
                        <label class="switch">
                            <input type="checkbox" name="referral_enabled" <?php echo $settings['enabled'] ? 'checked' : ''; ?>>
                            <span class="slider"></span>
                        </label>
                    </label>
                </div>
            </div>
            
            <div class="form-section">
                <div class="section-header">
                    <div class="section-icon">🎁</div>
                    <div class="section-title">
                        <h3>Signup Bonuses</h3>
                        <p class="section-desc">Rewards for successful referrals</p>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="referral_signup_bonus">Referrer Bonus (<?php echo CURRENCY; ?>)</label>
                        <div class="input-with-icon">
                            <span class="input-icon">💰</span>
                            <input type="number" 
                                   id="referral_signup_bonus" 
                                   name="referral_signup_bonus" 
                                   value="<?php echo $settings['signup_bonus']; ?>"
                                   min="0"
                                   step="0.01"
                                   class="form-control">
                        </div>
                        <p class="help-text">Amount the referrer earns when someone signs up with their code</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="referral_bonus_to_referee">Referee Welcome Bonus (<?php echo CURRENCY; ?>)</label>
                        <div class="input-with-icon">
                            <span class="input-icon">🎉</span>
                            <input type="number" 
                                   id="referral_bonus_to_referee" 
                                   name="referral_bonus_to_referee" 
                                   value="<?php echo $settings['bonus_to_referee']; ?>"
                                   min="0"
                                   step="0.01"
                                   class="form-control">
                        </div>
                        <p class="help-text">Welcome bonus given to new users who sign up with a referral code (0 to disable)</p>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="referral_first_purchase_bonus">First Purchase Bonus (<?php echo CURRENCY; ?>)</label>
                    <div class="input-with-icon">
                        <span class="input-icon">🚀</span>
                        <input type="number" 
                               id="referral_first_purchase_bonus" 
                               name="referral_first_purchase_bonus" 
                               value="<?php echo $settings['first_purchase_bonus']; ?>"
                               min="0"
                               step="0.01"
                               class="form-control">
                    </div>
                    <p class="help-text">Bonus given to referrer when their referral makes first purchase (0 to disable)</p>
                </div>
            </div>
            
            <div class="form-section">
                <div class="section-header">
                    <div class="section-icon">📊</div>
                    <div class="section-title">
                        <h3>Purchase Commission</h3>
                        <p class="section-desc">Ongoing commission from referral purchases</p>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="referral_purchase_commission">Commission Percentage (%)</label>
                        <div class="input-with-icon">
                            <span class="input-icon">%</span>
                            <input type="number" 
                                   id="referral_purchase_commission" 
                                   name="referral_purchase_commission" 
                                   value="<?php echo $settings['purchase_commission']; ?>"
                                   min="0"
                                   max="100"
                                   step="0.01"
                                   class="form-control">
                        </div>
                        <p class="help-text">Percentage commission referrer earns on referred user's purchases</p>
                    </div>
                    
                    <div class="form-group">
                        <label for="referral_minimum_purchase">Minimum Purchase (<?php echo CURRENCY; ?>)</label>
                        <div class="input-with-icon">
                            <span class="input-icon">🔽</span>
                            <input type="number" 
                                   id="referral_minimum_purchase" 
                                   name="referral_minimum_purchase" 
                                   value="<?php echo $settings['minimum_purchase']; ?>"
                                   min="0"
                                   step="0.01"
                                   class="form-control">
                        </div>
                        <p class="help-text">Minimum purchase amount before commission is credited</p>
                    </div>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <span class="btn-icon">💾</span>
                    Save Settings
                </button>
                <a href="referrals.php" class="btn btn-secondary">
                    <span class="btn-icon">←</span>
                    Back to Referrals
                </a>
            </div>
        </form>
    </div>
    
    <!-- Preview Card -->
    <div class="preview-container">
        <div class="preview-card">
            <div class="preview-header">
                <h3>👁️ User Preview</h3>
                <p class="preview-desc">How users see your referral program</p>
            </div>
            
            <div class="preview-content">
                <div class="preview-box">
                    <div class="preview-box-header">
                        <span class="preview-icon">🎁</span>
                        <h4>Refer & Earn</h4>
                    </div>
                    
                    <div class="preview-box-body">
                        <p class="preview-intro">Invite friends and earn rewards together!</p>
                        
                        <div class="preview-rewards">
                            <?php if ($settings['signup_bonus'] > 0): ?>
                            <div class="preview-reward">
                                <div class="reward-icon-wrapper">⭐</div>
                                <div class="reward-content">
                                    <span class="reward-amount"><?php echo format_price($settings['signup_bonus']); ?></span>
                                    <span class="reward-text">per friend who signs up</span>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($settings['bonus_to_referee'] > 0): ?>
                            <div class="preview-reward">
                                <div class="reward-icon-wrapper">🎉</div>
                                <div class="reward-content">
                                    <span class="reward-amount"><?php echo format_price($settings['bonus_to_referee']); ?></span>
                                    <span class="reward-text">welcome bonus for friends</span>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($settings['first_purchase_bonus'] > 0): ?>
                            <div class="preview-reward">
                                <div class="reward-icon-wrapper">🚀</div>
                                <div class="reward-content">
                                    <span class="reward-amount"><?php echo format_price($settings['first_purchase_bonus']); ?></span>
                                    <span class="reward-text">when they make first purchase</span>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($settings['purchase_commission'] > 0): ?>
                            <div class="preview-reward">
                                <div class="reward-icon-wrapper">💸</div>
                                <div class="reward-content">
                                    <span class="reward-amount"><?php echo $settings['purchase_commission']; ?>%</span>
                                    <span class="reward-text">commission on their purchases</span>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="preview-code-section">
                            <span class="preview-label">Your Referral Code</span>
                            <div class="preview-code">08012345678</div>
                        </div>
                    </div>
                </div>
                
                <div class="preview-note">
                    <span class="note-icon">ℹ️</span>
                    <p>This preview updates automatically as you change settings above.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Modern Referral Settings Styles */
.page-header {
    margin-bottom: 25px;
}

.page-header h1 {
    margin: 0 0 8px 0;
    font-size: 2em;
    color: #1a1a2e;
    font-weight: 700;
}

.page-header p {
    margin: 0;
    color: #666;
    font-size: 1.1em;
}

.alert {
    padding: 16px 20px;
    border-radius: 12px;
    margin-bottom: 25px;
    font-weight: 500;
}

.alert-success {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    color: #155724;
    border: 1px solid #a8d5b5;
}

.alert-error {
    background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
    color: #721c24;
    border: 1px solid #e8a2a8;
}

.settings-layout {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 30px;
}

.settings-form-container {
    background: white;
    border-radius: 16px;
    padding: 35px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
}

.form-section {
    margin-bottom: 35px;
    padding-bottom: 30px;
    border-bottom: 1px solid #f0f0f0;
}

.form-section:last-of-type {
    border-bottom: none;
}

.section-header {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    margin-bottom: 25px;
}

.section-icon {
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5em;
    flex-shrink: 0;
}

.section-title h3 {
    margin: 0 0 5px 0;
    color: #1a1a2e;
    font-size: 1.2em;
    font-weight: 600;
}

.section-desc {
    margin: 0;
    color: #888;
    font-size: 0.95em;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.form-group {
    margin-bottom: 25px;
}

.form-group label {
    display: block;
    margin-bottom: 10px;
    color: #444;
    font-weight: 600;
    font-size: 0.95em;
}

.input-with-icon {
    position: relative;
}

.input-icon {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 1.2em;
    z-index: 1;
}

.form-control {
    width: 100%;
    padding: 14px 14px 14px 48px;
    border: 2px solid #e8e8e8;
    border-radius: 12px;
    font-size: 1em;
    transition: all 0.3s ease;
    box-sizing: border-box;
    background: #fafafa;
}

.form-control:focus {
    outline: none;
    border-color: #667eea;
    background: white;
    box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
}

.form-select {
    padding-left: 14px;
    appearance: auto;
}

.help-text {
    margin-top: 8px;
    font-size: 0.85em;
    color: #888;
    line-height: 1.4;
}

/* Toggle Switch */
.toggle-group {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 12px;
    border: 2px solid #e8e8e8;
}

.toggle-label {
    display: flex;
    justify-content: space-between;
    align-items: center;
    cursor: pointer;
    width: 100%;
}

.toggle-text {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.toggle-title {
    font-weight: 600;
    color: #1a1a2e;
    font-size: 1.05em;
}

.toggle-desc {
    color: #888;
    font-size: 0.9em;
}

.switch {
    position: relative;
    display: inline-block;
    width: 56px;
    height: 30px;
    flex-shrink: 0;
}

.switch input {
    opacity: 0;
    width: 0;
    height: 0;
}

.slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #ccc;
    transition: .3s;
    border-radius: 30px;
}

.slider:before {
    position: absolute;
    content: "";
    height: 22px;
    width: 22px;
    left: 4px;
    bottom: 4px;
    background-color: white;
    transition: .3s;
    border-radius: 50%;
    box-shadow: 0 2px 5px rgba(0,0,0,0.2);
}

input:checked + .slider {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

input:checked + .slider:before {
    transform: translateX(26px);
}

/* Form Actions */
.form-actions {
    display: flex;
    gap: 15px;
    margin-top: 35px;
    padding-top: 25px;
    border-top: 2px solid #f0f0f0;
}

.btn {
    padding: 14px 28px;
    border: none;
    border-radius: 12px;
    font-size: 1em;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s ease;
}

.btn-icon {
    font-size: 1.1em;
}

.btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
}

.btn-secondary {
    background: #f0f0f0;
    color: #555;
}

.btn-secondary:hover {
    background: #e0e0e0;
}

/* Preview Container */
.preview-container {
    position: sticky;
    top: 20px;
}

.preview-card {
    background: white;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
}

.preview-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 25px;
    color: white;
}

.preview-header h3 {
    margin: 0 0 5px 0;
    font-size: 1.2em;
}

.preview-desc {
    margin: 0;
    opacity: 0.9;
    font-size: 0.9em;
}

.preview-content {
    padding: 25px;
}

.preview-box {
    border: 2px solid #f0f0f0;
    border-radius: 16px;
    overflow: hidden;
    margin-bottom: 20px;
}

.preview-box-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 12px;
    color: white;
}

.preview-icon {
    font-size: 1.8em;
}

.preview-box-header h4 {
    margin: 0;
    font-size: 1.2em;
}

.preview-box-body {
    padding: 25px;
}

.preview-intro {
    text-align: center;
    color: #666;
    margin-bottom: 25px;
    font-size: 1.05em;
}

.preview-rewards {
    display: flex;
    flex-direction: column;
    gap: 15px;
    margin-bottom: 25px;
}

.preview-reward {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 12px;
    transition: transform 0.2s;
}

.preview-reward:hover {
    transform: translateX(5px);
}

.reward-icon-wrapper {
    width: 42px;
    height: 42px;
    background: white;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.3em;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    flex-shrink: 0;
}

.reward-content {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.reward-amount {
    font-weight: 700;
    color: #667eea;
    font-size: 1.1em;
}

.reward-text {
    color: #666;
    font-size: 0.9em;
}

.preview-code-section {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 12px;
    text-align: center;
}

.preview-label {
    display: block;
    color: #888;
    font-size: 0.85em;
    margin-bottom: 10px;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.preview-code {
    display: inline-block;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 12px 30px;
    border-radius: 10px;
    font-family: 'SF Mono', monospace;
    font-size: 1.1em;
    letter-spacing: 1px;
    font-weight: 600;
}

.preview-note {
    background: #e7f3ff;
    border-left: 4px solid #667eea;
    padding: 15px;
    border-radius: 0 12px 12px 0;
    display: flex;
    align-items: flex-start;
    gap: 12px;
}

.note-icon {
    font-size: 1.2em;
    flex-shrink: 0;
}

.preview-note p {
    margin: 0;
    color: #555;
    font-size: 0.9em;
    line-height: 1.5;
}

/* Responsive */
@media (max-width: 1200px) {
    .settings-layout {
        grid-template-columns: 1fr;
    }
    
    .preview-container {
        position: static;
    }
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .settings-form-container {
        padding: 25px;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
        justify-content: center;
    }
}
</style>

<?php require_once '../includes/footer.php'; ?>
