<?php
$pageTitle = 'Electricity Bill';
require_once 'includes/header.php';

$elec = new Electricity();
$discos = $elec->getDiscos();
?>

<div class="page-header">
    <h1>Electricity</h1>
    <p>Pay your prepaid and postpaid electricity bills with ease.</p>
</div>

<div class="form-container">
    <form id="electricityForm">
        <?php Security::getCsrfInput(); ?>
        <div id="form-message"></div>

        <div class="form-group">
            <label for="disco_id">Select Distributor (DISCO)</label>
            <select id="disco_id" name="disco_id" class="form-control" required>
                <option value="">-- Select a distributor --</option>
                <?php foreach ($discos as $disco): ?>
                    <option value="<?php echo e($disco['id']); ?>"><?php echo e($disco['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Meter Type</label>
            <select id="meter_type" name="meter_type" class="form-control" required>
                <option value="prepaid">Prepaid</option>
                <option value="postpaid">Postpaid</option>
            </select>
        </div>

        <div class="form-group">
            <label for="meter_number">Meter Number</label>
            <div class="input-group">
                <input type="text" id="meter_number" name="meter_number" class="form-control" required>
                <button type="button" id="verifyBtn" class="btn-secondary">Verify</button>
            </div>
            <div id="verification-result" class="text-center"></div>
        </div>
        
        <div class="form-group">
            <label for="amount">Amount</label>
            <input type="number" id="amount" name="amount" class="form-control" required min="100" max="100000" placeholder="Minimum amount is ₦100">
        </div>

        <div class="summary-box">
            <h4>You Pay: <span id="price_display">₦0.00</span></h4>
        </div>

        <div class="form-group">
            <label for="transaction_pin">Transaction PIN</label>
            <input type="password" id="transaction_pin" name="transaction_pin" class="form-control" required maxlength="4" placeholder="Your 4-digit PIN">
        </div>

        <div class="form-group">
            <button type="submit" class="btn-submit" id="submitBtn">Pay Bill</button>
        </div>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const discoSelect = document.getElementById('disco_id');
    const verifyBtn = document.getElementById('verifyBtn');
    const meterInput = document.getElementById('meter_number');
    const verificationResult = document.getElementById('verification-result');
    const amountInput = document.getElementById('amount');
    const csrfTokenInput = document.querySelector('input[name="csrf_token"]');
    const meterTypeInput = document.getElementById('meter_type');

    discoSelect.addEventListener('change', () => {
        verificationResult.innerHTML = '';
    });
    amountInput.addEventListener('input', () => {
        document.getElementById('price_display').textContent = '₦' + parseFloat(amountInput.value || 0).toFixed(2);
    });

    function setVerificationSuccess(name, address) {
        verificationResult.style.color = '#28a745';
        verificationResult.textContent = '';
        const line1 = document.createElement('div');
        line1.textContent = 'Customer: ' + (name || 'Verified');
        verificationResult.appendChild(line1);
        if (address) {
            const line2 = document.createElement('small');
            line2.textContent = 'Address: ' + address;
            verificationResult.appendChild(line2);
        }
    }

    function setVerificationError(message) {
        verificationResult.style.color = '#dc3545';
        verificationResult.textContent = message || 'Verification failed';
    }

    verifyBtn.addEventListener('click', function() {
        const discoId = discoSelect.value;
        const meterNumber = meterInput.value;
        if (!discoId || !meterNumber) {
            alert('Please select a distributor and enter a meter number.');
            return;
        }
        
        verificationResult.innerHTML = 'Verifying...';
        this.disabled = true;
        
        const formData = new FormData();
        formData.append('disco_id', discoId);
        formData.append('meter_number', meterNumber);
        formData.append('meter_type', meterTypeInput.value);
        formData.append('csrf_token', csrfTokenInput.value);
        
        fetch('<?php echo url("ajax/verify-meter.php"); ?>', { method: 'POST', body: formData })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    setVerificationSuccess(data.customer_name, data.customer_address);
                } else {
                    setVerificationError(data.message);
                }
                if(data.csrf_token) { csrfTokenInput.value = data.csrf_token; }
            })
            .finally(() => this.disabled = false);
    });
    
    // Handle AJAX form submission with confirmation modal
    const electricityForm = document.getElementById('electricityForm');
    electricityForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        
        // Get form values for confirmation
        const selectedDisco = discoSelect.options[discoSelect.selectedIndex];
        const meterNumber = meterInput.value;
        const amount = parseFloat(amountInput.value) || 0;
        
        if (!selectedDisco.value || !meterNumber || amount < 100) {
            toast.error('Please fill in all required fields. Minimum amount is ₦100.');
            return;
        }
        
        const discoName = selectedDisco.textContent;
        
        // Step 1: Show confirmation modal
        const confirmed = await confirmModal.confirm({
            service: 'Electricity Bill Payment',
            network: discoName,
            phone: meterNumber,
            amount: amount,
            total: amount
        });
        
        if (!confirmed) {
            return; // User cancelled
        }
        
        // Step 2: Show processing state
        confirmModal.showProcessing('Processing your electricity payment...');
        
        // Step 3: Make the API request
        try {
            const response = await fetch('<?php echo url("ajax/process-electricity.php"); ?>', { 
                method: 'POST', 
                body: new FormData(this) 
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Show token if available (for prepaid)
                let successDetails = {
                    phone: meterNumber,
                    amount: amount,
                    reference: data.reference || null
                };
                if (data.token) {
                    successDetails.reference = `Token: ${data.token}`;
                }
                confirmModal.showSuccess(data.message, successDetails);
                this.reset();
                verificationResult.innerHTML = '';
                document.getElementById('price_display').textContent = '₦0.00';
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
