-- Email system production cleanup and template sync
-- Run once on existing databases after deploying email fixes.

DELETE FROM `email_templates`
WHERE `slug` IN (
    'referral_bonus_credited',
    'referral_welcome_bonus',
    'email_verification',
    'low_balance',
    'daily_report'
);

INSERT INTO `email_templates` (`slug`, `name`, `subject`, `description`, `is_active`, `body`) VALUES
('welcome', 'Welcome Email', 'Welcome to {{site_name}}!', 'Sent when a new user registers', 1,
'<h2>Welcome to {{site_name}}, {{first_name}}!</h2><p>Thank you for creating an account. You can now buy airtime, data, pay bills, and more.</p><p><a href="{{login_url}}">Log in to your account</a></p>'),
('password_reset', 'Password Reset', 'Reset Your Password', 'Sent when user requests password reset', 1,
'<h2>Reset Your Password</h2><p>Hi {{first_name}},</p><p>Click below to reset your password:</p><p><a href="{{reset_url}}">Reset Password</a></p><p>This link expires in 1 hour. If you did not request this, ignore this email.</p>'),
('transaction_receipt', 'Transaction Receipt', 'Transaction Successful - {{reference}}', 'Sent after successful transaction', 1,
'<h2>Transaction Successful!</h2><p>Hi {{first_name}},</p><p><strong>Service:</strong> {{service}}</p><p><strong>Description:</strong> {{description}}</p><p><strong>Amount:</strong> ₦{{amount}}</p><p><strong>Reference:</strong> {{reference}}</p><p><strong>Date:</strong> {{date}}</p><p><strong>New Balance:</strong> ₦{{balance}}</p>'),
('transaction_failed', 'Transaction Failed', 'Transaction Failed - {{reference}}', 'Sent when a transaction fails', 1,
'<h2>Transaction Failed</h2><p>Hi {{first_name}},</p><p>Your {{service}} transaction could not be completed.</p><p><strong>Amount:</strong> ₦{{amount}}</p><p><strong>Reference:</strong> {{reference}}</p><p><strong>Reason:</strong> {{reason}}</p><p><strong>Balance:</strong> ₦{{balance}}</p>'),
('wallet_funded', 'Wallet Funded', 'Wallet Credited - ₦{{amount}}', 'Sent when wallet is funded', 1,
'<h2>Wallet Funded Successfully</h2><p>Hi {{first_name}},</p><p>Your wallet has been credited.</p><p><strong>Amount:</strong> ₦{{amount}}</p><p><strong>Method:</strong> {{payment_method}}</p><p><strong>Reference:</strong> {{reference}}</p><p><strong>Date:</strong> {{date}}</p><p><strong>New Balance:</strong> ₦{{balance}}</p>'),
('pin_changed', 'PIN Changed', 'Your Transaction PIN Was Changed', 'Sent when user changes transaction PIN', 1,
'<h2>Transaction PIN Updated</h2><p>Hi {{first_name}},</p><p>Your transaction PIN was changed on {{date}}.</p><p>If you did not make this change, contact support immediately.</p>'),
('login_alert', 'Login Alert', 'New Login to Your Account', 'Sent when user logs in', 0,
'<h2>New Login Detected</h2><p>Hi {{first_name}},</p><p>Your account was accessed on {{date}}.</p><p><strong>IP Address:</strong> {{ip_address}}</p><p><strong>Device:</strong> {{device}}</p><p>If this was not you, change your password immediately.</p>'),
('account_status', 'Account Status', 'Account Status Update - {{status}}', 'Sent when admin changes account status', 1,
'<h2>Account Status Update</h2><p>Hi {{first_name}},</p><p>Your account status is now: <strong>{{status}}</strong>.</p>{{#if_suspended}}<p><strong>Reason:</strong> {{reason}}</p>{{/if_suspended}}{{#if_activated}}<p>Your account is active. You can log in and use our services.</p>{{/if_activated}}')
ON DUPLICATE KEY UPDATE
    `name` = VALUES(`name`),
    `subject` = VALUES(`subject`),
    `description` = VALUES(`description`),
    `body` = VALUES(`body`);
