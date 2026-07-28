<?php
/**
 * Mailer Class
 *
 * Handles all email functionality using PHPMailer.
 * Supports templating with dynamic placeholders.
 */

// Prevent direct script access
defined('APP_RUNNING') or die('Direct access forbidden');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

class Mailer {
    private $pdo;
    private $settings;
    private $mail;

    public function __construct() {
        $this->pdo = Database::getInstance()->getConnection();
        $this->settings = $this->getSettings();
        $this->initMailer();
    }

    /**
     * Initialize PHPMailer with SMTP settings
     */
    private function initMailer() {
        $this->mail = new PHPMailer(true);

        try {
            // Server settings
            $this->mail->isSMTP();
            $this->mail->Host       = $this->settings['smtp_host'] ?? 'smtp.gmail.com';
            $this->mail->SMTPAuth   = true;
            $this->mail->Username   = $this->settings['smtp_username'] ?? '';
            $this->mail->Password   = $this->settings['smtp_password'] ?? '';
            $this->mail->Port       = $this->settings['smtp_port'] ?? 587;

            // Encryption
            $encryption = $this->settings['smtp_encryption'] ?? 'tls';
            if ($encryption === 'tls') {
                $this->mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } elseif ($encryption === 'ssl') {
                $this->mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } else {
                $this->mail->SMTPSecure = '';
                $this->mail->SMTPAutoTLS = false;
            }

            // From address
            $this->mail->setFrom(
                $this->settings['from_email'] ?? 'noreply@azamanisub.com.ng',
                $this->settings['from_name'] ?? 'azamanisub'
            );

            // Reply-to
            if (!empty($this->settings['reply_to_email'])) {
                $this->mail->addReplyTo($this->settings['reply_to_email']);
            }

            // Content type
            $this->mail->isHTML(true);
            $this->mail->CharSet = 'UTF-8';

        } catch (Exception $e) {
            error_log("Mailer Init Error: " . $e->getMessage());
        }
    }

