<?php
$pageTitle = 'Email Templates';

// Handle AJAX toggle BEFORE any output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    // Start session first - required for CSRF token validation
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Initialize required classes
    define('APP_RUNNING', true); // Required for Mailer class
    require_once __DIR__ . '/../../config/config.php';
    require_once __DIR__ . '/../../config/constants.php';
    require_once __DIR__ . '/../../config/autoload.php';
    require_once __DIR__ . '/../../includes/helpers.php';
    
    header('Content-Type: application/json');
    
    if (!Security::validateCsrfToken()) {
        error_log("Email Template Toggle: CSRF validation failed");
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token. Try reloading the page.']);
        exit;
    }
    
    try {
        $id = (int)$_POST['id'];
        $isActive = (int)$_POST['is_active'];
        
        $pdo = Database::getInstance()->getConnection();
        $stmt = $pdo->prepare("UPDATE email_templates SET is_active = ? WHERE id = ?");
        $result = $stmt->execute([$isActive, $id]);
        $affected = $stmt->rowCount();
        
        error_log("Email Template Toggle: id={$id}, is_active={$isActive}, result=" . ($result ? 'true' : 'false') . ", affected={$affected}");
        
        echo json_encode(['success' => $result, 'affected' => $affected]);
    } catch (Exception $e) {
        error_log("Email Template Toggle Error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

require_once '../includes/header.php';

$mailer = new Mailer();
$templates = $mailer->getAllTemplates();
?>




<div class="page-header-flex">
    <h1>ðŸ“¨ Email Templates</h1>
    <a href="email-settings.php" class="btn-secondary">âš™ï¸ SMTP Settings</a>
</div>

<p style="color: #6b7280; margin-bottom: 25px;">
    Toggle templates on/off to control which emails are sent to users. Click "Edit" to customize the content.
</p>

<div class="templates-grid">
    <?php foreach ($templates as $template): ?>
        <div class="template-card" data-id="<?php echo $template['id']; ?>">
            <div class="template-header">
                <div class="template-info">
                    <h3><?php echo e($template['name']); ?></h3>
                    <p><?php echo e($template['description']); ?></p>
                </div>
                <div style="display: flex; align-items: center; gap: 15px;">
                    <span class="template-slug"><?php echo e($template['slug']); ?></span>
                    <label class="toggle-switch">
                        <input type="checkbox" class="template-toggle" data-id="<?php echo $template['id']; ?>" <?php echo $template['is_active'] ? 'checked' : ''; ?>>
                        <span class="toggle-slider"></span>
                    </label>
                </div>
            </div>
            <div class="template-body">
                <div class="template-subject">
                    Subject: <?php echo e($template['subject']); ?>
                </div>
                <div class="template-preview">
                    <?php echo $template['body']; ?>
                </div>
            </div>
            <div class="template-actions">
                <a href="email-template-edit.php?id=<?php echo $template['id']; ?>" class="btn-secondary" style="flex: 1; text-align: center;">âœï¸ Edit Template</a>
                <button class="btn btn-primary preview-btn" data-id="<?php echo $template['id']; ?>">ðŸ‘ï¸ Preview</button>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Preview Modal -->
<div id="previewModal" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:1000; padding:40px; overflow:auto;">
    <div style="max-width:650px; margin:0 auto; background:white; border-radius:12px; overflow:hidden;">
        <div style="padding:20px; background:#f3f4f6; display:flex; justify-content:space-between; align-items:center;">
            <h3 style="margin:0;">Email Preview</h3>
            <button onclick="closePreview()" style="background:none; border:none; font-size:24px; cursor:pointer;">&times;</button>
        </div>
        <div id="previewContent" style="padding:0;"></div>
    </div>
</div>

<script>
const csrfToken = '<?php echo Security::generateCsrfToken(); ?>';

// Toggle template on/off
document.querySelectorAll('.template-toggle').forEach(toggle => {
    toggle.addEventListener('change', async function() {
        const id = this.dataset.id;
        const isActive = this.checked ? '1' : '0';
        
        const formData = new FormData();
        formData.append('ajax', '1');
        formData.append('id', id);
        formData.append('is_active', isActive);
        formData.append('csrf_token', csrfToken);
        
        console.log('Toggle template:', id, 'is_active:', isActive);
        
        try {
            const response = await fetch(window.location.href, { method: 'POST', body: formData });
            const text = await response.text();
            console.log('Toggle response:', text);
            
            let data;
            try {
                data = JSON.parse(text);
            } catch (parseErr) {
                console.error('Response is not JSON:', text.substring(0, 200));
                alert('Server returned an unexpected response. Check the console for details.');
                this.checked = !this.checked;
                return;
            }
            
            if (!data.success) {
                alert(data.message || 'Failed to update template status');
                this.checked = !this.checked;
            } else {
                console.log('Template updated successfully, affected rows:', data.affected);
            }
        } catch (e) {
            console.error('Toggle fetch error:', e);
            alert('Error updating template. Please try again.');
            this.checked = !this.checked;
        }
    });
});

// Preview functionality
const templates = <?php echo json_encode($templates); ?>;

document.querySelectorAll('.preview-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const id = this.dataset.id;
        const template = templates.find(t => t.id == id);
        if (template) {
            showPreview(template);
        }
    });
});

function showPreview(template) {
    const siteName = '<?php echo defined('SITE_NAME') ? SITE_NAME : 'azamanisub'; ?>';
    const year = new Date().getFullYear();
    
    let body = template.body
        .replace(/\{\{site_name\}\}/g, siteName)
        .replace(/\{\{first_name\}\}/g, 'John')
        .replace(/\{\{amount\}\}/g, '5,000.00')
        .replace(/\{\{balance\}\}/g, '25,000.00')
        .replace(/\{\{reference\}\}/g, 'VTU_TX_123456')
        .replace(/\{\{date\}\}/g, new Date().toLocaleString())
        .replace(/\{\{service\}\}/g, 'Airtime')
        .replace(/\{\{description\}\}/g, 'MTN Airtime purchase')
        .replace(/\{\{[^}]+\}\}/g, '[placeholder]');
    
    const html = `
        <div style="background:#f3f4f6;padding:30px;">
            <div style="max-width:600px;margin:0 auto;background:white;border-radius:12px;overflow:hidden;box-shadow:0 4px 6px rgba(0,0,0,0.1);">
                <div style="background:linear-gradient(135deg,#4f46e5,#7c3aed);padding:30px;text-align:center;">
                    <h1 style="margin:0;color:white;font-size:24px;">${siteName}</h1>
                </div>
                <div style="padding:30px;">${body}</div>
                <div style="background:#f9fafb;padding:20px;text-align:center;border-top:1px solid #e5e7eb;">
                    <p style="margin:0;color:#6b7280;font-size:12px;">Â© ${year} ${siteName}. All rights reserved.</p>
                </div>
            </div>
        </div>
    `;
    
    document.getElementById('previewContent').innerHTML = html;
    document.getElementById('previewModal').style.display = 'block';
}

function closePreview() {
    document.getElementById('previewModal').style.display = 'none';
}

document.getElementById('previewModal').addEventListener('click', function(e) {
    if (e.target === this) closePreview();
});
</script>

<?php require_once '../includes/footer.php'; ?>
