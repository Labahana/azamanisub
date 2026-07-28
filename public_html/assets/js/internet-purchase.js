/**
 * Shared helpers for Smile / Alpha / Kirani purchase pages.
 */
(function (global) {
    'use strict';

    function normalizeLocalAccount(raw) {
        var digits = String(raw || '').replace(/\D/g, '');
        if (digits.length === 11 && digits.charAt(0) === '0') {
            return digits;
        }
        if (digits.length === 13 && digits.indexOf('234') === 0) {
            return '0' + digits.slice(3);
        }
        if (digits.length === 10) {
            return '0' + digits;
        }
        return '';
    }

    function validateLocalAccount(raw) {
        var value = normalizeLocalAccount(raw);
        if (!value || !/^0\d{10}$/.test(value)) {
            return {
                valid: false,
                message: 'Enter a valid number in 08012345678 format.'
            };
        }
        return { valid: true, value: value };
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

    function sanitizeErrorMessage(msg) {
        var errorMsg = msg || 'Transaction could not be completed.';
        if (/api|sql|fatal|exception/i.test(errorMsg)
            && !/insufficient|balance|pin|required|invalid|unavailable/i.test(errorMsg)) {
            return 'Transaction could not be completed. Please try again later.';
        }
        return errorMsg;
    }

    global.InternetPurchase = {
        normalizeLocalAccount: normalizeLocalAccount,
        validateLocalAccount: validateLocalAccount,
        formatSuccessDate: formatSuccessDate,
        sanitizeErrorMessage: sanitizeErrorMessage
    };
})(typeof window !== 'undefined' ? window : this);
