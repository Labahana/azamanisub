<?php
$pageTitle = 'Buy Airtime';
require_once 'includes/header.php';

$airtime = new Airtime();
$networks = $airtime->getNetworks();
?>

<div class="page-header">
    <h1>Buy Airtime</h1>
    <p>Top up any mobile phone instantly.</p>
</div>

<div class="form-container">
    <form id="airtimeForm">
        <?php Security::getCsrfInput(); ?>
        <div id="form-message"></div>

        <div class="form-group">
            <label>Select Network</label>
            <div class="network-selector">
                <?php foreach ($networks as $network): ?>
                    <label class="network-option">
                        <input type="radio" name="network_id" value="<?php echo e($network['id']); ?>" data-discount="<?php echo e($network['airtime_discount']); ?>" required>
                        <div class="network-card">
                            <img src="<?php echo e(url('assets/images/networks/' . strtolower($network['name']) . '.jpg')); ?>" alt="<?php echo e($network['name']); ?>">
                            <span><?php echo e($network['name']); ?></span>
                        </div>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="phone">Phone Number</label>
            <input type="tel" id="phone" name="phone" class="form-control" required placeholder="08031234567" autocomplete="tel">
        </div>

        <div class="form-group">
            <label for="amount">Amount (&#8358;)</label>
            <input type="number" id="amount" name="amount" class="form-control" required min="50" max="10000" placeholder="50 - 10,000">
        </div>

        <div class="summary-box">
            <p>Discount: <span id="discount_amount_display">-</span></p>
            <h4>You Pay: <span id="final_cost_display">-</span></h4>
        </div>

        <div class="form-group">
            <label for="transaction_pin">Transaction PIN</label>
            <input type="password" id="transaction_pin" name="transaction_pin" class="form-control" required maxlength="4" placeholder="Your 4-digit PIN">
        </div>

        <div class="form-group">
            <button type="submit" class="btn-submit" id="submitBtn">Purchase Airtime</button>
        </div>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const amountInput = document.getElementById('amount');
    const networkInputs = document.querySelectorAll('input[name="network_id"]');
    const phoneInput = document.getElementById('phone');

    const phoneValidator = PhoneUtils.attachPhoneValidator(phoneInput);

    networkInputs.forEach(input => input.addEventListener('change', () => phoneValidator.updateHint()));
    
    function calculateCost() {
        const amount = parseFloat(amountInput.value) || 0;
        const selectedNetwork = document.querySelector('input[name="network_id"]:checked');
        
        if (!selectedNetwork || amount < 50) {
            document.getElementById('discount_amount_display').textContent = '₦0.00';
            document.getElementById('final_cost_display').textContent = '₦0.00';
            return;
        }
        
        const discountPercentage = parseFloat(selectedNetwork.dataset.discount) || 0;
        const discountAmount = (amount * discountPercentage) / 100;
        const finalCost = amount - discountAmount;
        
        document.getElementById('discount_amount_display').textContent = '₦' + discountAmount.toFixed(2);
        document.getElementById('final_cost_display').textContent = '₦' + finalCost.toFixed(2);
    }
    
    amountInput.addEventListener('input', calculateCost);
    networkInputs.forEach(input => input.addEventListener('change', calculateCost));

    // Handle AJAX submission with confirmation modal
    const airtimeForm = document.getElementById('airtimeForm');
    airtimeForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        // Get form values for confirmation
        const selectedNetwork = document.querySelector('input[name="network_id"]:checked');
        const phone = document.getElementById('phone').value;
        const amount = parseFloat(document.getElementById('amount').value) || 0;
        
        if (!selectedNetwork || !phone || amount < 50) {
            toast.error('Please fill in all required fields.');
            return;
        }

        const phoneCheck = PhoneUtils.validate(phone);
        if (!phoneCheck.valid) {
            toast.error(phoneCheck.message);
            phoneInput.focus();
            return;
        }
        const networkName = selectedNetwork.closest('.network-option').querySelector('span').textContent.trim();
        const discountPercentage = parseFloat(selectedNetwork.dataset.discount) || 0;
        const discountAmount = (amount * discountPercentage) / 100;
        const finalCost = amount - discountAmount;
        
        // Step 1: Show confirmation modal
        const confirmed = await confirmModal.confirm({
            service: 'Airtime Purchase',
            network: networkName,
            phone: phone,
            amount: amount,
            discount: discountAmount > 0 ? discountAmount : null,
            total: finalCost
        });
        
        if (!confirmed) {
            return; // User cancelled
        }
        
        // Step 2: Show processing state
        confirmModal.showProcessing('Processing your airtime purchase...');
        
        // Step 3: Make the API request
        const formData = new FormData(airtimeForm);
        
        try {
            const response = await fetch('<?php echo url("ajax/process-airtime.php"); ?>', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Step 4a: Show success
                confirmModal.showSuccess(data.message, {
                    phone: phone,
                    amount: amount,
                    reference: data.reference || null
                });
                airtimeForm.reset();
                calculateCost();
            } else {
                // Step 4b: Show error (user-friendly message)
                let errorMsg = data.message;
                // Sanitize error for security - don't show technical details
                if (errorMsg.toLowerCase().includes('api') || errorMsg.toLowerCase().includes('sql') || errorMsg.toLowerCase().includes('error')) {
                    if (!errorMsg.toLowerCase().includes('insufficient') && !errorMsg.toLowerCase().includes('balance') && !errorMsg.toLowerCase().includes('pin')) {
                        errorMsg = 'Transaction could not be completed. Please try again later.';
                    }
                }
                confirmModal.showError(errorMsg, true);
            }
            
            // Update CSRF token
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
