<?php

declare(strict_types=1);

$pdo = Database::getInstance();

$dataRows = $pdo->query(
    'SELECT id, name, network, size, validity, price, api_price, category
     FROM data_plans WHERE is_active = 1
     ORDER BY network ASC, category ASC, price ASC'
)->fetchAll();

$cableRows = $pdo->query(
    'SELECT id, name, provider, price, api_price, service_id
     FROM cable_plans WHERE is_active = 1
     ORDER BY provider ASC, price ASC'
)->fetchAll();

$examRows = $pdo->query(
    'SELECT id, name, exam_type, price, api_price, service_id
     FROM exam_plans WHERE is_active = 1
     ORDER BY exam_type ASC, price ASC'
)->fetchAll();

$electricityRows = $pdo->query(
    'SELECT id, name, service_id, min_amount
     FROM electricity_plans WHERE is_active = 1
     ORDER BY name ASC'
)->fetchAll();

/** @var array<string, array<string, list<array<string, mixed>>>> $dataGrouped */
$dataGrouped = [];
foreach ($dataRows as $row) {
    $net = strtolower((string) $row['network']);
    $cat = strtolower((string) ($row['category'] ?: 'direct'));
    $dataGrouped[$net][$cat][] = $row;
}

/** @var array<string, list<array<string, mixed>>> $cableGrouped */
$cableGrouped = [];
foreach ($cableRows as $row) {
    $cableGrouped[strtolower((string) $row['provider'])][] = $row;
}

/** @var array<string, list<array<string, mixed>>> $examGrouped */
$examGrouped = [];
foreach ($examRows as $row) {
    $examGrouped[strtoupper((string) $row['exam_type'])][] = $row;
}

$networkLabels = [];
foreach (active_networks($pdo) as $n) {
    $networkLabels[strtolower((string) $n['slug'])] = (string) $n['name'];
}
foreach (array_keys($dataGrouped) as $slug) {
    $networkLabels[$slug] ??= ucfirst($slug);
}

