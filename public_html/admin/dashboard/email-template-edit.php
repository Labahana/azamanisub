<?php
$pageTitle = 'Edit Email Template';
require_once '../includes/header.php';

$mailer = new Mailer();
$pdo = Database::getInstance()->getConnection();

$id = (int)($_GET['id'] ?? 0);


// Fetch template
$stmt = $pdo->prepare("SELECT * FROM email_templates WHERE id = ?");
$stmt->execute([$id]);
$template = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$template) {
    redirect('admin/dashboard/email-templates.php');
    exit;
}
?>




<div class="page-header-flex">
    <div>
        <h1>Edit: <?php echo e($template['name']); ?></h1>
        <p style="color:#6b7280; margin:5px 0 0 0;"><?php echo e($template['description']); ?></p>
    </div>
    <a href="email-templates.php" class="btn-secondary">â† Back to Templates</a>
</div>



<div class="placeholders-list">
    <strong>Available Placeholders:</strong> 
    <small>(Click to copy)</small><br>
    <code onclick="copyPlaceholder('{{first_name}}')">{{first_name}}</code>
    <code onclick="copyPlaceholder('{{site_name}}')">{{site_name}}</code>
    <code onclick="copyPlaceholder('{{amount}}')">{{amount}}</code>
    <code onclick="copyPlaceholder('{{balance}}')">{{balance}}</code>
    <code onclick="copyPlaceholder('{{reference}}')">{{reference}}</code>
    <code onclick="copyPlaceholder('{{date}}')">{{date}}</code>
    <code onclick="copyPlaceholder('{{service}}')">{{service}}</code>
    <code onclick="copyPlaceholder('{{description}}')">{{description}}</code>
    <code onclick="copyPlaceholder('{{reset_url}}')">{{reset_url}}</code>
    <code onclick="copyPlaceholder('{{login_url}}')">{{login_url}}</code>
    <code onclick="copyPlaceholder('{{fund_url}}')">{{fund_url}}</code>
    <code onclick="copyPlaceholder('{{payment_method}}')">{{payment_method}}</code>
    <code onclick="copyPlaceholder('{{ip_address}}')">{{ip_address}}</code>
    <code onclick="copyPlaceholder('{{device}}')">{{device}}</code>
    <code onclick="copyPlaceholder('{{reason}}')">{{reason}}</code>
    <code onclick="copyPlaceholder('{{status}}')">{{status}}</code>
</div>

<form id="emailTemplateForm">
    <?php Security::getCsrfInput(); ?>
    <input type="hidden" name="id" value="<?php echo $id; ?>">
    
    <div class="card" style="margin-bottom: 20px;">
        <div class="form-group">
            <label>Email Subject</label>
            <input type="text" name="subject" class="form-control" value="<?php echo e($template['subject']); ?>" required style="font-size: 1.1rem;">
        </div>
    </div>
    
    <div class="editor-container">
        <div class="card">
            <h3 style="margin-top:0;">HTML Content</h3>
            <textarea name="body" class="code-editor" id="bodyEditor"><?php echo e($template['body']); ?></textarea>
        </div>
        
        <div class="card">
            <h3 style="margin-top:0;">Live Preview</h3>
            <div class="preview-frame" id="previewFrame">
                <?php echo $template['body']; ?>
            </div>
        </div>
    </div>
    
    <div class="form-actions">
        <button type="submit" class="btn-submit">ðŸ’¾ Save Template</button>
        <a href="email-templates.php" class="btn-secondary">Cancel</a>
    </div>
</form>

<script>
const bodyEditor = document.getElementById('bodyEditor');
const previewFrame = document.getElementById('previewFrame');

// Live preview
bodyEditor.addEventListener('input', function() {
    let html = this.value
        .replace(/\{\{site_name\}\}/g, '<?php echo defined('SITE_NAME') ? SITE_NAME : 'azamanisub'; ?>')
        .replace(/\{\{first_name\}\}/g, 'John')
        .replace(/\{\{amount\}\}/g, '5,000.00')
        .replace(/\{\{balance\}\}/g, '25,000.00')
        .replace(/\{\{reference\}\}/g, 'VTU_TX_123456')
        .replace(/\{\{date\}\}/g, new Date().toLocaleString())
        .replace(/\{\{service\}\}/g, 'Airtime')
        .replace(/\{\{description\}\}/g, 'MTN Airtime purchase')
        .replace(/\{\{[^}]+\}\}/g, '<span style="background:#fef3cd;padding:2px 4px;border-radius:3px;">[placeholder]</span>');
    
    previewFrame.innerHTML = html;
});

// Copy placeholder
function copyPlaceholder(text) {
    navigator.clipboard.writeText(text);
    
    // Insert at cursor in editor
    const start = bodyEditor.selectionStart;
    const end = bodyEditor.selectionEnd;
    const value = bodyEditor.value;
    bodyEditor.value = value.substring(0, start) + text + value.substring(end);
    bodyEditor.selectionStart = bodyEditor.selectionEnd = start + text.length;
    bodyEditor.focus();
    
    // Trigger preview update
    bodyEditor.dispatchEvent(new Event('input'));
}
</script>

<?php require_once '../includes/footer.php'; ?>

<script>
// AJAX save with adminModal
document.getElementById('emailTemplateForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const submitBtn = this.querySelector('.btn-submit');
    submitBtn.disabled = true;

    adminModal.showProcessing('Saving template...');

    const formData = new FormData(this);
    formData.append('csrf_token', '<?php echo Security::generateCsrfToken(); ?>');

    try {
        const response = await fetch('<?php echo url("ajax/admin-save-email-template.php"); ?>', { method: 'POST', body: formData });
        const data = await response.json();

        if (data.success) {
            adminModal.success(data.message);
        } else {
            adminModal.error(data.message);
        }
    } catch (err) {
        adminModal.error('A network error occurred. Please try again.');
    } finally {
        submitBtn.disabled = false;
    }
});
</script>
