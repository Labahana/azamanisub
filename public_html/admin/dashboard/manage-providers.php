<?php
$pageTitle = 'Manage API Providers';
require_once '../includes/header.php';

$providerModel = new ApiProvider();
$providers = $providerModel->getAll();
?>

<div class="page-header">
    <h1>Manage API Providers</h1>
    <p>View and manage your registered service providers.</p>
</div>

<div class="table-container">
    <div class="action-bar" style="margin-bottom: 20px;">
        <a href="add-provider.php" class="btn btn-primary">Add New Provider</a>
    </div>

    <div id="page-message"></div>

    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Base URL</th>
                <th>Supported Services</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($providers)): ?>
                <tr>
                    <td colspan="6" style="text-align: center;">No providers found.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($providers as $provider): ?>
                    <tr id="row-<?php echo $provider['id']; ?>">
                        <td><?php echo e($provider['id']); ?></td>
                        <td><?php echo e($provider['name']); ?></td>
                        <td><?php echo e($provider['base_url']); ?></td>
                        <td>
                            <?php 
                            $services = json_decode($provider['supported_services'], true);
                            if (is_array($services)) {
                                $serviceLabels = [
                                    'airtime' => 'Airtime',
                                    'data' => 'Data',
                                    'cable_tv' => 'Cable TV',
                                    'electricity' => 'Electricity',
                                    'exam' => 'Exam Pins',
                                    'smile' => 'Smile Internet',
                                    'alpha' => 'Alpha Internet',
                                    'kirani' => 'Kirani Internet'
                                ];
                                $labels = array_map(function($svc) use ($serviceLabels) {
                                    return $serviceLabels[$svc] ?? ucfirst($svc);
                                }, $services);
                                echo implode(', ', $labels);
                            } else {
                                echo '-';
                            }
                            ?>
                        </td>
                        <td>
                            <span class="status-badge <?php echo $provider['status']; ?>">
                                <?php echo ucfirst($provider['status']); ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn-icon edit-btn" data-id="<?php echo $provider['id']; ?>" title="Edit">
                                &#9998; <!-- Pencil Char -->
                            </button>
                            
                            <?php if ($provider['status'] === 'active'): ?>
                                <button class="btn-icon status-btn deactivate" data-id="<?php echo $provider['id']; ?>" data-status="inactive" title="Deactivate">
                                    &#10060; <!-- X Char -->
                                </button>
                            <?php else: ?>
                                <button class="btn-icon status-btn activate" data-id="<?php echo $provider['id']; ?>" data-status="active" title="Activate">
                                    &#10004; <!-- Check Char -->
                                </button>
                            <?php endif; ?>

                            <button class="btn-icon delete-btn" data-id="<?php echo $provider['id']; ?>" title="Delete">
                                &#128465; <!-- Trash Char -->
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Edit Provider Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <span class="close-modal">&times;</span>
        <h2>Edit API Provider</h2>
        <form id="editProviderForm">
            <?php Security::getCsrfInput(); ?>
            <input type="hidden" name="action" value="update_provider">
            <input type="hidden" name="id" id="edit_id">
            
            <div id="modal-message"></div>

            <div class="form-group">
                <label for="edit_name">Provider Name</label>
                <input type="text" id="edit_name" name="name" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="edit_base_url">Base URL</label>
                <input type="url" id="edit_base_url" name="base_url" class="form-control" required>
            </div>

            <div class="form-group">
                <label for="edit_api_key">API Key / Token</label>
                <input type="text" id="edit_api_key" name="api_key" class="form-control" placeholder="Enter API key or token">
            </div>

            <div class="form-group">
                <label>Supported Services</label>
                <div class="checkbox-group">
                    <label><input type="checkbox" name="services[]" value="airtime" id="svc_airtime"> Airtime</label>
                    <label><input type="checkbox" name="services[]" value="data" id="svc_data"> Data</label>
                    <label><input type="checkbox" name="services[]" value="cable_tv" id="svc_cable_tv"> Cable TV</label>
                    <label><input type="checkbox" name="services[]" value="electricity" id="svc_electricity"> Electricity</label>
                    <label><input type="checkbox" name="services[]" value="exam" id="svc_exam"> Exam Pins</label>
                    <label><input type="checkbox" name="services[]" value="smile" id="svc_smile"> Smile Internet</label>
                    <label><input type="checkbox" name="services[]" value="alpha" id="svc_alpha"> Alpha Internet</label>
                    <label><input type="checkbox" name="services[]" value="kirani" id="svc_kirani"> Kirani Internet</label>
                </div>
            </div>

            <div class="form-group">
                <button type="submit" class="btn-submit" id="saveEditBtn">Save Changes</button>
            </div>
        </form>
    </div>
</div>




