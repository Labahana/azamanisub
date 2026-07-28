<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/autoload.php';

Security::initSession();
Auth::requireAdmin();

$pdo   = Database::getInstance();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Security::requireCsrf();

    $name     = Security::sanitizeString($_POST['name'] ?? '');
    $apiKey   = normalize_api_key(Security::sanitizeString($_POST['api_key'] ?? ''));
    $authType = strtolower(Security::sanitizeString($_POST['auth_type'] ?? 'token'));
    $selected = $_POST['services'] ?? [];
    $services = [];

    if (is_array($selected)) {
        foreach ($selected as $svc) {
            $svc = strtolower(Security::sanitizeString((string) $svc));
            if (isset(API_PROVIDER_SERVICES[$svc])) {
                $services[] = $svc;
            }
        }
    }
    $services = array_values(array_unique($services));

    $endpoints = [];
    foreach (PROVIDER_ENDPOINT_FIELDS as $key => $meta) {
        if (!in_array($meta['service'], $services, true)) {
            continue;
        }
        $url = trim(Security::sanitizeString($_POST['endpoint_' . $key] ?? ''));
        if ($url === '') {
            continue;
        }
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            $error = 'Each service URL must be a full URL (e.g. http://localhost/api/topup).';
            break;
        }
        $endpoints[$key] = $url;
    }

    if ($error === '') {
        if ($name === '' || $apiKey === '' || $services === []) {
            $error = 'Provider name, API key, and at least one service are required.';
        } elseif ($endpoints === []) {
            $error = 'Enter the full API URL for each selected service.';
        } else {
            $slug   = unique_provider_slug($pdo, $name);
            $config = [
                'driver'             => 'api',
                'api_key'            => $apiKey,
                'auth_type'          => in_array($authType, ['token', 'bearer', 'key'], true) ? $authType : 'token',
                'supported_services' => $services,
                'endpoints'          => $endpoints,
            ];

            $serviceType = count($services) === 1 ? $services[0] : 'multi';

            $stmt = $pdo->prepare(
                'INSERT INTO api_providers (name, slug, service_type, priority, is_active, config)
                 VALUES (?, ?, ?, 1, 1, ?)'
            );
            $stmt->execute([
                $name,
                $slug,
                $serviceType,
                json_encode($config, JSON_THROW_ON_ERROR),
            ]);

            foreach ($services as $svc) {
                cache_forget("provider:{$svc}");
            }

            flash('success', 'API provider registered successfully.');
            redirect(url('admin/dashboard/settings-providers.php'));
        }
    }
}

$activeNav = 'settings';
$pageTitle = 'Add API Provider';

require dirname(__DIR__) . '/includes/header.php';
?>
<div class="mb-6">
    <a href="<?= url('admin/dashboard/settings-providers.php') ?>" class="settings-back">← Providers</a>
</div>

<div class="glass-card p-5 md:p-6 max-w-2xl">
    <h2 class="font-semibold text-lg mb-1">Add New API Provider</h2>
    <p class="text-sm text-slate-500 mb-5">Enter the full API URL for each service (e.g. <code class="text-indigo-600">http://localhost/api/topup</code>).</p>

    <?php if ($error): ?><p class="text-red-600 text-sm mb-4"><?= e($error) ?></p><?php endif; ?>

    <form method="post" class="space-y-5" id="provider-form">
        <?= Security::csrfField() ?>

        <div>
            <label class="text-sm text-slate-500 font-medium">Provider Name</label>
            <input name="name" required class="input-field mt-1" placeholder="e.g. amisub"
                   value="<?= e($_POST['name'] ?? '') ?>">
        </div>

        <div>
            <label class="text-sm text-slate-500 font-medium">API Key</label>
            <input name="api_key" required class="input-field mt-1"
                   value="<?= e($_POST['api_key'] ?? '') ?>">
        </div>

        <div>
            <label class="text-sm text-slate-500 font-medium">Authentication</label>
            <select name="auth_type" class="input-field mt-1">
                <option value="token" <?= (($_POST['auth_type'] ?? 'token') === 'token') ? 'selected' : '' ?>>Authorization: Token {api_key}</option>
                <option value="bearer" <?= (($_POST['auth_type'] ?? '') === 'bearer') ? 'selected' : '' ?>>Authorization: Bearer {api_key}</option>
                <option value="key" <?= (($_POST['auth_type'] ?? '') === 'key') ? 'selected' : '' ?>>Authorization: {api_key} only (Ogdams / raw key)</option>
            </select>
        </div>

        <div>
            <label class="text-sm text-slate-500 font-medium">Supported Services</label>
            <div class="mt-2 space-y-2 rounded-lg border border-slate-200 p-4 bg-slate-50">
                <?php
                $postedServices = is_array($_POST['services'] ?? null) ? $_POST['services'] : [];
                foreach (API_PROVIDER_SERVICES as $value => $label):
                ?>
                <label class="flex items-center gap-2.5 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" name="services[]" value="<?= e($value) ?>" class="service-check rounded border-slate-300 text-indigo-600"
                           data-service="<?= e($value) ?>"
                           <?= in_array($value, $postedServices, true) ? 'checked' : '' ?>>
                    <?= e($label) ?>
                </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div id="endpoints-section" class="space-y-3">
            <p class="text-sm font-medium text-slate-700">Service API URLs</p>
            <p class="text-xs text-slate-400">Full URL for each checked service above.</p>
            <?php foreach (PROVIDER_ENDPOINT_FIELDS as $key => $meta): ?>
            <div class="endpoint-field hidden" data-endpoint-service="<?= e($meta['service']) ?>">
                <label class="text-sm text-slate-500 font-medium"><?= e($meta['label']) ?></label>
                <input name="endpoint_<?= e($key) ?>" type="url" class="input-field mt-1"
                       placeholder="<?= e($meta['placeholder']) ?>"
                       value="<?= e($_POST['endpoint_' . $key] ?? '') ?>">
            </div>
            <?php endforeach; ?>
        </div>

        <div class="pt-2">
            <button type="submit" class="btn-primary">Save Provider</button>
        </div>
    </form>
</div>
<script>
(function () {
  const checks = document.querySelectorAll('.service-check');
  const endpointFields = document.querySelectorAll('.endpoint-field');

  const refresh = () => {
    const selected = [...checks].filter(c => c.checked).map(c => c.dataset.service);
    endpointFields.forEach(el => {
      const show = selected.includes(el.dataset.endpointService);
      el.classList.toggle('hidden', !show);
      el.querySelector('input')?.toggleAttribute('required', show);
    });
  };

  checks.forEach(c => c.addEventListener('change', refresh));
  refresh();
})();
</script>
<?php require dirname(__DIR__) . '/includes/footer.php';
