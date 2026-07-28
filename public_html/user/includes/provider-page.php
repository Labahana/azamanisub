<?php

declare(strict_types=1);

/** @var string $activeNav e.g. alpha, kirani, smile */
$provider = $activeNav;
$providerLabel = ucfirst($provider);

$pdo = Database::getInstance();
$networks = active_networks($pdo);

require __DIR__ . '/header.php';
?>
<div class="glass-card form-card">
    <p class="text-sm text-slate-400 mb-4">Purchase via <?= e($providerLabel) ?> provider integration.</p>
    <form data-ajax-form action="<?= url('ajax/process-provider.php') ?>" method="post" data-reload class="space-y-4"
          data-confirm-title="Confirm Purchase"
          data-confirm-message="Are you sure you want to complete this {service} purchase for {phone}?"
          data-confirm-details="service,network,phone,amount,plan_id:label">
        <?= Security::csrfField() ?>
        <input type="hidden" name="provider" value="<?= e($provider) ?>">
        <div>
            <label class="text-sm text-slate-400">Service</label>
            <select name="service" required class="input-field mt-1">
                <option value="airtime">Airtime</option>
                <option value="data">Data</option>
            </select>
        </div>
        <div>
            <label class="text-sm text-slate-400">Network</label>
            <select name="network" id="network-select" required class="input-field mt-1">
                <?php foreach ($networks as $n): ?>
                    <option value="<?= e(strtoupper($n['slug'])) ?>"><?= e(network_label($n['slug'])) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div id="airtime-fields">
            <label class="text-sm text-slate-400">Amount (₦)</label>
            <input type="number" name="amount" min="50" class="input-field mt-1">
        </div>
        <div id="data-fields" class="hidden">
            <label class="text-sm text-slate-400">Data Plan</label>
            <select name="plan_id" id="plan-select" class="input-field mt-1"></select>
        </div>
        <div>
            <label class="text-sm text-slate-400">Phone</label>
            <input name="phone" required class="input-field mt-1">
        </div>
        <div>
            <label class="text-sm text-slate-400">Transaction PIN</label>
            <input type="password" name="pin" required minlength="4" maxlength="4" class="input-field mt-1" inputmode="numeric" pattern="\d{4}">
        </div>
        <button type="submit" class="btn-primary w-full">Purchase</button>
    </form>
</div>
<script>
const serviceSel = document.querySelector('[name=service]');
const airtimeFields = document.getElementById('airtime-fields');
const dataFields = document.getElementById('data-fields');
const toggleService = () => {
  const isData = serviceSel.value === 'data';
  airtimeFields.classList.toggle('hidden', isData);
  dataFields.classList.toggle('hidden', !isData);
  if (isData) loadPlans();
};
const loadPlans = async () => {
  const network = document.getElementById('network-select').value.toLowerCase();
  const data = await VTU.request('<?= url('ajax/get-data-plans.php') ?>?network=' + encodeURIComponent(network));
  const sel = document.getElementById('plan-select');
  sel.innerHTML = '';
  (data.plans || []).forEach(p => {
    const o = document.createElement('option');
    o.value = p.id;
    o.textContent = `${p.name} — ₦${p.price}`;
    sel.appendChild(o);
  });
};
serviceSel.addEventListener('change', toggleService);
document.getElementById('network-select').addEventListener('change', () => {
  if (serviceSel.value === 'data') loadPlans();
});
toggleService();
</script>
<?php require __DIR__ . '/footer.php';