<script>
document.addEventListener('DOMContentLoaded', function() {
    const editModal = document.getElementById('editModal');
    const closeModal = document.querySelector('.close-modal');
    const pageMessage = document.getElementById('page-message');

    // Close Modal Logic
    closeModal.onclick = function() {
        editModal.style.display = 'none';
    }
    window.onclick = function(event) {
        if (event.target == editModal) {
            editModal.style.display = 'none';
        }
    }

    function showMessage(element, type, text) {
        element.className = 'message ' + type;
        element.innerHTML = text;
        setTimeout(() => { element.innerHTML = ''; element.className = ''; }, 3000);
    }
    
    // Helper to refresh CSRF token in forms
    function updateCsrf(token) {
        document.querySelectorAll('input[name="csrf_token"]').forEach(el => el.value = token);
    }

    // --- Status Change ---
    document.querySelectorAll('.status-btn').forEach(btn => {
        btn.addEventListener('click', async function() {
            const id = this.getAttribute('data-id');
            const newStatus = this.getAttribute('data-status');
            const csrfToken = document.querySelector('input[name="csrf_token"]').value;

            const confirmed = await adminModal.confirm({
                title: newStatus === 'active' ? 'Activate Provider' : 'Disable Provider',
                message: `Are you sure you want to set this provider to "${newStatus}"?`,
                type: newStatus === 'active' ? 'info' : 'warning',
                confirmText: 'Yes, Change Status'
            });
            
            if (!confirmed) return;
            
            adminModal.showProcessing('Updating provider status...');

            const formData = new FormData();
            formData.append('action', 'change_status');
            formData.append('id', id);
            formData.append('status', newStatus);
            formData.append('csrf_token', csrfToken);

            try {
                const res = await fetch('<?php echo url("ajax/admin-manage-provider.php"); ?>', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                
                if (data.success) {
                    adminModal.success('Provider status updated!', { reload: true });
                } else {
                    adminModal.error(data.message);
                }
                if (data.csrf_token) updateCsrf(data.csrf_token);
            } catch (err) {
                adminModal.error('Request failed. Please try again.');
            }
        });
    });

    // --- Delete Provider ---
    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', async function() {
            const id = this.getAttribute('data-id');
            const csrfToken = document.querySelector('input[name="csrf_token"]').value;

            const confirmed = await adminModal.confirm({
                title: 'Delete Provider',
                message: 'Are you sure you want to delete this provider? This action cannot be undone.',
                type: 'danger',
                confirmText: 'Yes, Delete'
            });
            
            if (!confirmed) return;
            
            adminModal.showProcessing('Deleting provider...');

            const formData = new FormData();
            formData.append('action', 'delete_provider');
            formData.append('id', id);
            formData.append('csrf_token', csrfToken);

            try {
                const res = await fetch('<?php echo url("ajax/admin-manage-provider.php"); ?>', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                
                if (data.success) {
                    adminModal.success(data.message, { 
                        onClose: () => document.getElementById('row-' + id).remove()
                    });
                } else {
                    adminModal.error(data.message);
                }
                if (data.csrf_token) updateCsrf(data.csrf_token);
            } catch (err) {
                adminModal.error('Request failed. Please try again.');
            }
        });
    });

    // --- Edit Provider (Open Modal) ---
    document.querySelectorAll('.edit-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const csrfToken = document.querySelector('input[name="csrf_token"]').value;
            
            const formData = new FormData();
            formData.append('action', 'get_provider');
            formData.append('id', id);
            formData.append('csrf_token', csrfToken);

            fetch('<?php echo url("ajax/admin-manage-provider.php"); ?>', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const p = data.data;
                    document.getElementById('edit_id').value = p.id;
                    document.getElementById('edit_name').value = p.name;
                    document.getElementById('edit_base_url').value = p.base_url;
                    document.getElementById('edit_api_key').value = p.api_key || '';
                    
                    // Reset checkboxes
                    document.querySelectorAll('input[name="services[]"]').forEach(cb => cb.checked = false);
                    if (p.services) {
                        p.services.forEach(svc => {
                            const cb = document.getElementById('svc_' + svc);
                            if (cb) cb.checked = true;
                        });
                    }

                    editModal.style.display = 'block';
                } else {
                    showMessage(pageMessage, 'error', data.message);
                }
                if (data.csrf_token) updateCsrf(data.csrf_token);
            })
            .catch(err => console.error(err));
        });
    });

    // --- Submit Edit Form ---
    document.getElementById('editProviderForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const modalMessage = document.getElementById('modal-message');
        const btn = document.getElementById('saveEditBtn');
        
        btn.disabled = true;
        btn.textContent = 'Saving...';

        const formData = new FormData(this);

        fetch('<?php echo url("ajax/admin-manage-provider.php"); ?>', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                location.reload(); 
            } else {
                modalMessage.className = 'message error';
                modalMessage.innerHTML = data.message;
            }
            if (data.csrf_token) updateCsrf(data.csrf_token);
        })
        .catch(err => {
             modalMessage.className = 'message error';
             modalMessage.innerHTML = 'System error.';
        })
        .finally(() => {
             btn.disabled = false;
             btn.textContent = 'Save Changes';
        });
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
