<?php
$pageTitle = 'Add Data Plan Type';
require_once '../includes/header.php';

// Fetch networks for dropdown
$pdo = Database::getInstance()->getConnection();
$networks = $pdo->query("SELECT * FROM networks WHERE status = 'active' ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="card api-card">
    <h3>Add Data Plan Type</h3>
    <form id="addPlanTypeForm">
        <div id="form-message"></div>
        
        <div class="form-group">
            <label>Plan Type Name</label>
            <input type="text" name="name" class="form-control" required placeholder="e.g. SME, Corporate, Gifting">
        </div>
        
        <div class="form-group">
            <label>Network</label>
            <select name="network_id" class="form-control" required>
                <option value="">-- Select Network --</option>
                <?php foreach ($networks as $network): ?>
                    <option value="<?php echo $network['id']; ?>"><?php echo e($network['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label>Description (Optional)</label>
            <textarea name="description" class="form-control" rows="3"></textarea>
        </div>

        <div class="form-group">
            <button type="submit" class="btn-submit">Add Plan Type</button>
        </div>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>



<script>
document.getElementById('addPlanTypeForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const submitBtn = this.querySelector('.btn-submit');
    
    submitBtn.disabled = true;
    submitBtn.textContent = 'Saving...';
    
    const formData = new FormData(this);
    const csrfToken = "<?php echo Security::generateCsrfToken(); ?>";
    formData.append('csrf_token', csrfToken);
    
    const targetUrl = '<?php echo url("ajax/admin-add-data-plan-type.php"); ?>';

    fetch(targetUrl, { method: 'POST', body: formData })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.text().then(text => {
            try {
                return JSON.parse(text);
            } catch (e) {
                console.error('Server response:', text);
                throw new Error('Invalid JSON response');
            }
        });
    })
    .then(data => {
        if (data.success) {
            adminModal.success(data.message, { title: 'Plan Type Added!' });
            this.reset();
        } else {
            adminModal.error(data.message);
        }
    })
    .catch(err => {
        adminModal.error('Error: ' + err.message);
        console.error('Fetch error:', err);
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Add Plan Type';
    });
});
</script>
