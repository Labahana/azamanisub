/**
 * Toast Notification System
 * Beautiful popup notifications for VTU Platform
 */

class Toast {
    constructor() {
        this.container = null;
        this.init();
    }

    init() {
        // Create container if it doesn't exist
        if (!document.querySelector('.toast-container')) {
            this.container = document.createElement('div');
            this.container.className = 'toast-container';
            document.body.appendChild(this.container);
        } else {
            this.container = document.querySelector('.toast-container');
        }
    }

    /**
     * Show a toast notification
     * @param {string} type - 'success', 'error', 'warning', 'info'
     * @param {string} message - The message to display
     * @param {string} title - Optional title
     * @param {number} duration - Duration in ms (default 4000)
     */
    show(type, message, title = null, duration = 4000) {
        const icons = {
            success: '✓',
            error: '✕',
            warning: '⚠',
            info: 'ℹ'
        };

        const titles = {
            success: 'Success!',
            error: 'Error!',
            warning: 'Warning',
            info: 'Info'
        };

        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.innerHTML = `
            <div class="toast-icon">${icons[type] || icons.info}</div>
            <div class="toast-content">
                <p class="toast-title">${title || titles[type]}</p>
                <p class="toast-message">${message}</p>
            </div>
            <button class="toast-close">&times;</button>
            <div class="toast-progress"></div>
        `;

        // Add to container
        this.container.appendChild(toast);

        // Close button handler
        const closeBtn = toast.querySelector('.toast-close');
        closeBtn.addEventListener('click', () => this.hide(toast));

        // Auto hide after duration
        setTimeout(() => this.hide(toast), duration);

        return toast;
    }

    hide(toast) {
        if (!toast || toast.classList.contains('hiding')) return;

        toast.classList.add('hiding');
        setTimeout(() => {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 300);
    }

    // Shortcut methods
    success(message, title = null) {
        return this.show('success', message, title);
    }

    error(message, title = null) {
        return this.show('error', message, title);
    }

    warning(message, title = null) {
        return this.show('warning', message, title);
    }

    info(message, title = null) {
        return this.show('info', message, title);
    }
}

// Create global instance
const toast = new Toast();

// Legacy function for backward compatibility
function showToast(type, message, title = null) {
    toast.show(type, message, title);
}
