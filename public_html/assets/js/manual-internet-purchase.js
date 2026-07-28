/**
 * Shared purchase flow for Smile / Alpha / Kirani (confirm + processing modals).
 */
function initManualInternetPurchase(config) {
    const form = document.getElementById(config.formId);
    if (!form) return;

    const planSelect = document.getElementById('plan_id');
    const priceDisplay = document.getElementById('price_display');
    const planDetails = document.getElementById('plan_details');
    const submitBtn = document.getElementById('submitBtn');
    const submitLabel = config.submitLabel || 'Subscribe Now';

    const phonePrefix = NgPhonePrefix.attach({
        localInput: '#account_number_local',
        hiddenInput: '#account_number',
        relaxed: true
    });

    if (planSelect) {
        planSelect.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            if (opt && opt.dataset.price) {
                priceDisplay.textContent = '₦' + parseFloat(opt.dataset.price).toFixed(2);
                planDetails.textContent = (opt.dataset.dataAmount || '') + ' data plan';
            } else {
                priceDisplay.textContent = '₦0.00';
                planDetails.textContent = '';
            }
        });
    }

    function resetFormUi() {
        form.reset();
        if (phonePrefix) phonePrefix.sync();
        priceDisplay.textContent = '₦0.00';
        planDetails.textContent = '';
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

    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        if (!phonePrefix) {
            toast.error('Phone field failed to load. Please refresh the page.');
            return;
        }

        if (typeof confirmModal === 'undefined') {
            toast.error('Page scripts failed to load. Please refresh and try again.');
            return;
        }

        const selectedPlan = planSelect.options[planSelect.selectedIndex];
        if (!selectedPlan || !selectedPlan.value) {
            toast.error('Please select a data plan.');
            return;
        }

        const pin = form.querySelector('#transaction_pin');
        if (!pin || !pin.value.trim()) {
            toast.error('Please enter your transaction PIN.');
            pin?.focus();
            return;
        }

        const phoneCheck = phonePrefix.validate();
        if (!phoneCheck.valid) {
            toast.error(phoneCheck.message);
            document.getElementById('account_number_local')?.focus();
            return;
        }

        const planName = selectedPlan.dataset.planName || selectedPlan.textContent.split(' - ')[0];
        const dataAmount = selectedPlan.dataset.dataAmount || '';
        const price = parseFloat(selectedPlan.dataset.price) || 0;
        const accountNumber = phoneCheck.value;
        const displayPhone = accountNumber.startsWith('234') ? accountNumber : '234' + NgPhonePrefix.localPart(accountNumber);

        let confirmed = false;
        try {
            confirmed = await confirmModal.confirm({
                service: config.serviceLabel,
                plan: planName + (dataAmount ? ' (' + dataAmount + ')' : ''),
                phone: displayPhone,
                amount: price,
                total: price
            });
        } catch (modalErr) {
            console.error(modalErr);
            toast.error('Could not open confirmation dialog. Please refresh the page.');
            return;
        }

        if (!confirmed) return;

        confirmModal.showProcessing(config.processingMessage || 'Placing your order...');
        submitBtn.disabled = true;

        const formData = new FormData(form);
        formData.set('account_number', accountNumber);

        try {
            const response = await fetch(config.processUrl, { method: 'POST', body: formData });
            const text = await response.text();
            let data;
            try {
                data = JSON.parse(text);
            } catch (parseErr) {
                console.error('Invalid JSON:', text);
                confirmModal.showError('Server error. Please try again or contact support.', true);
                return;
            }

            if (data.success) {
                const sizeLabel = dataAmount || planName;
                const bodyMessage = sizeLabel + ' (' + planName + ') order for ' + displayPhone
                    + ' was placed on ' + formatSuccessDate()
                    + '. Your order is processing.';
                confirmModal.showSuccess('Order placed!', {
                    subtitle: 'Your order is processing.',
                    bodyMessage: bodyMessage
                });
                resetFormUi();
            } else {
                let errorMsg = data.message || 'Transaction could not be completed.';
                if (/api|sql|fatal|exception/i.test(errorMsg)
                    && !/insufficient|balance|pin|required|invalid/i.test(errorMsg)) {
                    errorMsg = 'Transaction could not be completed. Please try again later.';
                }
                confirmModal.showError(errorMsg, true);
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
            submitBtn.textContent = submitLabel;
        }
    });
}
