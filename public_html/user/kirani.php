<?php
$pageTitle = 'Kirani';
require_once 'includes/header.php';
require_once 'includes/internet-purchase-assets.php';

$kirani = new Kirani();
$plans = $kirani->getPlans();
?>

<div class="isp-page">
    <div class="isp-page-top">
        <a href="<?php echo e(url('user/index.php')); ?>" class="isp-back" aria-label="Back to dashboard">&lsaquo;</a>
        <h1 class="isp-page-title">Kirani</h1>
    </div>

    <div class="isp-brand-icon isp-brand--kirani" aria-hidden="true">
        <img src="<?php echo e(url('assets/images/networks/kirani.png')); ?>" alt="">
    </div>

    <form id="kiraniForm" class="isp-form" novalidate>
        <?php Security::getCsrfInput(); ?>

        <div class="isp-field">
            <label for="account_number" class="isp-label">Phone Number</label>
            <input
                type="tel"
                id="account_number"
                name="account_number"
                class="isp-control"
                inputmode="numeric"
                autocomplete="tel-national"
                maxlength="11"
                placeholder="Enter Phone Number"
                required
            >
        </div>

        <div class="isp-field">
            <label for="plan_id" class="isp-label">Plan</label>
            <select id="plan_id" name="plan_id" class="isp-control" required>
                <option value="">Select Plan</option>
                <?php foreach ($plans as $plan): ?>
                    <option value="<?php echo e($plan['id']); ?>"
                        data-price="<?php echo e($plan['price']); ?>"
                        data-plan-name="<?php echo e($plan['name']); ?>"
                        data-data-amount="<?php echo e($plan['data_amount']); ?>">
                        <?php echo e($plan['name']); ?> - ₦<?php echo number_format($plan['price'], 2); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="isp-field isp-pin-field">
            <label for="transaction_pin" class="isp-label">Transaction PIN</label>
            <input
                type="password"
                id="transaction_pin"
                name="transaction_pin"
                class="isp-control"
                required
                maxlength="4"
                inputmode="numeric"
                placeholder="Enter 4-digit PIN"
                autocomplete="off"
            >
        </div>

        <button type="submit" class="isp-proceed-btn" id="submitBtn">Proceed</button>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('kiraniForm');
    const planSelect = document.getElementById('plan_id');
    const accountInput = document.getElementById('account_number');
    const submitBtn = document.getElementById('submitBtn');
    const IP = window.InternetPurchase;

    form.addEventListener('submit', async function(e) {
        e.preventDefault();

        const selectedPlan = planSelect.options[planSelect.selectedIndex];
        if (!selectedPlan || !selectedPlan.value) {
            toast.error('Please select a plan.');
            planSelect.focus();
            return;
        }

        const pin = form.querySelector('#transaction_pin');
        if (!pin || !pin.value.trim()) {
            toast.error('Please enter your transaction PIN.');
            pin?.focus();
            return;
        }

        const accountCheck = IP.validateLocalAccount(accountInput.value);
        if (!accountCheck.valid) {
            toast.error(accountCheck.message);
            accountInput.focus();
            return;
        }

        const planName = selectedPlan.dataset.planName || selectedPlan.textContent.split(' - ')[0];
        const dataAmount = selectedPlan.dataset.dataAmount || '';
        const price = parseFloat(selectedPlan.dataset.price) || 0;
        const accountNumber = accountCheck.value;

        const confirmed = await confirmModal.confirm({
            service: 'Kirani Internet',
            plan: planName + (dataAmount ? ' (' + dataAmount + ')' : ''),
            phone: accountNumber,
            amount: price,
            total: price
        });

        if (!confirmed) return;

        confirmModal.showProcessing('Processing your Kirani purchase...');
        submitBtn.disabled = true;

        const formData = new FormData(form);
        formData.set('account_number', accountNumber);

        try {
            const response = await fetch('<?php echo url("ajax/process-kirani.php"); ?>', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();

            if (data.success) {
                const sizeLabel = dataAmount || planName;
                confirmModal.showSuccess('Transaction Successful!', {
                    subtitle: 'Your Kirani bundle is on its way.',
                    bodyMessage: sizeLabel + ' (' + planName + ') has been successfully credited to '
                        + accountNumber + ' on ' + IP.formatSuccessDate() + '.'
                });
                form.reset();
            } else {
                confirmModal.showError(IP.sanitizeErrorMessage(data.message), true);
            }

            if (data.csrf_token) {
                const csrf = form.querySelector('input[name="csrf_token"]');
                if (csrf) csrf.value = data.csrf_token;
            }
        } catch (err) {
            console.error(err);
            confirmModal.showError('A network error occurred. Please check your connection and try again.', true);
        } finally {
            submitBtn.disabled = false;
        }
    });
});
</script>
