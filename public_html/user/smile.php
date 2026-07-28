<?php
$pageTitle = 'Smile';
require_once 'includes/header.php';
require_once 'includes/internet-purchase-assets.php';

$smile = new Smile();
$plans = $smile->getPlans();
$minAirtime = Smile::MIN_AIRTIME;
$maxAirtime = Smile::MAX_AIRTIME;
?>

<div class="isp-page">
    <div class="isp-page-top">
        <a href="<?php echo e(url('user/index.php')); ?>" class="isp-back" aria-label="Back to dashboard">&lsaquo;</a>
        <h1 class="isp-page-title">Smile</h1>
    </div>

    <div class="isp-brand-icon isp-brand--smile" aria-hidden="true">
        <img src="<?php echo e(url('assets/images/networks/smile.jfif')); ?>" alt="">
    </div>

    <form id="smileForm" class="isp-form" novalidate>
        <?php Security::getCsrfInput(); ?>
        <input type="hidden" name="purchase_type" id="purchase_type" value="bundle">

        <div class="isp-field">
            <label for="account_type" class="isp-label">Account Type</label>
            <select id="account_type" name="account_type" class="isp-control" required>
                <option value="phone_number" selected>Phone Number</option>
                <option value="account_number">Account Number</option>
            </select>
        </div>

        <div class="isp-field">
            <label for="product_type" class="isp-label">Product Type</label>
            <select id="product_type" class="isp-control" required>
                <option value="bundle" selected>Bundle</option>
                <option value="airtime">Airtime</option>
            </select>
        </div>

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

        <div class="isp-field" id="smilePlanField">
            <label for="plan_id" class="isp-label">Plan</label>
            <select id="plan_id" name="plan_id" class="isp-control">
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

        <div class="isp-field" id="smileAirtimeField" style="display:none;">
            <label for="airtime_amount" class="isp-label">Amount (₦)</label>
            <input
                type="number"
                id="airtime_amount"
                name="airtime_amount"
                class="isp-control"
                min="<?php echo (int) $minAirtime; ?>"
                max="<?php echo (int) $maxAirtime; ?>"
                step="1"
                placeholder="Enter amount"
            >
            <p class="isp-field-note">Min ₦<?php echo number_format($minAirtime); ?>, max ₦<?php echo number_format($maxAirtime); ?></p>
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
    const form = document.getElementById('smileForm');
    const purchaseTypeInput = document.getElementById('purchase_type');
    const productTypeSelect = document.getElementById('product_type');
    const planSelect = document.getElementById('plan_id');
    const airtimeInput = document.getElementById('airtime_amount');
    const planField = document.getElementById('smilePlanField');
    const airtimeField = document.getElementById('smileAirtimeField');
    const accountTypeSelect = document.getElementById('account_type');
    const accountNumberInput = document.getElementById('account_number');
    const submitBtn = document.getElementById('submitBtn');
    const minAirtime = <?php echo (int) $minAirtime; ?>;
    const maxAirtime = <?php echo (int) $maxAirtime; ?>;
    const IP = window.InternetPurchase;

    let currentType = 'bundle';

    function syncProductTypeUi() {
        const isBundle = currentType === 'bundle';
        planField.style.display = isBundle ? '' : 'none';
        airtimeField.style.display = isBundle ? 'none' : '';
        planSelect.required = isBundle;
        airtimeInput.required = !isBundle;
    }

    function setProductType(type) {
        currentType = type;
        purchaseTypeInput.value = type;
        productTypeSelect.value = type;
        syncProductTypeUi();
    }

    productTypeSelect.addEventListener('change', function() {
        setProductType(this.value === 'airtime' ? 'airtime' : 'bundle');
    });

    accountTypeSelect.addEventListener('change', function() {
        const label = document.querySelector('label[for="account_number"]');
        if (label) {
            label.textContent = this.value === 'account_number' ? 'Account Number' : 'Phone Number';
        }
        accountNumberInput.placeholder = this.value === 'account_number'
            ? 'Enter Account Number'
            : 'Enter Phone Number';
    });

    syncProductTypeUi();

    form.addEventListener('submit', async function(e) {
        e.preventDefault();

        const pin = form.querySelector('#transaction_pin');
        if (!pin || !pin.value.trim()) {
            toast.error('Please enter your transaction PIN.');
            pin?.focus();
            return;
        }

        let planName = '';
        let dataAmount = '';
        let price = 0;

        if (currentType === 'bundle') {
            const selectedPlan = planSelect.options[planSelect.selectedIndex];
            if (!selectedPlan || !selectedPlan.value) {
                toast.error('Please select a plan.');
                planSelect.focus();
                return;
            }
            planName = selectedPlan.dataset.planName || selectedPlan.textContent.split(' - ')[0];
            dataAmount = selectedPlan.dataset.dataAmount || '';
            price = parseFloat(selectedPlan.dataset.price) || 0;
        } else {
            price = parseFloat(airtimeInput.value) || 0;
            if (price < minAirtime || price > maxAirtime) {
                toast.error('Airtime amount must be between ₦' + minAirtime.toLocaleString() + ' and ₦' + maxAirtime.toLocaleString() + '.');
                airtimeInput.focus();
                return;
            }
            planName = 'Smile Airtime';
            dataAmount = '₦' + price.toLocaleString();
        }

        const accountCheck = IP.validateLocalAccount(accountNumberInput.value);
        if (!accountCheck.valid) {
            toast.error(accountCheck.message);
            accountNumberInput.focus();
            return;
        }

        const accountNumber = accountCheck.value;
        accountNumberInput.value = accountNumber;

        const confirmPlan = currentType === 'bundle'
            ? planName + (dataAmount ? ' (' + dataAmount + ')' : '')
            : 'Airtime ₦' + price.toLocaleString();

        const confirmed = await confirmModal.confirm({
            service: currentType === 'bundle' ? 'Smile Bundle' : 'Smile Airtime',
            plan: confirmPlan,
            phone: accountNumber,
            amount: price,
            total: price
        });

        if (!confirmed) return;

        confirmModal.showProcessing(currentType === 'bundle'
            ? 'Processing your Smile bundle...'
            : 'Processing your Smile airtime...');
        submitBtn.disabled = true;

        const formData = new FormData(form);
        formData.set('purchase_type', currentType);
        formData.set('account_number', accountNumber);
        if (currentType === 'airtime') {
            formData.delete('plan_id');
            formData.set('airtime_amount', String(price));
        } else {
            formData.delete('airtime_amount');
        }

        try {
            const response = await fetch('<?php echo url("ajax/process-smile.php"); ?>', {
                method: 'POST',
                body: formData
            });
            const data = await response.json();

            if (data.success) {
                const bodyMessage = currentType === 'bundle'
                    ? (dataAmount || planName) + ' (' + planName + ') has been successfully credited to '
                        + accountNumber + ' on ' + IP.formatSuccessDate() + '.'
                    : '₦' + price.toLocaleString() + ' Smile airtime has been successfully sent to '
                        + accountNumber + ' on ' + IP.formatSuccessDate() + '.';

                confirmModal.showSuccess('Transaction Successful!', {
                    subtitle: currentType === 'bundle' ? 'Your Smile bundle is on its way.' : 'Your Smile airtime is on its way.',
                    bodyMessage: bodyMessage
                });
                form.reset();
                setProductType('bundle');
                accountTypeSelect.dispatchEvent(new Event('change'));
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
