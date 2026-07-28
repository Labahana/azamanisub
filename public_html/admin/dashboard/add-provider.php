<?php
$pageTitle = 'Add API Provider';
require_once '../includes/header.php';
?>

<div class="page-header">
    <h1>Add New API Provider</h1>
    <p>Register a new service provider to the system.</p>
</div>

<div class="form-container">
    <form id="addProviderForm">
        <?php Security::getCsrfInput(); ?>
        <div id="form-message"></div>

        <div class="form-group">
            <label for="name">Provider Name</label>
            <input type="text" id="name" name="name" class="form-control" required placeholder="e.g. Rigasasub">
        </div>

        <div class="form-group">
            <label for="base_url">Base URL</label>
            <input type="url" id="base_url" name="base_url" class="form-control" required placeholder="e.g. https://rigasasub.com.ng/api/">
            <small>The root URL for this provider's API.</small>
        </div>

        <div class="form-group">
            <label>Supported Services</label>
            <div class="checkbox-group">
                <label><input type="checkbox" name="services[]" value="airtime"> Airtime</label>
                <label><input type="checkbox" name="services[]" value="data"> Data</label>
                <label><input type="checkbox" name="services[]" value="cable_tv"> Cable TV</label>
                <label><input type="checkbox" name="services[]" value="electricity"> Electricity</label>
                <label><input type="checkbox" name="services[]" value="exam"> Exam Pins</label>
                <label><input type="checkbox" name="services[]" value="smile"> Smile Internet</label>
                <label><input type="checkbox" name="services[]" value="alpha"> Alpha Internet</label>
                <label><input type="checkbox" name="services[]" value="kirani"> Kirani Internet</label>
            </div>
            <small>Select all services this provider supports.</small>
        </div>

        <div class="form-group">
            <button type="submit" class="btn-submit" id="submitBtn">Save Provider</button>
        </div>
    </form>
</div>

<script>
document.getElementById('addProviderForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const submitBtn = document.getElementById('submitBtn');
    const services = document.querySelectorAll('input[name="services[]"]:checked');
    
    if (services.length === 0) {
        adminModal.error('Please select at least one supported service.');
        return;
    }

    submitBtn.disabled = true;
    submitBtn.textContent = 'Saving...';
    
    const formData = new FormData(this);
    
    fetch('<?php echo url("ajax/admin-add-provider.php"); ?>', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            adminModal.success(data.message, {
                title: 'Provider Added!',
                onClose: function() {
                    window.location.href = '<?php echo url("admin/dashboard/api-settings.php"); ?>';
                }
            });
            this.reset();
        } else {
            adminModal.error(data.message);
        }
        if (data.csrf_token) {
            document.querySelector('input[name="csrf_token"]').value = data.csrf_token;
        }
    })
    .catch(error => {
        adminModal.error('An unexpected error occurred.');
        console.error(error);
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Save Provider';
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