uksort($dataGrouped, static function (string $a, string $b): int {
    $order = array_flip(NETWORK_ORDER);
    return ($order[$a] ?? 99) <=> ($order[$b] ?? 99);
});
?>
<section class="api-plans-catalog glass-card p-6 mt-8" id="api-plans-catalog">
    <div class="api-plans-catalog__head">
        <h2 class="text-xl font-bold text-slate-800">Available Plans</h2>
        <p class="text-sm text-slate-500 mt-1">Click any <strong>Plan ID</strong> to copy it. Reseller price is charged on API key requests; user price is the web/app retail rate.</p>
    </div>

    <div class="api-plans-block" data-plans-section="data">
        <div class="api-plans-block__head">
            <h3 class="api-plans-block__title">Available Data Plans</h3>
            <input type="search" class="api-plans-search input-field" placeholder="Search data plans…" data-plans-search="data" aria-label="Search data plans">
        </div>
        <p class="api-plans-hint">Click on any Plan ID to copy it to your clipboard.</p>

        <?php if (!$dataGrouped): ?>
            <p class="text-sm text-slate-400">No data plans configured yet.</p>
        <?php else: ?>
            <?php foreach ($dataGrouped as $networkSlug => $categories): ?>
                <div class="api-plans-network" data-plans-group>
                    <h4 class="api-plans-network__name"><?= e($networkLabels[$networkSlug] ?? ucfirst($networkSlug)) ?></h4>
                    <?php ksort($categories); ?>
                    <?php foreach ($categories as $category => $plans): ?>
                        <div class="api-plans-category" data-plans-group>
                            <h5 class="api-plans-category__name"><?= e(plan_category_label($category)) ?></h5>
                            <div class="api-plans-table-wrap">
                                <table class="api-plans-table">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Plan Name</th>
                                            <th>Data</th>
                                            <th>Validity</th>
                                            <th>Reseller Price</th>
                                            <th>User Price</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($plans as $plan): ?>
                                            <?php
                                            $searchText = strtolower(implode(' ', [
                                                (string) $plan['id'],
                                                (string) $plan['name'],
                                                (string) $plan['size'],
                                                (string) $plan['validity'],
                                            ]));
                                            ?>
                                            <tr data-plans-row data-search="<?= e($searchText) ?>">
                                                <td>
                                                    <button type="button" class="api-plan-id" data-plan-id-copy="<?= (int) $plan['id'] ?>" title="Copy plan ID"><?= (int) $plan['id'] ?></button>
                                                </td>
                                                <td><?= e((string) $plan['name']) ?></td>
                                                <td><?= e((string) $plan['size']) ?></td>
                                                <td><?= e((string) ($plan['validity'] ?? '—')) ?></td>
                                                <td><?= e(format_money(plan_reseller_price($plan))) ?></td>
                                                <td><?= e(format_money((float) $plan['price'])) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="api-plans-block" data-plans-section="cable">
        <div class="api-plans-block__head">
            <h3 class="api-plans-block__title">Available Cable Plans</h3>
            <input type="search" class="api-plans-search input-field" placeholder="Search cable plans…" data-plans-search="cable" aria-label="Search cable plans">
        </div>
        <p class="api-plans-hint">Click on any Plan ID to copy it to your clipboard.</p>

        <?php if (!$cableGrouped): ?>
            <p class="text-sm text-slate-400">No cable plans configured yet.</p>
        <?php else: ?>
            <?php ksort($cableGrouped); ?>
            <?php foreach ($cableGrouped as $provider => $plans): ?>
                <div class="api-plans-network" data-plans-group>
                    <h4 class="api-plans-network__name"><?= e(plan_provider_label($provider)) ?></h4>
                    <div class="api-plans-table-wrap">
                        <table class="api-plans-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Plan Name</th>
                                    <th>Description</th>
                                    <th>Reseller Price</th>
                                    <th>User Price</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($plans as $plan): ?>
                                    <?php
                                    $desc = (string) ($plan['service_id'] ?? '');
                                    $searchText = strtolower(implode(' ', [
                                        (string) $plan['id'],
                                        (string) $plan['name'],
                                        $desc,
                                        $provider,
                                    ]));
                                    ?>
                                    <tr data-plans-row data-search="<?= e($searchText) ?>">
                                        <td>
                                            <button type="button" class="api-plan-id" data-plan-id-copy="<?= (int) $plan['id'] ?>" title="Copy plan ID"><?= (int) $plan['id'] ?></button>
                                        </td>
                                        <td><?= e((string) $plan['name']) ?></td>
                                        <td><?= e($desc !== '' ? $desc : '—') ?></td>
                                        <td><?= e(format_money(plan_reseller_price($plan))) ?></td>
                                        <td><?= e(format_money((float) $plan['price'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="api-plans-block" data-plans-section="exam">
        <div class="api-plans-block__head">
            <h3 class="api-plans-block__title">Available Exam PIN Plans</h3>
            <input type="search" class="api-plans-search input-field" placeholder="Search exam plans…" data-plans-search="exam" aria-label="Search exam plans">
        </div>
        <p class="api-plans-hint">Click on any Plan ID to copy it to your clipboard.</p>

        <?php if (!$examGrouped): ?>
            <p class="text-sm text-slate-400">No exam plans configured yet.</p>
        <?php else: ?>
            <?php ksort($examGrouped); ?>
            <?php foreach ($examGrouped as $examType => $plans): ?>
                <div class="api-plans-network" data-plans-group>
                    <h4 class="api-plans-network__name"><?= e($examType) ?></h4>
                    <div class="api-plans-table-wrap">
                        <table class="api-plans-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Plan Name</th>
                                    <th>Validity</th>
                                    <th>Reseller Price</th>
                                    <th>User Price</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($plans as $plan): ?>
                                    <?php
                                    $searchText = strtolower(implode(' ', [
                                        (string) $plan['id'],
                                        (string) $plan['name'],
                                        (string) $plan['exam_type'],
                                    ]));
                                    ?>
                                    <tr data-plans-row data-search="<?= e($searchText) ?>">
                                        <td>
                                            <button type="button" class="api-plan-id" data-plan-id-copy="<?= (int) $plan['id'] ?>" title="Copy plan ID"><?= (int) $plan['id'] ?></button>
                                        </td>
                                        <td><?= e((string) $plan['name']) ?></td>
                                        <td>—</td>
                                        <td><?= e(format_money(plan_reseller_price($plan))) ?></td>
                                        <td><?= e(format_money((float) $plan['price'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if ($electricityRows): ?>
    <div class="api-plans-block" data-plans-section="electricity">
        <div class="api-plans-block__head">
            <h3 class="api-plans-block__title">Available Electricity Discos</h3>
            <input type="search" class="api-plans-search input-field" placeholder="Search electricity discos…" data-plans-search="electricity" aria-label="Search electricity discos">
        </div>
        <p class="api-plans-hint">Electricity is amount-based. Use <code>service_id</code> in API requests. Click Plan ID to copy.</p>
        <div class="api-plans-table-wrap">
            <table class="api-plans-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Plan Name</th>
                        <th>Service ID</th>
                        <th>Min Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($electricityRows as $plan): ?>
                        <?php
                        $searchText = strtolower(implode(' ', [
                            (string) $plan['id'],
                            (string) $plan['name'],
                            (string) $plan['service_id'],
                        ]));
                        ?>
                        <tr data-plans-row data-search="<?= e($searchText) ?>">
                            <td>
                                <button type="button" class="api-plan-id" data-plan-id-copy="<?= (int) $plan['id'] ?>" title="Copy plan ID"><?= (int) $plan['id'] ?></button>
                            </td>
                            <td><?= e((string) $plan['name']) ?></td>
                            <td><code class="text-indigo-600 text-xs"><?= e((string) $plan['service_id']) ?></code></td>
                            <td><?= e(format_money((float) $plan['min_amount'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</section>
