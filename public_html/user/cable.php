<?php
$pageTitle = 'Cable TV Subscription';
require_once 'includes/header.php';

$cable = new CableTV();
$providers = $cable->getProviders();
?>

<div class="page-header">
    <h1>Cable TV</h1>
    <p>Renew your DStv, GOtv, and StarTimes subscriptions instantly.</p>
</div>

<div class="form-container">
    <form id="cableForm">
        <?php Security::getCsrfInput(); ?>
        <div id="form-message"></div>

        <div class="form-group">
            <label for="provider_id">Select Provider</label>
            <select id="provider_id" name="provider_id" class="form-control" required>
                <option value="">-- Loading providers... --</option>
                <?php foreach ($providers as $provider): ?>
                    <option value="<?php echo e($provider['id']); ?>"><?php echo e(strtoupper($provider['name'])); ?></option>
                <?php endforeach; ?>
            </select>
            <p id="provider-load-hint" style="display:none;color:#dc3545;margin-top:8px;font-size:14px;"></p>
        </div>

        <div class="form-group">
            <label for="smartcard_number">Smartcard / IUC Number</label>
            <div class="input-group">
                <input type="text" id="smartcard_number" name="smartcard_number" class="form-control" required>
                <button type="button" id="verifyBtn" class="btn-secondary">Verify</button>
            </div>
            <div id="verification-result" class="text-center"></div>
        </div>

        <div class="form-group">
            <label for="cable_plan_id">Select Plan</label>
            <select id="cable_plan_id" name="cable_plan_id" class="form-control" required disabled>
                <option value="">-- Select a provider first --</option>
            </select>
        </div>

        <div class="summary-box">
            <h4>Price: <span id="price_display">-</span></h4>
        </div>

        <div class="form-group">
            <label for="transaction_pin">Transaction PIN</label>
            <input type="password" id="transaction_pin" name="transaction_pin" class="form-control" required maxlength="4" placeholder="Your 4-digit PIN">
        </div>

        <div class="form-group">
            <button type="submit" class="btn-submit" id="submitBtn">Pay Subscription</button>
        </div>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>

