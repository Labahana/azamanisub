/**
 * Admin Modal System
 * Beautiful confirmation dialogs and notifications for admin actions
 */

class AdminModal {
    constructor() {
        this.overlay = null;
        this.resolvePromise = null;
        this.init();
    }

    init() {
        if (!document.querySelector('.admin-modal-overlay')) {
            this.overlay = document.createElement('div');
            this.overlay.className = 'admin-modal-overlay';
            this.overlay.innerHTML = '<div class="admin-modal"></div>';
            document.body.appendChild(this.overlay);

            this.overlay.addEventListener('click', (e) => {
                if (e.target === this.overlay) {
                    this.hide();
                    if (this.resolvePromise) this.resolvePromise(false);
                }
            });
        } else {
            this.overlay = document.querySelector('.admin-modal-overlay');
        }
    }

    /**
     * Show confirmation dialog
     * @param {Object} options - { title, message, confirmText, cancelText, type }
     * @returns {Promise<boolean>}
     */
    confirm(options = {}) {
        const modal = this.overlay.querySelector('.admin-modal');
        const title = options.title || 'Confirm Action';
        const message = options.message || 'Are you sure you want to proceed?';
        const confirmText = options.confirmText || 'Yes, Proceed';
        const cancelText = options.cancelText || 'Cancel';
        const type = options.type || 'warning'; // warning, danger, info

        const icons = {
            warning: '⚠️',
            danger: '🗑️',
            info: 'ℹ️',
            user: '👤',
            money: '💰'
        };

        modal.innerHTML = `
            <div class="admin-modal-header">
                <div class="admin-modal-icon ${type}">${icons[type] || '❓'}</div>
                <h3 class="admin-modal-title">${title}</h3>
            </div>
            <div class="admin-modal-body">
                <p class="admin-modal-message">${message}</p>
                ${options.details ? `<div class="admin-modal-details">${options.details}</div>` : ''}
            </div>
            <div class="admin-modal-footer">
                <button class="admin-modal-btn admin-modal-btn-cancel" id="admin-modal-cancel">${cancelText}</button>
                <button class="admin-modal-btn admin-modal-btn-confirm ${type}" id="admin-modal-confirm">${confirmText}</button>
            </div>
        `;

        this.show();

        return new Promise((resolve) => {
            this.resolvePromise = resolve;

            document.getElementById('admin-modal-cancel').onclick = () => {
                this.hide();
                resolve(false);
            };

            document.getElementById('admin-modal-confirm').onclick = () => {
                resolve(true);
            };
        });
    }

    /**
     * Show processing state
     */
    showProcessing(message = 'Processing your request...') {
        const modal = this.overlay.querySelector('.admin-modal');

        modal.innerHTML = `
            <div class="admin-modal-header">
                <div class="admin-modal-icon processing">
                    <div class="admin-spinner"></div>
                </div>
                <h3 class="admin-modal-title">Please Wait</h3>
            </div>
            <div class="admin-modal-body">
                <p class="admin-modal-message">${message}</p>
            </div>
        `;

        this.show();
    }

    /**
     * Show success message
     */
    success(message, options = {}) {
        const modal = this.overlay.querySelector('.admin-modal');
        const title = options.title || 'Success!';

        modal.innerHTML = `
            <div class="admin-modal-header">
                <div class="admin-modal-icon success">✓</div>
                <h3 class="admin-modal-title">${title}</h3>
            </div>
            <div class="admin-modal-body">
                <p class="admin-modal-message">${message}</p>
            </div>
            <div class="admin-modal-footer">
                <button class="admin-modal-btn admin-modal-btn-ok" id="admin-modal-ok">OK</button>
            </div>
        `;

        this.show();

        document.getElementById('admin-modal-ok').onclick = () => {
            this.hide();
            if (options.onClose) options.onClose();
            if (options.reload) location.reload();
        };
    }

    /**
     * Show error message
     */
    error(message, options = {}) {
        const modal = this.overlay.querySelector('.admin-modal');
        const title = options.title || 'Error';
        modal.classList.add('shake');
        setTimeout(() => modal.classList.remove('shake'), 400);

        modal.innerHTML = `
            <div class="admin-modal-header">
                <div class="admin-modal-icon error">✕</div>
                <h3 class="admin-modal-title">${title}</h3>
            </div>
            <div class="admin-modal-body">
                <p class="admin-modal-message">${message}</p>
            </div>
            <div class="admin-modal-footer">
                <button class="admin-modal-btn admin-modal-btn-cancel" id="admin-modal-close">Close</button>
                ${options.retry ? '<button class="admin-modal-btn admin-modal-btn-confirm" id="admin-modal-retry">Try Again</button>' : ''}
            </div>
        `;

        this.show();

        document.getElementById('admin-modal-close').onclick = () => {
            this.hide();
            if (options.onClose) options.onClose();
        };

        if (options.retry && document.getElementById('admin-modal-retry')) {
            document.getElementById('admin-modal-retry').onclick = () => {
                this.hide();
                if (options.retry) options.retry();
            };
        }
    }

    /**
     * Show info message
     */
    info(message, options = {}) {
        const modal = this.overlay.querySelector('.admin-modal');
        const title = options.title || 'Information';

        modal.innerHTML = `
            <div class="admin-modal-header">
                <div class="admin-modal-icon info">ℹ️</div>
                <h3 class="admin-modal-title">${title}</h3>
            </div>
            <div class="admin-modal-body">
                <p class="admin-modal-message">${message}</p>
            </div>
            <div class="admin-modal-footer">
                <button class="admin-modal-btn admin-modal-btn-ok" id="admin-modal-ok">OK</button>
            </div>
        `;

        this.show();

        document.getElementById('admin-modal-ok').onclick = () => {
            this.hide();
            if (options.onClose) options.onClose();
        };
    }

    show() {
        this.overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    hide() {
        this.overlay.classList.remove('active');
        document.body.style.overflow = '';
        this.resolvePromise = null;
    }
}

// Create global instance
const adminModal = new AdminModal();
