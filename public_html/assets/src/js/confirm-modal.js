/**
 * Confirmation Modal System
 * Beautiful confirmation dialogs for transactions
 */

class ConfirmModal {
    constructor() {
        this.overlay = null;
        this.resolvePromise = null;
        this.init();
    }

    init() {
        // Create overlay if not exists
        if (!document.querySelector('.confirm-overlay')) {
            this.overlay = document.createElement('div');
            this.overlay.className = 'confirm-overlay';
            this.overlay.innerHTML = '<div class="confirm-modal"></div>';
            document.body.appendChild(this.overlay);

            // Close on overlay click (outside modal)
            this.overlay.addEventListener('click', (e) => {
                if (e.target === this.overlay) {
                    this.hide();
                    if (this.resolvePromise) this.resolvePromise(false);
                }
            });
        } else {
            this.overlay = document.querySelector('.confirm-overlay');
        }
    }

    /**
     * Show confirmation dialog for a purchase
     * @param {Object} details - Transaction details
     * @returns {Promise<boolean>} - True if confirmed, false if cancelled
     */
    confirm(details) {
        const modal = this.overlay.querySelector('.confirm-modal');

        modal.innerHTML = `
            <div class="confirm-header">
                <div class="confirm-icon purchase">🛒</div>
                <h3 class="confirm-title">Confirm Purchase</h3>
                <p class="confirm-subtitle">Review your transaction details</p>
            </div>
            <div class="confirm-body">
                <div class="confirm-details">
                    ${details.service ? `<div class="confirm-row"><span class="confirm-label">Service</span><span class="confirm-value">${details.service}</span></div>` : ''}
                    ${details.network ? `<div class="confirm-row"><span class="confirm-label">Network</span><span class="confirm-value">${details.network}</span></div>` : ''}
                    ${details.phone ? `<div class="confirm-row"><span class="confirm-label">Phone Number</span><span class="confirm-value">${details.phone}</span></div>` : ''}
                    ${details.plan ? `<div class="confirm-row"><span class="confirm-label">Plan</span><span class="confirm-value">${details.plan}</span></div>` : ''}
                    ${details.amount ? `<div class="confirm-row"><span class="confirm-label">Amount</span><span class="confirm-value">₦${parseFloat(details.amount).toLocaleString()}</span></div>` : ''}
                    ${details.discount ? `<div class="confirm-row"><span class="confirm-label">Discount</span><span class="confirm-value" style="color:#059669">-₦${parseFloat(details.discount).toFixed(2)}</span></div>` : ''}
                    <div class="confirm-row total">
                        <span class="confirm-label">You Pay</span>
                        <span class="confirm-value">₦${parseFloat(details.total || details.amount).toLocaleString()}</span>
                    </div>
                </div>
            </div>
            <div class="confirm-footer">
                <button class="confirm-btn confirm-btn-cancel" id="confirm-cancel">Cancel</button>
                <button class="confirm-btn confirm-btn-confirm" id="confirm-yes">Yes, Proceed</button>
            </div>
        `;

        this.show();

        return new Promise((resolve) => {
            this.resolvePromise = resolve;

            document.getElementById('confirm-cancel').onclick = () => {
                this.hide();
                resolve(false);
            };

            document.getElementById('confirm-yes').onclick = () => {
                resolve(true);
            };
        });
    }

    /**
     * Show processing state
     */
    showProcessing(message = 'Processing your transaction...') {
        const modal = this.overlay.querySelector('.confirm-modal');

        modal.innerHTML = `
            <div class="confirm-header">
                <div class="confirm-icon processing">
                    <div class="spinner"></div>
                </div>
                <h3 class="confirm-title">Please Wait</h3>
                <p class="confirm-subtitle">${message}</p>
            </div>
            <div class="confirm-body">
                <div class="confirm-result">
                    <p class="confirm-result-message">Do not close this window or refresh the page.</p>
                </div>
            </div>
        `;
    }

    /**
     * Show success result
     * @param {string} message - Short header subtitle or fallback text
     * @param {Object|null} details - Optional: bodyMessage (main paragraph), phone, amount, reference
     */
    showSuccess(message, details = null) {
        const modal = this.overlay.querySelector('.confirm-modal');

        let bodyHtml = '';
        let subtitle = message;

        if (details && details.bodyMessage) {
            subtitle = details.subtitle || 'Your purchase is complete.';
            bodyHtml = `
                <div class="confirm-result">
                    <p class="confirm-result-message">${details.bodyMessage}</p>
                </div>
            `;
        } else if (details && (details.phone || details.amount || details.reference)) {
            bodyHtml = `
                <div class="confirm-details" style="margin-top:16px">
                    ${details.phone ? `<div class="confirm-row"><span class="confirm-label">Phone</span><span class="confirm-value">${details.phone}</span></div>` : ''}
                    ${details.amount ? `<div class="confirm-row"><span class="confirm-label">Amount</span><span class="confirm-value">₦${parseFloat(details.amount).toLocaleString()}</span></div>` : ''}
                    ${details.reference ? `<div class="confirm-row"><span class="confirm-label">Reference</span><span class="confirm-value">${details.reference}</span></div>` : ''}
                </div>
            `;
        } else {
            bodyHtml = `
                <div class="confirm-result">
                    <p class="confirm-result-message">${message}</p>
                </div>
            `;
            subtitle = 'Your purchase is complete.';
        }

        modal.innerHTML = `
            <div class="confirm-header">
                <div class="confirm-icon success">✓</div>
                <h3 class="confirm-title">Transaction Successful!</h3>
                <p class="confirm-subtitle">${subtitle}</p>
            </div>
            <div class="confirm-body">
                ${bodyHtml}
            </div>
            <div class="confirm-footer">
                <button class="confirm-btn confirm-btn-ok" id="confirm-ok" style="flex:1">Done</button>
            </div>
        `;

        document.getElementById('confirm-ok').onclick = () => this.hide();
    }

    /**
     * Show error result
     */
    showError(message, canRetry = false) {
        const modal = this.overlay.querySelector('.confirm-modal');
        modal.classList.add('shake');
        setTimeout(() => modal.classList.remove('shake'), 400);

        modal.innerHTML = `
            <div class="confirm-header">
                <div class="confirm-icon error">✕</div>
                <h3 class="confirm-title">Transaction Failed</h3>
                <p class="confirm-subtitle">We couldn't complete your request</p>
            </div>
            <div class="confirm-body">
                <div class="confirm-result">
                    <p class="confirm-result-message">${message}</p>
                </div>
            </div>
            <div class="confirm-footer">
                <button class="confirm-btn confirm-btn-cancel" id="confirm-close">Close</button>
                ${canRetry ? '<button class="confirm-btn confirm-btn-confirm" id="confirm-retry">Try Again</button>' : ''}
            </div>
        `;

        document.getElementById('confirm-close').onclick = () => this.hide();
        if (canRetry) {
            document.getElementById('confirm-retry').onclick = () => {
                this.hide();
                // User can try again
            };
        }
    }

    show() {
        this.overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    hide() {
        this.overlay.classList.remove('active');
        document.body.style.overflow = '';
    }
}

// Create global instance
const confirmModal = new ConfirmModal();
