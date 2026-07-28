/**
 * Nigerian phone number normalization and format validation.
 */
const PhoneUtils = (function () {
    function normalize(phone) {
        if (!phone) return null;
        let p = String(phone).replace(/[\s\-().+]/g, '');
        if (p.startsWith('234') && p.length === 13) {
            p = '0' + p.slice(3);
        } else if (/^[789]\d{9}$/.test(p)) {
            p = '0' + p;
        }
        return /^0[789]\d{9}$/.test(p) ? p : null;
    }

    function validate(phone) {
        const normalized = normalize(phone);
        if (!normalized) {
            return {
                valid: false,
                normalized: null,
                message: 'Please enter a valid 11-digit Nigerian phone number.',
            };
        }
        return { valid: true, normalized, message: '' };
    }

    function attachPhoneValidator(phoneInput) {
        const hintId = phoneInput.id + '_phone_hint';
        let hint = document.getElementById(hintId);
        if (!hint) {
            hint = document.createElement('div');
            hint.id = hintId;
            hint.className = 'phone-network-hint';
            hint.setAttribute('aria-live', 'polite');
            phoneInput.parentNode.appendChild(hint);
        }

        function updateHint() {
            const phone = phoneInput.value.trim();
            if (!phone) {
                hint.textContent = '';
                hint.className = 'phone-network-hint';
                phoneInput.classList.remove('input-invalid', 'input-valid');
                return;
            }

            const result = validate(phone);
            if (result.valid) {
                hint.textContent = 'Valid phone number ✓';
                hint.className = 'phone-network-hint hint-success';
                phoneInput.classList.add('input-valid');
                phoneInput.classList.remove('input-invalid');
            } else {
                hint.textContent = result.message;
                hint.className = 'phone-network-hint hint-error';
                phoneInput.classList.add('input-invalid');
                phoneInput.classList.remove('input-valid');
            }
        }

        phoneInput.addEventListener('input', updateHint);
        phoneInput.addEventListener('blur', updateHint);

        return { updateHint, validate };
    }

    return { normalize, validate, attachPhoneValidator };
})();
