<?php
$pageTitle = 'Exam PINs';
require_once 'includes/header.php';

$exam = new ExamPins();
$providers = $exam->getProviders();
?>

<div class="page-header">
    <h1>Buy Exam PINs</h1>
    <p>Get your WAEC, NECO, and NABTEB result checker PINs instantly.</p>
</div>

<div class="form-container">
    <form id="examForm">
        <?php Security::getCsrfInput(); ?>
        <div id="form-message"></div>

        <div class="form-group">
            <label for="provider_id">Select Exam Type</label>
            <select id="provider_id" name="provider_id" class="form-control" required>
                <option value="">-- Select an option --</option>
                <?php foreach ($providers as $provider): ?>
                    <option value="<?php echo e($provider['id']); ?>" data-price="<?php echo e($provider['price']); ?>">
                        <?php echo e($provider['name']); ?> - <?php echo e(format_price($provider['price'])); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="quantity">Quantity</label>
            <input type="number" id="quantity" name="quantity" class="form-control" required min="1" max="10" value="1">
        </div>

        <div class="summary-box">
            <h4>Total Price: <span id="price_display">₦0.00</span></h4>
        </div>

        <div class="form-group">
            <label for="transaction_pin">Transaction PIN</label>
            <input type="password" id="transaction_pin" name="transaction_pin" class="form-control" required maxlength="4" placeholder="Your 4-digit PIN">
        </div>

        <div class="form-group">
            <button type="submit" class="btn-submit" id="submitBtn">Buy PIN</button>
        </div>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const providerSelect = document.getElementById('provider_id');
    const quantityInput = document.getElementById('quantity');
    const csrfTokenInput = document.querySelector('input[name="csrf_token"]');
    const examForm = document.getElementById('examForm');

    function updatePrice() {
        const selectedProvider = providerSelect.options[providerSelect.selectedIndex];
        const price = parseFloat(selectedProvider ? selectedProvider.dataset.price : 0) || 0;
        const quantity = parseInt(quantityInput.value) || 0;
        const totalPrice = price * quantity;
        document.getElementById('price_display').textContent = '₦' + totalPrice.toFixed(2);
        return totalPrice;
    }

    providerSelect.addEventListener('change', updatePrice);
    quantityInput.addEventListener('input', updatePrice);
    
    // Initial calculation
    updatePrice();
    
    // Handle AJAX submission with confirmation modal
    examForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        // Get form values for confirmation
        const selectedProvider = providerSelect.options[providerSelect.selectedIndex];
        const quantity = parseInt(quantityInput.value) || 0;
        
        if (!selectedProvider || !selectedProvider.value || quantity < 1) {
            toast.error('Please fill in all required fields.');
            return;
        }
        
        const providerName = selectedProvider.textContent.trim().split(' - ')[0];
        const unitPrice = parseFloat(selectedProvider.dataset.price) || 0;
        const totalPrice = unitPrice * quantity;
        
        // Step 1: Show confirmation modal
        const confirmed = await confirmModal.confirm({
            service: 'Exam PIN Purchase',
            exam: providerName,
            quantity: quantity,
            unitPrice: unitPrice,
            total: totalPrice
        });
        
        if (!confirmed) {
            return; // User cancelled
        }
        
        // Step 2: Show processing state
        confirmModal.showProcessing('Processing your exam PIN purchase...');
        
        // Step 3: Make the API request
        const formData = new FormData(examForm);
        
        try {
            const response = await fetch('<?php echo url("ajax/process-exam-pin.php"); ?>', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Step 4a: Show success
                confirmModal.showSuccess(data.message, {
                    exam: providerName,
                    quantity: quantity,
                    total: totalPrice,
                    reference: data.reference || null
                });
                examForm.reset();
                updatePrice();
            } else {
                // Step 4b: Show error
                let errorMsg = data.message;
                if (errorMsg.toLowerCase().includes('api') || errorMsg.toLowerCase().includes('sql') || errorMsg.toLowerCase().includes('error')) {
                    if (!errorMsg.toLowerCase().includes('insufficient') && !errorMsg.toLowerCase().includes('balance') && !errorMsg.toLowerCase().includes('pin')) {
                        errorMsg = 'Transaction could not be completed. Please try again later.';
                    }
                }
                confirmModal.showError(errorMsg, true);
            }
            
            // Update CSRF token
            if (data.csrf_token) {
                csrfTokenInput.value = data.csrf_token;
            }
        } catch (error) {
            console.error('Error:', error);
            confirmModal.showError('A network error occurred. Please check your connection and try again.', true);
        }
    });
});
</script>
