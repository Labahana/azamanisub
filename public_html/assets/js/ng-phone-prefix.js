/**
 * Nigerian phone input with fixed 234 country code prefix.
 * User types only the local part (e.g. 8082806964 or 08082806964).
 */
const NgPhonePrefix = {
    COUNTRY_CODE: '234',

    stripDigits(value) {
        return String(value || '').replace(/\D/g, '');
    },

    localPart(value) {
        let digits = this.stripDigits(value);
        if (digits.startsWith(this.COUNTRY_CODE)) {
            digits = digits.slice(3);
        }
        if (digits.startsWith('0')) {
            digits = digits.slice(1);
        }
        return digits;
    },

    toInternational(value) {
        const local = this.localPart(value);
        return local ? this.COUNTRY_CODE + local : '';
    },

    isValidLocal(value, relaxed = false) {
        const local = this.localPart(value);
        if (local.length !== 10) {
            return false;
        }
        if (relaxed) {
            return /^\d{10}$/.test(local);
        }
        return /^[789]\d{9}$/.test(local);
    },

    attach(options) {
        const relaxed = options.relaxed === true;
        const localInput = typeof options.localInput === 'string'
            ? document.querySelector(options.localInput)
            : options.localInput;
        const hiddenInput = typeof options.hiddenInput === 'string'
            ? document.querySelector(options.hiddenInput)
            : options.hiddenInput;
        const group = options.group || localInput?.closest('.phone-input-group');

        if (!localInput || !hiddenInput) {
            return null;
        }

        const sync = () => {
            const local = this.localPart(localInput.value);
            localInput.value = local;
            hiddenInput.value = local ? this.COUNTRY_CODE + local : '';
            if (group) {
                group.classList.toggle('is-invalid', local.length > 0 && !this.isValidLocal(local, relaxed));
            }
        };

        localInput.addEventListener('input', () => {
            const digits = this.stripDigits(localInput.value);
            const maxLen = digits.startsWith('0') ? 11 : 10;
            localInput.value = digits.slice(0, maxLen);
            sync();
        });

        localInput.addEventListener('blur', sync);

        return {
            sync,
            getInternational() {
                sync();
                return hiddenInput.value;
            },
            validate: () => {
                sync();
                if (!NgPhonePrefix.isValidLocal(localInput.value, relaxed)) {
                    return {
                        valid: false,
                        message: relaxed
                            ? 'Enter exactly 10 digits after 234 (e.g. 8082806964).'
                            : 'Enter a valid 10-digit Nigerian mobile number after 234 (e.g. 8082806964).'
                    };
                }
                return { valid: true, value: hiddenInput.value };
            }
        };
    },

    bindForm(form, options) {
        options = { ...options, relaxed: options.relaxed === true };
        const controller = this.attach(options);
        if (!form || !controller) {
            return controller;
        }

        form.addEventListener('submit', (e) => {
            const result = controller.validate();
            if (!result.valid) {
                e.preventDefault();
                e.stopImmediatePropagation();
                const localEl = typeof options.localInput === 'string'
                    ? document.querySelector(options.localInput)
                    : options.localInput;
                if (typeof toast !== 'undefined' && toast.error) {
                    toast.error(result.message);
                } else {
                    alert(result.message);
                }
                localEl?.focus();
            }
        }, true);

        return controller;
    }
};
