document.addEventListener('DOMContentLoaded', function () {
    const toastApi = (typeof toast !== 'undefined' ? toast : (typeof showToast === 'function' ? { show: function (type, msg) { showToast(type, msg); } } : null));

    document.querySelectorAll('[data-funding-card]').forEach(function (card) {
        const prefix = card.dataset.prefix || 'dash';

        card.querySelectorAll('[data-funding-tab="' + prefix + '"]').forEach(function (tab) {
            tab.addEventListener('click', function () {
                card.querySelectorAll('[data-funding-tab="' + prefix + '"]').forEach(function (t) {
                    t.classList.remove('active');
                });
                tab.classList.add('active');

                card.querySelectorAll('[data-funding-panel="' + prefix + '"]').forEach(function (panel) {
                    panel.classList.add('hidden');
                });

                const index = tab.dataset.bankIndex;
                const panel = document.getElementById(prefix + '-bank-' + index);
                if (panel) {
                    panel.classList.remove('hidden');
                }
            });
        });

        card.querySelectorAll('.funding-copy-btn[data-copy]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const text = btn.dataset.copy || '';
                if (!text) {
                    return;
                }

                const onCopied = function () {
                    const original = btn.textContent;
                    btn.textContent = 'Copied';
                    btn.classList.add('copied');
                    setTimeout(function () {
                        btn.textContent = original;
                        btn.classList.remove('copied');
                    }, 2000);
                };

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(onCopied).catch(function () {
                        fallbackCopy(text, onCopied);
                    });
                } else {
                    fallbackCopy(text, onCopied);
                }
            });
        });

        const idInput = card.querySelector('.kyc-id-number');
        const idLabel = card.querySelector('[data-kyc-label]');
        const idHint = card.querySelector('[data-kyc-hint]');

        card.querySelectorAll('.kyc-type-radio').forEach(function (radio) {
            radio.addEventListener('change', function () {
                const isBvn = card.querySelector('.kyc-type-radio[value="bvn"]')?.checked;
                if (idLabel) {
                    idLabel.textContent = isBvn ? 'BVN number' : 'NIN number';
                }
                if (idHint) {
                    idHint.textContent = isBvn ? 'Bank Verification Number' : 'National Identification Number';
                }
                if (idInput) {
                    idInput.placeholder = isBvn ? '21234567890' : '12345678901';
                }
            });
        });
    });

    document.querySelectorAll('[data-kyc-form]').forEach(function (form) {
        form.addEventListener('submit', async function (e) {
            e.preventDefault();

            const submitBtn = form.querySelector('[type="submit"]');
            const originalText = submitBtn ? submitBtn.textContent : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Verifying...';
            }

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                });
                const data = await response.json();

                if (data.csrf_token) {
                    const csrf = form.querySelector('input[name="csrf_token"]');
                    if (csrf) {
                        csrf.value = data.csrf_token;
                    }
                }

                if (data.success) {
                    if (toastApi) {
                        toastApi.show('success', data.message);
                    }
                    setTimeout(function () {
                        window.location.reload();
                    }, 900);
                } else if (toastApi) {
                    toastApi.show('error', data.message || 'Verification failed.');
                } else {
                    alert(data.message || 'Verification failed.');
                }
            } catch (err) {
                if (toastApi) {
                    toastApi.show('error', 'Network error. Please try again.');
                } else {
                    alert('Network error. Please try again.');
                }
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalText;
                }
            }
        });
    });
});

function fallbackCopy(text, callback) {
    const tmp = document.createElement('input');
    tmp.value = text;
    document.body.appendChild(tmp);
    tmp.select();
    document.execCommand('copy');
    document.body.removeChild(tmp);
    if (callback) {
        callback();
    }
}
