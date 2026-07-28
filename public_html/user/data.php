<?php
$pageTitle = 'Buy Data';
require_once 'includes/header.php';

$data = new Data();
$networks = $data->getNetworksWithData();
?>

<div class="page-header">
    <h1>Buy Data</h1>
    <p>Get instant data bundles for any network.</p>
</div>

<div class="form-container">
    <form id="dataForm">
        <?php Security::getCsrfInput(); ?>
        <div id="form-message"></div>

        <div class="form-group">
            <label>Select Network</label>
            <div class="network-selector">
                <?php foreach ($networks as $network): ?>
                    <label class="network-option">
                        <input type="radio" name="network_id" value="<?php echo e($network['id']); ?>" data-discount="<?php echo e($network['data_discount']); ?>" required>
                        <div class="network-card">
                            <img src="<?php echo e(url('assets/images/networks/' . strtolower($network['name']) . '.jpg')); ?>" alt="<?php echo e($network['name']); ?>">
                            <span><?php echo e($network['name']); ?></span>
                        </div>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="form-group">
            <label for="plan_type_id">Select Plan Type</label>
            <select id="plan_type_id" name="plan_type_id" class="form-control" required disabled>
                <option value="">-- Select a network first --</option>
            </select>
        </div>
        
        <div class="form-group">
            <label for="data_plan_id">Select Data Plan</label>
            <select id="data_plan_id" name="data_plan_id" class="form-control" required disabled>
                <option value="">-- Select a plan type first --</option>
            </select>
        </div>

        <div class="form-group">
            <label for="phone">Phone Number</label>
            <input type="tel" id="phone" name="phone" class="form-control" required placeholder="08031234567" autocomplete="tel">
        </div>

        <div class="summary-box">
            <p>Price: <span id="price_display">-</span></p>
            <!-- Discount removed -->
            <h4>You Pay: <span id="final_cost_display">-</span></h4>
        </div>

        <div class="form-group">
            <label for="transaction_pin">Transaction PIN</label>
            <input type="password" id="transaction_pin" name="transaction_pin" class="form-control" required maxlength="4" placeholder="Your 4-digit PIN">
        </div>

        <div class="form-group">
            <button type="submit" class="btn-submit" id="submitBtn">Purchase Data</button>
        </div>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const networkInputs = document.querySelectorAll('input[name="network_id"]');
    const planTypeSelect = document.getElementById('plan_type_id');
    const planSelect = document.getElementById('data_plan_id');
    const phoneInput = document.getElementById('phone');

    const phoneValidator = PhoneUtils.attachPhoneValidator(phoneInput);

    function updateSummary() {
        const selectedPlan = planSelect.options[planSelect.selectedIndex];
        if (!selectedPlan || !selectedPlan.value) {
            resetSummary();
            return;
        }

        const price = parseFloat(selectedPlan.dataset.price) || 0;
        // Discount removed
        
        const finalCost = price;

        document.getElementById('price_display').textContent = '₦' + price.toFixed(2);
        // document.getElementById('discount_amount_display').textContent = '₦' + discountAmount.toFixed(2); // Hidden
        document.getElementById('final_cost_display').textContent = '₦' + finalCost.toFixed(2);
    }
    
    function resetSummary() {
        document.getElementById('price_display').textContent = '₦0.00';
        // document.getElementById('discount_amount_display').textContent = '₦0.00';
        document.getElementById('final_cost_display').textContent = '₦0.00';
    }

    // Step 1: Fetch Plan Types when Network is selected
    function fetchPlanTypes(networkId) {
        // Reset sub-dropdowns
        planTypeSelect.innerHTML = '<option>Loading types...</option>';
        planTypeSelect.disabled = true;
        planSelect.innerHTML = '<option value="">-- Select a plan type first --</option>';
        planSelect.disabled = true;
        resetSummary();

        fetch(`<?php echo url("ajax/get-data-plan-types.php"); ?>?network_id=${networkId}`)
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
                if (data.success && data.types.length > 0) {
                    populatePlanTypes(data.types);
                } else {
                    planTypeSelect.innerHTML = '<option value="">-- No categories found --</option>';
                }
            })
            .catch(error => {
                console.error('Error fetching types:', error);
                planTypeSelect.innerHTML = '<option value="">-- Error loading types --</option>';
            });
    }

    function populatePlanTypes(types) {
        planTypeSelect.innerHTML = '<option value="">-- Select Plan Type --</option>';
        types.forEach(type => {
            const option = document.createElement('option');
            option.value = type.id; // Using ID now
            option.textContent = type.name; // e.g. SME, Corporate
            planTypeSelect.appendChild(option);
        });
        planTypeSelect.disabled = false;
    }

    // Step 2: Fetch Plans when Plan Type is selected
    function fetchPlans(networkId, typeId) {
        planSelect.innerHTML = '<option>Loading plans...</option>';
        planSelect.disabled = true;
        resetSummary();

        fetch(`<?php echo url("ajax/get-data-plans.php"); ?>?network_id=${networkId}&plan_type_id=${typeId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.plans.length > 0) {
                    populatePlans(data.plans);
                } else {
                    planSelect.innerHTML = '<option value="">-- No plans available --</option>';
                }
            })
            .catch(error => console.error('Error fetching plans:', error));
    }

    function populatePlans(plans) {
        planSelect.innerHTML = '<option value="">-- Select Data Plan --</option>';
        plans.forEach(plan => {
            const option = document.createElement('option');
            option.value = plan.id;
            option.textContent = `${plan.name} (${plan.validity}) - ₦${plan.price}`;
            option.dataset.price = plan.price;
            option.dataset.planName = plan.name;
            option.dataset.dataSize = plan.size || plan.name;
            option.dataset.validity = plan.validity || '';
            planSelect.appendChild(option);
        });
        planSelect.disabled = false;
    }

    function formatSuccessDate() {
        return new Date().toLocaleString('en-NG', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric',
            hour: 'numeric',
            minute: '2-digit'
        });
    }

    function buildDataSuccessMessage(dataSize, planName, phone) {
        const sizeLabel = (dataSize || 'Data').trim();
        const nameLabel = (planName || 'plan').trim();
        return `${sizeLabel} (${nameLabel}) has been successfully credited to ${phone} on ${formatSuccessDate()}.`;
    }

    networkInputs.forEach(input => {
        input.addEventListener('change', function() {
            fetchPlanTypes(this.value);
            phoneValidator.updateHint();
        });
    });

    planTypeSelect.addEventListener('change', function() {
        const selectedNetwork = document.querySelector('input[name="network_id"]:checked');
        if (selectedNetwork && this.value) {
            fetchPlans(selectedNetwork.value, this.value);
        } else {
            planSelect.innerHTML = '<option value="">-- Select a plan type first --</option>';
            planSelect.disabled = true;
        }
    });
    
    planSelect.addEventListener('change', updateSummary);

    // Handle AJAX form submission with confirmation modal
    const dataForm = document.getElementById('dataForm');
    dataForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        // Get form values for confirmation
        const selectedNetwork = document.querySelector('input[name="network_id"]:checked');
        const selectedPlan = planSelect.options[planSelect.selectedIndex];
        const phone = document.getElementById('phone').value;
        
        if (!selectedNetwork || !selectedPlan.value || !phone) {
            toast.error('Please fill in all required fields.');
            return;
        }

        const networkName = selectedNetwork.closest('.network-option').querySelector('span').textContent.trim();
        const phoneCheck = PhoneUtils.validate(phone);
        if (!phoneCheck.valid) {
            toast.error(phoneCheck.message);
            phoneInput.focus();
            return;
        }
        const planName = selectedPlan.dataset.planName || selectedPlan.textContent;
        const dataSize = selectedPlan.dataset.dataSize || '';
        const normalizedPhone = phoneCheck.normalized || phone;
        const price = parseFloat(selectedPlan.dataset.price) || 0;
        const discountPercentage = parseFloat(selectedNetwork.dataset.discount) || 0;
        const discountAmount = (price * discountPercentage) / 100;
        const finalCost = price - discountAmount;
        
        // Step 1: Show confirmation modal
        const confirmed = await confirmModal.confirm({
            service: 'Data Purchase',
            network: networkName,
            phone: phone,
            plan: planName,
            amount: price,
            discount: discountAmount > 0 ? discountAmount : null,
            total: finalCost
        });
        
        if (!confirmed) {
            return; // User cancelled
        }
        
        // Step 2: Show processing state
        confirmModal.showProcessing('Processing your data purchase...');
        
        // Step 3: Make the API request
        const formData = new FormData(this);
        
        try {
            const response = await fetch('<?php echo url("ajax/process-data.php"); ?>', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                confirmModal.showSuccess('Transaction Successful!', {
                    subtitle: 'Your data bundle is on its way.',
                    bodyMessage: buildDataSuccessMessage(dataSize, planName, normalizedPhone)
                });
                this.reset();
                planTypeSelect.innerHTML = '<option value="">-- Select a network first --</option>';
                planTypeSelect.disabled = true;
                planSelect.innerHTML = '<option>-- Select a network first --</option>';
                planSelect.disabled = true;
                resetSummary();
            } else {
                // Step 4b: Show error (user-friendly message)
                let errorMsg = data.message;
                if (errorMsg.toLowerCase().includes('api') || errorMsg.toLowerCase().includes('sql')) {
                    if (!errorMsg.toLowerCase().includes('insufficient') && !errorMsg.toLowerCase().includes('balance') && !errorMsg.toLowerCase().includes('pin')) {
                        errorMsg = 'Transaction could not be completed. Please try again later.';
                    }
                }
                confirmModal.showError(errorMsg, true);
            }
            
            if (data.csrf_token) {
                document.querySelector('input[name="csrf_token"]').value = data.csrf_token;
            }
        } catch (error) {
            console.error('Error:', error);
            confirmModal.showError('A network error occurred. Please check your connection and try again.', true);
        }
    });
});
</script>