<style>
.input-group { display: flex; }
.input-group .form-control { flex-grow: 1; border-top-right-radius: 0; border-bottom-right-radius: 0; }
.input-group .btn-secondary { border-top-left-radius: 0; border-bottom-left-radius: 0; }
#verification-result { margin-top: 10px; font-weight: bold; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const providerSelect = document.getElementById('provider_id');
    const planSelect = document.getElementById('cable_plan_id');
    const verifyBtn = document.getElementById('verifyBtn');
    const smartcardInput = document.getElementById('smartcard_number');
    const verificationResult = document.getElementById('verification-result');
    const csrfTokenInput = document.querySelector('input[name="csrf_token"]');
    const providerLoadHint = document.getElementById('provider-load-hint');
    let plansCache = {};

    /** Load providers from API (same table as admin cable-providers page). */
    function loadProviders() {
        fetch('<?php echo url("ajax/get-cable-providers.php"); ?>')
            .then(response => response.json())
            .then(data => {
                providerSelect.innerHTML = '<option value="">-- Select a provider --</option>';
                if (data.success && data.providers && data.providers.length > 0) {
                    data.providers.forEach(p => {
                        const opt = document.createElement('option');
                        opt.value = p.id;
                        opt.textContent = p.label || p.name.toUpperCase();
                        providerSelect.appendChild(opt);
                    });
                    providerLoadHint.style.display = 'none';
                } else {
                    providerSelect.innerHTML = '<option value="">-- No providers --</option>';
                    providerLoadHint.textContent = data.message || 'No cable providers found. Admin should add them in Cable Providers.';
                    providerLoadHint.style.display = 'block';
                }
            })
            .catch(() => {
                providerSelect.innerHTML = '<option value="">-- Select a provider --</option>';
                // Keep any options rendered by PHP as fallback
                <?php if (!empty($providers)): ?>
                const phpProviders = <?php echo json_encode(array_map(function ($p) {
                    return ['id' => (int)$p['id'], 'label' => strtoupper($p['name'])];
                }, $providers)); ?>;
                phpProviders.forEach(p => {
                    const opt = document.createElement('option');
                    opt.value = p.id;
                    opt.textContent = p.label;
                    providerSelect.appendChild(opt);
                });
                <?php else: ?>
                providerLoadHint.textContent = 'Could not load providers. Refresh the page or contact admin.';
                providerLoadHint.style.display = 'block';
                <?php endif; ?>
            });
    }

    loadProviders();

    function setVerificationSuccess(name) {
        verificationResult.style.color = '#28a745';
        verificationResult.textContent = '';
        verificationResult.appendChild(document.createTextNode('Customer: ' + (name || 'Verified')));
    }

    function setVerificationError(message) {
        verificationResult.style.color = '#dc3545';
        verificationResult.textContent = message || 'Verification failed';
    }

    function fetchPlans(providerId) {
        planSelect.disabled = true;
        planSelect.innerHTML = '<option>Loading plans...</option>';
        if(plansCache[providerId]) {
            populatePlans(plansCache[providerId]);
            return;
        }
        fetch(`<?php echo url("ajax/get-cable-plans.php"); ?>?provider_id=${providerId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    plansCache[providerId] = data.plans;
                    populatePlans(data.plans);
                } else {
                    planSelect.innerHTML = '<option>-- No plans available --</option>';
                    if (data.message) {
                        toast.error(data.message);
                    }
                }
            })
            .catch(() => {
                planSelect.innerHTML = '<option>-- Could not load plans --</option>';
                toast.error('Could not load cable plans. Please try again.');
            });
    }

    function populatePlans(plans) {
        planSelect.innerHTML = '<option value="">-- Select a plan --</option>';
        if (plans.length > 0) {
            plans.forEach(plan => {
                const option = document.createElement('option');
                option.value = plan.id;
                option.textContent = `${plan.name} - ₦${plan.price}`;
                option.dataset.price = plan.price;
                planSelect.appendChild(option);
            });
            planSelect.disabled = false;
        } else {
            planSelect.innerHTML = '<option>-- No plans available --</option>';
        }
    }
    
    providerSelect.addEventListener('change', function() {
        if(this.value) fetchPlans(this.value);
        verificationResult.innerHTML = '';
    });
    
    planSelect.addEventListener('change', function() {
        const selectedPlan = this.options[this.selectedIndex];
        const price = selectedPlan ? selectedPlan.dataset.price : 0;
        document.getElementById('price_display').textContent = '₦' + parseFloat(price || 0).toFixed(2);
    });

    verifyBtn.addEventListener('click', function() {
        const providerId = providerSelect.value;
        const smartcardNumber = smartcardInput.value;
        if (!providerId || !smartcardNumber) {
            alert('Please select a provider and enter a smartcard number.');
            return;
        }
        
        verificationResult.innerHTML = 'Verifying...';
        this.disabled = true;
        
        const formData = new FormData();
        formData.append('provider_id', providerId);
        formData.append('smartcard_number', smartcardNumber);
        formData.append('csrf_token', csrfTokenInput.value);
        
        fetch('<?php echo url("ajax/verify-smartcard.php"); ?>', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    setVerificationSuccess(data.customer_name);
                } else {
                    setVerificationError(data.message);
                }
                 if(data.csrf_token) { csrfTokenInput.value = data.csrf_token; }
            })
            .finally(() => this.disabled = false);
    });
    
    // Handle AJAX form submission with confirmation modal
    const cableForm = document.getElementById('cableForm');
    cableForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        // Get form values for confirmation
        const selectedProvider = providerSelect.options[providerSelect.selectedIndex];
        const selectedPlan = planSelect.options[planSelect.selectedIndex];
        const smartcardNumber = smartcardInput.value;
        
        if (!selectedProvider.value || !selectedPlan.value || !smartcardNumber) {
            toast.error('Please fill in all required fields.');
            return;
        }
        
        const providerName = selectedProvider.textContent;
        const planName = selectedPlan.textContent;
        const price = parseFloat(selectedPlan.dataset.price) || 0;
        
        // Step 1: Show confirmation modal
        const confirmed = await confirmModal.confirm({
            service: 'Cable TV Subscription',
            network: providerName,
            phone: smartcardNumber,
            plan: planName,
            total: price
        });
        
        if (!confirmed) {
            return; // User cancelled
        }
        
        // Step 2: Show processing state
        confirmModal.showProcessing('Processing your cable subscription...');
        
        // Step 3: Make the API request
        try {
            const response = await fetch('<?php echo url("ajax/process-cable.php"); ?>', { 
                method: 'POST', 
                body: new FormData(this) 
            });
            
            const data = await response.json();
            
            if (data.success) {
                confirmModal.showSuccess(data.message, {
                    phone: smartcardNumber,
                    amount: price,
                    reference: data.reference || null
                });
                this.reset();
                planSelect.innerHTML = '<option value="">-- Select a provider first --</option>';
                planSelect.disabled = true;
                verificationResult.innerHTML = '';
                document.getElementById('price_display').textContent = '-';
            } else {
                let errorMsg = data.message;
                if (errorMsg.toLowerCase().includes('api') || errorMsg.toLowerCase().includes('sql')) {
                    errorMsg = 'Transaction could not be completed. Please try again later.';
                }
                confirmModal.showError(errorMsg, true);
            }
            
            if (data.csrf_token) { csrfTokenInput.value = data.csrf_token; }
        } catch (error) {
            console.error('Error:', error);
            confirmModal.showError('A network error occurred. Please check your connection and try again.', true);
        }
    });
});
</script>
