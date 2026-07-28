<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/autoload.php';

use App\PaymentGateway;

Security::initSession();
Auth::requireAdmin();

$paymentGateway = new PaymentGateway();
$gateways       = $paymentGateway->getAllGateways();

$activeNav         = 'settings';
$settingsActiveKey = 'payments';
$pageTitle         = 'Payments';

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="max-w-3xl">
    <?php require dirname(__DIR__) . '/includes/settings-back.php'; ?>

    <?php if (empty($gateways)): ?>
    <div class="glass-card p-8 text-center">
        <p class="text-4xl mb-4">💳</p>
        <h2 class="font-semibold text-lg">No Payment Gateways</h2>
        <p class="text-slate-500 text-sm mt-2">Run the payment gateway migration to seed Monnify, Payvessel, and PaymentPoint.</p>
    </div>
    <?php else: ?>

    <p class="text-sm text-slate-500 mb-4">Configure virtual account providers. Only one gateway can be active at a time.</p>

    <div class="flex flex-wrap gap-2 mb-4">
        <?php foreach ($gateways as $i => $gw): ?>
        <button type="button"
                class="gw-tab px-4 py-2 rounded-lg text-sm font-medium border transition <?= $i === 0 ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-600 border-slate-200 hover:border-indigo-300' ?>"
                data-tab="gw-<?= e($gw['name']) ?>">
            <?= e($gw['title']) ?>
            <?php if ($gw['status'] === 'active'): ?>
                <span class="inline-block w-2 h-2 rounded-full bg-emerald-400 ml-1" title="Active"></span>
            <?php endif; ?>
        </button>
        <?php endforeach; ?>
    </div>

    <?php foreach ($gateways as $i => $gw): ?>
    <div class="gw-pane glass-card p-6 <?= $i === 0 ? '' : 'hidden' ?>" id="tab-gw-<?= e($gw['name']) ?>">
        <div class="flex items-start justify-between gap-4 mb-6">
            <div>
                <h3 class="font-semibold text-lg"><?= e($gw['title']) ?></h3>
                <p class="text-sm text-slate-500">Virtual account + webhook funding</p>
            </div>
            <span class="text-xs font-semibold px-2 py-1 rounded-full <?= $gw['status'] === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                <?= e(ucfirst((string) $gw['status'])) ?>
            </span>
        </div>

        <form class="gateway-form space-y-4" data-name="<?= e($gw['name']) ?>">
            <input type="hidden" name="name" value="<?= e($gw['name']) ?>">

            <div>
                <label class="text-sm text-slate-500 font-medium">Status</label>
                <select name="status" class="input-field mt-1">
                    <option value="active" <?= $gw['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $gw['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>

            <div>
                <label class="text-sm text-slate-500 font-medium">API Key / Public Key</label>
                <input type="text" name="api_key" class="input-field mt-1" value="<?= e((string) ($gw['api_key'] ?? '')) ?>" placeholder="API or public key">
            </div>

            <div>
                <label class="text-sm text-slate-500 font-medium">Secret Key</label>
                <div class="relative mt-1">
                    <input type="password" name="secret_key" id="secret_<?= e($gw['name']) ?>" class="input-field pr-12"
                           value="<?= e((string) ($gw['secret_key'] ?? '')) ?>" placeholder="Secret key">
                    <button type="button" class="absolute right-2 top-1/2 -translate-y-1/2 text-xs text-slate-400 hover:text-slate-600"
                            onclick="toggleGwSecret('secret_<?= e($gw['name']) ?>', this)">Show</button>
                </div>
            </div>

            <?php if ($gw['name'] === 'monnify'): ?>
            <div>
                <label class="text-sm text-slate-500 font-medium">Contract Code</label>
                <input type="text" name="contract_code" class="input-field mt-1" value="<?= e((string) ($gw['contract_code'] ?? '')) ?>">
            </div>
            <div>
                <label class="text-sm text-slate-500 font-medium">Base URL</label>
                <select name="base_url" class="input-field mt-1">
                    <option value="https://sandbox.monnify.com" <?= ($gw['base_url'] ?? '') === 'https://sandbox.monnify.com' ? 'selected' : '' ?>>Sandbox (testing)</option>
                    <option value="https://api.monnify.com" <?= ($gw['base_url'] ?? '') === 'https://api.monnify.com' ? 'selected' : '' ?>>Production (live)</option>
                </select>
            </div>
            <?php elseif ($gw['name'] === 'paymentpoint'): ?>
            <div>
                <label class="text-sm text-slate-500 font-medium">Business ID</label>
                <input type="text" name="contract_code" class="input-field mt-1" value="<?= e((string) ($gw['contract_code'] ?? '')) ?>" placeholder="PaymentPoint business ID">
                <p class="text-xs text-slate-400 mt-1">Sent as <code class="text-indigo-600">businessId</code> when creating virtual accounts.</p>
            </div>
            <div>
                <label class="text-sm text-slate-500 font-medium">Base URL</label>
                <input type="url" name="base_url" class="input-field mt-1" value="<?= e((string) ($gw['base_url'] ?: 'https://api.paymentpoint.co')) ?>">
            </div>
            <div class="p-3 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-500 space-y-1">
                <p><strong class="text-slate-700">Virtual accounts:</strong> PalmPay (20946) + Opay (20897) — created automatically on registration</p>
                <p><strong class="text-slate-700">KYC:</strong> Optional. BVN or NIN can be submitted later if needed.</p>
                <p><strong class="text-slate-700">Auth:</strong> Bearer secret + <code>api-key</code> header.</p>
            </div>
            <?php else: ?>
            <div>
                <label class="text-sm text-slate-500 font-medium">Base URL</label>
                <input type="url" name="base_url" class="input-field mt-1" value="<?= e((string) ($gw['base_url'] ?? '')) ?>" placeholder="https://api.payvessel.com">
            </div>
            <?php endif; ?>

            <button type="submit" class="btn-primary gw-submit-btn">Save <?= e($gw['title']) ?> Settings</button>

            <?php if ($gw['status'] === 'active'): ?>
            <div class="mt-4 p-3 bg-slate-50 border border-slate-200 rounded-lg text-sm">
                <p class="text-slate-500 font-medium mb-1">Webhook URL</p>
                <code class="text-indigo-600 text-xs break-all"><?= e(url('webhooks/' . $gw['name'] . '.php')) ?></code>
            </div>
            <?php endif; ?>
        </form>
    </div>
    <?php endforeach; ?>

    <script>
    function toggleGwSecret(id, btn) {
      const input = document.getElementById(id);
      if (!input) return;
      const hidden = input.type === 'password';
      input.type = hidden ? 'text' : 'password';
      btn.textContent = hidden ? 'Hide' : 'Show';
    }

    document.querySelectorAll('.gw-tab').forEach((tab) => {
      tab.addEventListener('click', () => {
        document.querySelectorAll('.gw-tab').forEach((t) => {
          t.classList.remove('bg-indigo-600', 'text-white', 'border-indigo-600');
          t.classList.add('bg-white', 'text-slate-600', 'border-slate-200');
        });
        tab.classList.add('bg-indigo-600', 'text-white', 'border-indigo-600');
        tab.classList.remove('bg-white', 'text-slate-600', 'border-slate-200');
        document.querySelectorAll('.gw-pane').forEach((p) => p.classList.add('hidden'));
        const pane = document.getElementById('tab-' + tab.dataset.tab);
        if (pane) pane.classList.remove('hidden');
      });
    });

    document.querySelectorAll('.gateway-form').forEach((form) => {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = form.querySelector('.gw-submit-btn');
        const original = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Saving…';

        const fd = new FormData(form);

        try {
          const data = await VTU.request('<?= url('admin/ajax/admin-update-payment-gateway.php') ?>', {
            method: 'POST',
            body: fd,
          });
          if (data.success) {
            VTU.toast(data.message, 'success');
            setTimeout(() => location.reload(), 800);
          } else {
            VTU.toast(data.message || 'Save failed.', 'error');
          }
        } catch {
          VTU.toast('Connection error.', 'error');
        } finally {
          btn.disabled = false;
          btn.textContent = original;
        }
      });
    });
    </script>
    <?php endif; ?>
</div>
<?php require dirname(__DIR__) . '/includes/footer.php';