    /**
     * Get email settings from database
     */
    private function getSettings() {
        try {
            $stmt = $this->pdo->query("SELECT * FROM email_settings LIMIT 1");
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Check if emails are enabled globally
     */
    public function isEnabled(): bool {
        return ($this->settings['emails_enabled'] ?? 0) == 1;
    }

    /**
     * Get a template by slug
     */
    public function getTemplate(string $slug): ?array {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM email_templates WHERE slug = ? AND is_active = 1");
            $stmt->execute([$slug]);
            $template = $stmt->fetch(PDO::FETCH_ASSOC);
            return $template ?: null;
        } catch (PDOException $e) {
            return null;
        }
    }

    /**
     * Get all templates (for admin)
     */
    public function getAllTemplates(): array {
        try {
            $stmt = $this->pdo->query("SELECT * FROM email_templates ORDER BY id ASC");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    /**
     * Update template status
     */
    public function toggleTemplate(int $id, bool $isActive): bool {
        try {
            $stmt = $this->pdo->prepare("UPDATE email_templates SET is_active = ? WHERE id = ?");
            return $stmt->execute([$isActive ? 1 : 0, $id]);
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Update template content
     */
    public function updateTemplate(int $id, array $data): bool {
        try {
            $stmt = $this->pdo->prepare("UPDATE email_templates SET subject = ?, body = ? WHERE id = ?");
            return $stmt->execute([$data['subject'], $data['body'], $id]);
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Update email settings
     */
    public function updateSettings(array $data): bool {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE email_settings SET 
                    smtp_host = ?, smtp_port = ?, smtp_username = ?, smtp_password = ?,
                    smtp_encryption = ?, from_email = ?, from_name = ?, 
                    reply_to_email = ?, emails_enabled = ?
                WHERE id = 1
            ");
            return $stmt->execute([
                $data['smtp_host'],
                $data['smtp_port'],
                $data['smtp_username'],
                $data['smtp_password'] ?: $this->settings['smtp_password'], // Keep old if empty
                $data['smtp_encryption'],
                $data['from_email'],
                $data['from_name'],
                $data['reply_to_email'] ?? null,
                $data['emails_enabled'] ?? 0
            ]);
        } catch (PDOException $e) {
            error_log("Email Settings Update Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Replace placeholders in template
     */
    private function replacePlaceholders(string $content, array $data): string {
        // Add global placeholders
        $data['site_name'] = defined('SITE_NAME') ? SITE_NAME : 'azamanisub';
        $data['site_url'] = defined('SITE_URL') ? SITE_URL : (defined('BASE_URL') ? rtrim(BASE_URL, '/') : 'https://azamanisub.com.ng');
        $data['login_url'] = ($data['site_url'] ?? '') . '/auth/login.php';
        $data['fund_url'] = ($data['site_url'] ?? '') . '/user/wallet.php';
        $data['year'] = date('Y');

        // Replace all {{placeholder}} patterns
        foreach ($data as $key => $value) {
            $content = str_replace('{{' . $key . '}}', $value, $content);
        }

        // Handle conditional blocks like {{#if_suspended}}...{{/if_suspended}}
        $content = preg_replace_callback('/\{\{#if_(\w+)\}\}(.*?)\{\{\/if_\1\}\}/s', function($matches) use ($data) {
            $condition = $matches[1];
            $innerContent = $matches[2];
            
            // Check if condition is truthy
            if (!empty($data[$condition]) || (isset($data['status']) && strtolower($data['status']) === $condition)) {
                return $innerContent;
            }
            return '';
        }, $content);

        return $content;
    }

    /**
     * Wrap content in base template
     */
    private function wrapInBaseTemplate(string $content): string {
        $siteName = defined('SITE_NAME') ? SITE_NAME : 'azamanisub';
        $year = date('Y');

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$siteName}</title>
</head>
<body style="margin:0;padding:0;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;background-color:#f3f4f6;">
    <table role="presentation" style="width:100%;border-collapse:collapse;">
        <tr>
            <td style="padding:40px 20px;">
                <table role="presentation" style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 4px 6px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td style="background:linear-gradient(135deg,#4f46e5,#7c3aed);padding:30px;text-align:center;">
                            <h1 style="margin:0;color:#ffffff;font-size:24px;">{$siteName}</h1>
                        </td>
                    </tr>
                    <!-- Content -->
                    <tr>
                        <td style="padding:30px;">
                            {$content}
                        </td>
                    </tr>
                    <!-- Footer -->
                    <tr>
                        <td style="background:#f9fafb;padding:20px;text-align:center;border-top:1px solid #e5e7eb;">
                            <p style="margin:0;color:#6b7280;font-size:12px;">
                                &copy; {$year} {$siteName}. All rights reserved.
                            </p>
                            <p style="margin:10px 0 0 0;color:#9ca3af;font-size:11px;">
                                This is an automated email. Please do not reply directly to this message.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }

    /**
     * Send an email using a template
     * 
     * @param string $templateSlug The template identifier
     * @param string $toEmail Recipient email
     * @param array $data Placeholder data
     * @return array ['success' => bool, 'message' => string]
     */
    public function send(string $templateSlug, string $toEmail, array $data = []): array {
        // Check if emails are enabled
        if (!$this->isEnabled()) {
            return ['success' => false, 'message' => 'Email sending is disabled.'];
        }

        // Get template
        $template = $this->getTemplate($templateSlug);
        if (!$template) {
            return ['success' => false, 'message' => "Template '{$templateSlug}' not found or is disabled."];
        }

        try {
            // Clear previous recipients
            $this->mail->clearAddresses();
            $this->mail->clearAttachments();

            // Set recipient
            $this->mail->addAddress($toEmail, $data['first_name'] ?? '');

            // Process subject and body
            $subject = $this->replacePlaceholders($template['subject'], $data);
            $body = $this->replacePlaceholders($template['body'], $data);
            $htmlBody = $this->wrapInBaseTemplate($body);

            $this->mail->Subject = $subject;
            $this->mail->Body    = $htmlBody;
            $this->mail->AltBody = strip_tags($body);

            // Send
            $this->mail->send();

            return ['success' => true, 'message' => 'Email sent successfully.'];

        } catch (Exception $e) {
            error_log("Mailer Send Error ({$templateSlug} to {$toEmail}): " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to send email: ' . $this->mail->ErrorInfo];
        }
    }

    // ========================================
    // CONVENIENCE METHODS FOR SPECIFIC EMAILS
    // ========================================

    /**
     * Send welcome email
     */
    public function sendWelcome(string $email, string $firstName): array {
        return $this->send('welcome', $email, ['first_name' => $firstName]);
    }

    /**
     * Send password reset
     */
    public function sendPasswordReset(string $email, string $firstName, string $resetUrl): array {
        return $this->send('password_reset', $email, [
            'first_name' => $firstName,
            'reset_url' => $resetUrl
        ]);
    }

    /**
     * Send transaction receipt
     */
    public function sendTransactionReceipt(string $email, array $user, array $transaction): array {
        return $this->send('transaction_receipt', $email, [
            'first_name' => $user['first_name'],
            'service' => $transaction['service'] ?? $transaction['type'],
            'description' => $transaction['description'],
            'amount' => number_format($transaction['amount'], 2),
            'reference' => $transaction['reference'],
            'date' => date('M d, Y h:i A'),
            'balance' => number_format($transaction['balance_after'], 2)
        ]);
    }

    /**
     * Send transaction failed notification
     */
    public function sendTransactionFailed(string $email, array $user, array $transaction, string $reason): array {
        return $this->send('transaction_failed', $email, [
            'first_name' => $user['first_name'],
            'service' => $transaction['service'] ?? $transaction['type'],
            'amount' => number_format($transaction['amount'], 2),
            'reference' => $transaction['reference'],
            'reason' => $reason,
            'balance' => number_format($user['balance'], 2)
        ]);
    }

    /**
     * Send wallet funded notification
     */
    public function sendWalletFunded(string $email, array $user, float $amount, string $method, string $reference): array {
        return $this->send('wallet_funded', $email, [
            'first_name' => $user['first_name'],
            'amount' => number_format($amount, 2),
            'payment_method' => $method,
            'reference' => $reference,
            'date' => date('M d, Y h:i A'),
            'balance' => number_format($user['balance'], 2)
        ]);
    }

    /**
     * Send PIN changed notification
     */
    public function sendPinChanged(string $email, string $firstName): array {
        return $this->send('pin_changed', $email, [
            'first_name' => $firstName,
            'date' => date('M d, Y h:i A')
        ]);
    }

    /**
     * Send login alert
     */
    public function sendLoginAlert(string $email, string $firstName, string $ip, string $device = 'Unknown'): array {
        return $this->send('login_alert', $email, [
            'first_name' => $firstName,
            'date' => date('M d, Y h:i A'),
            'ip_address' => $ip,
            'device' => $device,
            'location' => 'Unknown' // Could integrate IP geolocation later
        ]);
    }

    /**
     * Send account status notification
     */
    public function sendAccountStatus(string $email, string $firstName, string $status, string $reason = ''): array {
        $data = [
            'first_name' => $firstName,
            'status' => ucfirst($status),
            'reason' => $reason,
            'suspended' => ($status === 'suspended'),
            'activated' => ($status === 'active' || $status === 'activated')
        ];
        return $this->send('account_status', $email, $data);
    }

    /**
     * Test SMTP connection
     */
    public function testConnection(): array {
        try {
            $this->mail->SMTPDebug = SMTP::DEBUG_OFF;
            $connected = $this->mail->smtpConnect();
            $this->mail->smtpClose();
            if (!$connected) {
                return ['success' => false, 'message' => 'SMTP connection failed: ' . $this->mail->ErrorInfo];
            }
            return ['success' => true, 'message' => 'SMTP connection successful!'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'SMTP connection failed: ' . $e->getMessage()];
        }
    }

    /**
     * Send a test email to verify SMTP delivery
     */
    public function sendTestEmail(string $toEmail): array {
        if (empty($this->settings['smtp_host']) || empty($this->settings['smtp_username'])) {
            return ['success' => false, 'message' => 'Configure SMTP host and username before sending a test email.'];
        }

        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid test email address.'];
        }

        $siteName = defined('SITE_NAME') ? SITE_NAME : 'azamanisub';

        try {
            $this->mail->clearAddresses();
            $this->mail->clearAttachments();
            $this->mail->addAddress($toEmail);
            $this->mail->Subject = $siteName . ' — SMTP Test';
            $body = '<h2>SMTP Test Successful</h2>'
                . '<p>Your email configuration for <strong>' . htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') . '</strong> is working.</p>'
                . '<p>Sent at: ' . date('M d, Y h:i A') . '</p>';
            $this->mail->Body = $this->wrapInBaseTemplate($body);
            $this->mail->AltBody = strip_tags($body);
            $this->mail->send();
            return ['success' => true, 'message' => 'Test email sent to ' . $toEmail . '.'];
        } catch (Exception $e) {
            error_log('Mailer test email failed: ' . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to send test email: ' . $this->mail->ErrorInfo];
        }
    }
}
