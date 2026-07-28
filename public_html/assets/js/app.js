/**
 * VTU Platform — shared frontend utilities
 */
const VTU = {
  csrfToken: document.querySelector('meta[name="csrf-token"]')?.content || '',

  async request(url, options = {}) {
    const headers = {
      'X-Requested-With': 'XMLHttpRequest',
      'Accept': 'application/json',
      ...(options.headers || {}),
    };
    if (this.csrfToken && options.method !== 'GET') {
      headers['X-CSRF-TOKEN'] = this.csrfToken;
    }
    const res = await fetch(url, { credentials: 'same-origin', ...options, headers });
    const data = await res.json().catch(() => ({}));
    if (!res.ok && !data.message) {
      data.message = 'Request failed.';
      data.success = false;
      data.code = res.status;
    }
    return data;
  },

  toast(message, type = 'success') {
    let container = document.getElementById('toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toast-container';
      document.body.appendChild(container);
    }
    const el = document.createElement('div');
    el.className = `toast ${type}`;
    el.textContent = message;
    container.appendChild(el);
    setTimeout(() => el.remove(), 4000);
  },

  formatMoney(n) {
    return '₦' + Number(n).toLocaleString('en-NG', { minimumFractionDigits: 2 });
  },

  debounce(fn, ms = 300) {
    let t;
    return (...args) => {
      clearTimeout(t);
      t = setTimeout(() => fn(...args), ms);
    };
  },

  getFormValues(form) {
    const values = {};
    const fd = new FormData(form);
    fd.forEach((v, k) => {
      if (k === 'pin' || k === 'current_pin' || k === 'csrf_token' || k === 'current_password' || k === 'new_password' || k === 'new_password_confirm' || k === 'pin_confirm') {
        return;
      }
      values[k] = v;
    });

    form.querySelectorAll('select').forEach((sel) => {
      if (!sel.name) return;
      values[`${sel.name}:label`] = sel.selectedOptions[0]?.textContent?.trim() || '';
    });

    const activeNet = form.querySelector('.network-btn.active span:last-child');
    if (activeNet) {
      values['network:label'] = activeNet.textContent.trim();
    }

    if (values.amount) {
      values.amount = Number(values.amount).toLocaleString('en-NG');
    }

    return values;
  },

  formRequestUrl(form) {
    const action = form.getAttribute('action');
    if (action && action.trim() !== '') {
      return action;
    }
    return window.location.href;
  },

  fillTemplate(template, values) {
    return template.replace(/\{([\w]+)(?::label)?\}/g, (match, key) => {
      if (match.includes(':label')) {
        return values[`${key}:label`] || values[key] || '';
      }
      return values[key] ?? '';
    });
  },

  modal: {
    _root: null,

    ensure() {
      if (this._root) return this._root;

      const root = document.createElement('div');
      root.id = 'vtu-modal-root';
      root.className = 'vtu-modal-root hidden';
      root.innerHTML = `
        <div class="vtu-modal-backdrop" data-modal-close></div>
        <div class="vtu-modal-card" role="dialog" aria-modal="true" aria-labelledby="vtu-modal-title">
          <div class="vtu-modal-icon" id="vtu-modal-icon" aria-hidden="true"></div>
          <h3 class="vtu-modal-title" id="vtu-modal-title"></h3>
          <p class="vtu-modal-message" id="vtu-modal-message"></p>
          <div class="vtu-modal-details hidden" id="vtu-modal-details"></div>
          <div class="vtu-modal-spinner hidden" id="vtu-modal-spinner">
            <div class="vtu-modal-spinner-ring"></div>
            <p class="vtu-modal-spinner-text">Processing…</p>
          </div>
          <div class="vtu-modal-actions" id="vtu-modal-actions"></div>
        </div>
      `;
      document.body.appendChild(root);
      root.querySelector('[data-modal-close]')?.addEventListener('click', () => this.hide());
      this._root = root;
      return root;
    },

    hide() {
      if (!this._root) return;
      this._root.classList.add('hidden');
      document.body.classList.remove('vtu-modal-open');
      this._onClose?.();
      this._onClose = null;
    },

    _setIcon(type) {
      const icon = this.ensure().querySelector('#vtu-modal-icon');
      icon.className = `vtu-modal-icon vtu-modal-icon--${type}`;
      const icons = {
        confirm: '?',
        success: '✓',
        error: '✕',
        info: 'i',
        loading: '…',
      };
      icon.textContent = icons[type] || '';
      icon.classList.toggle('hidden', type === 'loading');
    },

    _renderActions(buttons) {
      const wrap = this.ensure().querySelector('#vtu-modal-actions');
      wrap.innerHTML = '';
      buttons.forEach((btn) => {
        const el = document.createElement('button');
        el.type = 'button';
        el.className = btn.primary ? 'btn-primary vtu-modal-btn' : 'btn-secondary vtu-modal-btn';
        el.textContent = btn.label;
        el.addEventListener('click', btn.onClick);
        wrap.appendChild(el);
      });
    },

    confirm({ title, message, details = [], onConfirm, onCancel }) {
      const root = this.ensure();
      root.classList.remove('hidden');
      document.body.classList.add('vtu-modal-open');

      this._setIcon('confirm');
      root.querySelector('#vtu-modal-title').textContent = title || 'Confirm';
      root.querySelector('#vtu-modal-message').textContent = message || 'Are you sure you want to proceed?';
      root.querySelector('#vtu-modal-spinner').classList.add('hidden');

      const detailsEl = root.querySelector('#vtu-modal-details');
      if (details.length) {
        detailsEl.innerHTML = details.map((d) => `<div class="vtu-modal-detail-row"><span>${d.label}</span><strong>${d.value}</strong></div>`).join('');
        detailsEl.classList.remove('hidden');
      } else {
        detailsEl.classList.add('hidden');
        detailsEl.innerHTML = '';
      }

      this._renderActions([
        {
          label: 'Cancel',
          onClick: () => {
            this.hide();
            onCancel?.();
          },
        },
        {
          label: 'Proceed',
          primary: true,
          onClick: async () => {
            this.loading('Processing your request…');
            try {
              await onConfirm?.();
            } catch {
              this.result({ success: false, message: 'Network error. Please try again.' });
            }
          },
        },
      ]);
    },

    loading(message = 'Processing…') {
      const root = this.ensure();
      root.classList.remove('hidden');
      document.body.classList.add('vtu-modal-open');

      this._setIcon('loading');
      root.querySelector('#vtu-modal-title').textContent = 'Please wait';
      root.querySelector('#vtu-modal-message').textContent = message;
      root.querySelector('#vtu-modal-details').classList.add('hidden');
      root.querySelector('#vtu-modal-spinner').classList.remove('hidden');
      root.querySelector('#vtu-modal-actions').innerHTML = '';
    },

    result({ success, title, message, extraHtml = '', onClose }) {
      const root = this.ensure();
      root.classList.remove('hidden');
      document.body.classList.add('vtu-modal-open');
      this._onClose = onClose || null;

      this._setIcon(success ? 'success' : 'error');
      root.querySelector('#vtu-modal-title').textContent = title || (success ? 'Success' : 'Failed');
      root.querySelector('#vtu-modal-message').textContent = message || (success ? 'Operation completed.' : 'Something went wrong.');
      root.querySelector('#vtu-modal-spinner').classList.add('hidden');

      const detailsEl = root.querySelector('#vtu-modal-details');
      if (extraHtml) {
        detailsEl.innerHTML = extraHtml;
        detailsEl.classList.remove('hidden');
      } else {
        detailsEl.classList.add('hidden');
        detailsEl.innerHTML = '';
      }

      this._renderActions([
        {
          label: 'Close',
          primary: true,
          onClick: () => this.hide(),
        },
      ]);
    },
  },

  buildConfirmFromForm(form) {
    const values = this.getFormValues(form);
    const title = form.dataset.confirmTitle || 'Confirm action';
    const message = form.dataset.confirmMessage
      ? this.fillTemplate(form.dataset.confirmMessage, values)
      : 'Are you sure you want to proceed?';

    const details = [];
    const detailFields = (form.dataset.confirmDetails || '').split(',').map((s) => s.trim()).filter(Boolean);
    detailFields.forEach((field) => {
      const useLabel = field.endsWith(':label');
      const key = useLabel ? field.slice(0, -6) : field;
      const label = key.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
      const value = useLabel ? (values[`${key}:label`] || values[key]) : values[field];
      if (value) details.push({ label, value });
    });

    return { title, message, details };
  },

  escapeHtml(value) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  },

  buildReceiptHtml(summary) {
    if (!Array.isArray(summary) || !summary.length) {
      return '';
    }

    return summary.map((row) => (
      `<div class="vtu-modal-detail-row">`
      + `<span>${this.escapeHtml(row.label)}</span>`
      + `<strong>${this.escapeHtml(row.value)}</strong>`
      + `</div>`
    )).join('');
  },

  purchaseSuccessTitle(message) {
    const match = String(message || '').match(/^(.+?)\s+purchase\s+(?:successful|is processing)\.?$/i);
    return match ? `${match[1].trim()} Successful` : 'Purchase Successful';
  },

  updateWalletBalance(balance) {
    if (balance == null || Number.isNaN(Number(balance))) {
      return;
    }
    const formatted = this.formatMoney(balance);
    document.querySelectorAll('[data-wallet-balance]').forEach((el) => {
      el.textContent = formatted;
    });
  },

  async submitAjaxForm(form) {
    const fd = new FormData(form);
    const data = await this.request(this.formRequestUrl(form), { method: 'POST', body: fd });

    let extraHtml = '';
    let resultTitle = data.success ? 'Done' : 'Unable to complete';
    let resultMessage = data.message || (data.success ? 'Operation completed.' : 'Request failed.');

    if (data.wallet_balance != null) {
      this.updateWalletBalance(data.wallet_balance);
    }

    if (data.success && Array.isArray(data.summary) && data.summary.length) {
      extraHtml = this.buildReceiptHtml(data.summary);
      resultTitle = data.pending ? 'Processing' : this.purchaseSuccessTitle(data.message);
      resultMessage = data.pending ? (data.message || 'Your purchase is being processed.') : 'Your purchase details:';
    } else if (data.success && data.secret_key) {
      extraHtml = `<p class="text-xs text-slate-500 mb-2">Copy your API secret now — it will not be shown again:</p>
        <code class="vtu-modal-secret">${data.secret_key}</code>`;
    }

    return new Promise((resolve) => {
      this.modal.result({
        success: !!data.success,
        title: resultTitle,
        message: resultMessage,
        extraHtml,
        onClose: () => {
          if (data.success && (data.redirect || data.checkout_url || data.authorization_url)) {
            window.location.href = data.redirect || data.checkout_url || data.authorization_url;
            return;
          }
          if (data.success && form.dataset.redirect) {
            window.location.href = form.dataset.redirect;
            return;
          }
          if (data.success && typeof form.dataset.reload !== 'undefined') {
            location.reload();
            return;
          }
          if (data.success) {
            form.reset();
          }
          resolve(data);
        },
      });
    });
  },

  bindAjaxForms() {
    document.querySelectorAll('[data-ajax-form]').forEach((form) => {
      if (form.dataset.ajaxBound) return;
      form.dataset.ajaxBound = '1';

      form.addEventListener('submit', (e) => {
        e.preventDefault();
        if (!form.reportValidity()) return;

        const btn = form.querySelector('[type="submit"]');
        const run = async () => {
          if (btn) btn.disabled = true;
          try {
            await this.submitAjaxForm(form);
          } catch {
            this.modal.result({
              success: false,
              message: 'Network error. Please check your connection and try again.',
            });
          } finally {
            if (btn) btn.disabled = false;
          }
        };

        if (form.dataset.noConfirm !== undefined) {
          this.modal.loading('Processing your request…');
          run();
          return;
        }

        const { title, message, details } = this.buildConfirmFromForm(form);
        this.modal.confirm({
          title,
          message,
          details,
          onConfirm: run,
        });
      });
    });
  },

  bindTogglePanels() {
    if (document.body.dataset.togglePanelsBound) return;
    document.body.dataset.togglePanelsBound = '1';

    document.body.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-toggle-panel]');
      if (!btn) return;

      e.preventDefault();
      const panelId = btn.dataset.togglePanel;
      const panel = document.getElementById(panelId);
      if (!panel) return;

      const willOpen = !panel.classList.contains('is-open');
      document.querySelectorAll('.admin-action-panel').forEach((p) => p.classList.remove('is-open'));
      document.querySelectorAll('[data-toggle-panel]').forEach((b) => b.classList.remove('is-active'));

      if (willOpen) {
        panel.classList.add('is-open');
        btn.classList.add('is-active');
      }
    });
  },

  bindFundingCards() {
    document.querySelectorAll('[data-funding-card]').forEach((card) => {
      const prefix = card.dataset.prefix || 'fund';

      card.querySelectorAll(`[data-funding-tab="${prefix}"]`).forEach((tab) => {
        tab.addEventListener('click', () => {
          card.querySelectorAll(`[data-funding-tab="${prefix}"]`).forEach((t) => t.classList.remove('active'));
          tab.classList.add('active');
          card.querySelectorAll(`[data-funding-panel="${prefix}"]`).forEach((p) => p.classList.add('hidden'));
          const panel = document.getElementById(`${prefix}-bank-${tab.dataset.bankIndex}`);
          if (panel) panel.classList.remove('hidden');
        });
      });

      card.querySelectorAll('.funding-copy-btn[data-copy]').forEach((btn) => {
        btn.addEventListener('click', async () => {
          try {
            await navigator.clipboard.writeText(btn.dataset.copy || '');
            VTU.toast('Account number copied.', 'success');
          } catch {
            VTU.toast('Could not copy.', 'error');
          }
        });
      });

      const idInput = card.querySelector('.kyc-id-number');
      const idLabel = card.querySelector('[data-kyc-label]');
      const idHint  = card.querySelector('[data-kyc-hint]');

      card.querySelectorAll('.kyc-type-radio').forEach((radio) => {
        radio.addEventListener('change', () => {
          const isBvn = card.querySelector('.kyc-type-radio[value="bvn"]')?.checked;
          if (idLabel) idLabel.textContent = isBvn ? 'BVN number' : 'NIN number';
          if (idHint)  idHint.textContent  = isBvn ? 'Bank Verification Number' : 'National Identification Number';
          if (idInput) {
            idInput.placeholder = isBvn ? '21234567890' : '12345678901';
            idInput.value = '';
          }
        });
      });

      idInput?.addEventListener('input', (e) => {
        e.target.value = e.target.value.replace(/\D/g, '').slice(0, 11);
      });
    });
  },

  initDashboardNotice(config) {
    if (!config?.body?.trim()) return;

    const storageKey = `vtu_dash_notice_${config.revision || 0}`;
    if (localStorage.getItem(storageKey) === '1') return;

    const dismiss = () => {
      localStorage.setItem(storageKey, '1');
      root.remove();
      document.body.classList.remove('vtu-modal-open');
    };

    const root = document.createElement('div');
    root.className = 'dash-notice-root';
    root.innerHTML = `
      <div class="dash-notice-backdrop" data-dismiss></div>
      <div class="dash-notice-card" role="dialog" aria-modal="true" aria-labelledby="dash-notice-title">
        <div class="dash-notice-header">
          <div class="dash-notice-header__title">
            <span class="dash-notice-header__icon" aria-hidden="true">🔔</span>
            <h3 id="dash-notice-title"></h3>
          </div>
          <button type="button" class="dash-notice-close" data-dismiss aria-label="Close">&times;</button>
        </div>
        <div class="dash-notice-body"></div>
        <div class="dash-notice-footer">
          <button type="button" class="btn-primary dash-notice-dismiss" data-dismiss>Dismiss</button>
        </div>
      </div>
    `;

    root.querySelector('#dash-notice-title').textContent = config.subject || 'Notifications';
    const bodyEl = root.querySelector('.dash-notice-body');
    bodyEl.textContent = config.body;
    root.querySelectorAll('[data-dismiss]').forEach((el) => el.addEventListener('click', dismiss));

    document.body.appendChild(root);
    document.body.classList.add('vtu-modal-open');
  },

  bindApiPlansCatalog() {
    document.querySelectorAll('[data-plans-search]').forEach((input) => {
      if (input.dataset.plansSearchBound) return;
      input.dataset.plansSearchBound = '1';
      const section = input.closest('[data-plans-section]');
      if (!section) return;

      const filter = () => {
        const q = (input.value || '').trim().toLowerCase();
        section.querySelectorAll('[data-plans-row]').forEach((row) => {
          const hay = row.dataset.search || '';
          row.classList.toggle('is-hidden', q !== '' && !hay.includes(q));
        });
        section.querySelectorAll('[data-plans-group]').forEach((group) => {
          const visible = group.querySelectorAll('[data-plans-row]:not(.is-hidden)').length;
          group.classList.toggle('is-hidden', visible === 0);
        });
      };

      input.addEventListener('input', VTU.debounce(filter, 150));
    });

    document.querySelectorAll('[data-plan-id-copy]').forEach((btn) => {
      if (btn.dataset.planCopyBound) return;
      btn.dataset.planCopyBound = '1';
      btn.addEventListener('click', async () => {
        const id = btn.dataset.planIdCopy || '';
        if (!id) return;
        try {
          await navigator.clipboard.writeText(id);
          btn.classList.add('is-copied');
          const prev = btn.textContent;
          btn.textContent = '✓';
          VTU.toast(`Plan ID ${id} copied`, 'success');
          setTimeout(() => {
            btn.classList.remove('is-copied');
            btn.textContent = prev;
          }, 1200);
        } catch {
          VTU.toast('Could not copy plan ID.', 'error');
        }
      });
    });
  },

  bindApiDocCopy() {
    document.querySelectorAll('[data-api-copy]').forEach((btn) => {
      if (btn.dataset.apiCopyBound) return;
      btn.dataset.apiCopyBound = '1';
      btn.addEventListener('click', async () => {
        const text = btn.closest('.api-doc-code')?.querySelector('pre code')?.textContent || '';
        if (!text) return;
        try {
          await navigator.clipboard.writeText(text);
          const prev = btn.textContent;
          btn.textContent = 'Copied!';
          setTimeout(() => { btn.textContent = prev; }, 1500);
        } catch {
          VTU.toast('Could not copy.', 'error');
        }
      });
    });
  },

  bindVerifyActions() {
    if (document.body.dataset.verifyActionsBound) return;
    document.body.dataset.verifyActionsBound = '1';

    document.querySelectorAll('[data-verify-action]').forEach((btn) => {
      btn.addEventListener('click', async () => {
        const form = btn.closest('form') || document.querySelector(btn.dataset.verifyForm);
        if (!form) return;

        const url = btn.dataset.verifyUrl;
        if (!url) return;

        const label = btn.dataset.verifyLabel || 'this item';
        const fd = new FormData(form);

        this.modal.confirm({
          title: 'Verify ' + label,
          message: `Proceed to verify ${label.toLowerCase()}?`,
          onConfirm: async () => {
            this.modal.loading('Verifying…');
            try {
              const data = await VTU.request(url, { method: 'POST', body: fd });
              VTU.modal.result({
                success: !!data.success,
                title: data.success ? 'Verified' : 'Verification failed',
                message: data.message || (data.success ? 'Verification successful.' : 'Could not verify.'),
              });
            } catch {
              VTU.modal.result({ success: false, message: 'Network error during verification.' });
            }
          },
        });
      });
    });
  },
};

const initVtuUi = () => {
  if (window.__vtuUiInit) return;
  window.__vtuUiInit = true;
  VTU.bindAjaxForms();
  VTU.bindFundingCards();
  VTU.bindTogglePanels();
  VTU.bindVerifyActions();
  VTU.bindApiDocCopy();
  VTU.bindApiPlansCatalog();
};

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initVtuUi);
} else {
  initVtuUi();
}

window.initVtuUi = initVtuUi;
