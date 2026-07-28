<?php
$pageTitle = 'Pending Internet Orders';
require_once '../includes/header.php';

$admin = new Admin();
$filter = $_GET['service'] ?? '';
$allowedFilters = ['', 'alpha', 'kirani'];
if (!in_array($filter, $allowedFilters, true)) {
    $filter = '';
}

$orders = $admin->getPendingManualOrders($filter !== '' ? $filter : null);
$pendingCount = $admin->getPendingManualOrderCount();

function manual_service_label(string $type): string {
    $labels = ['alpha' => 'Alpha', 'kirani' => 'Kirani'];
    return $labels[$type] ?? ucfirst($type);
}

function build_copy_text(array $order): string {
    $meta = $order['order_meta'] ?? [];
    $lines = [
        'Service: ' . manual_service_label($order['type']),
        'Reference: ' . ($order['reference'] ?? ''),
        'Customer: ' . trim(($order['first_name'] ?? '') . ' ' . ($order['last_name'] ?? '')),
        'Phone: ' . ($order['user_phone'] ?? ''),
        'Email: ' . ($order['user_email'] ?? '—'),
        'Account: ' . ($meta['account_number'] ?? $order['recipient_phone'] ?? ''),
        'Plan: ' . ($meta['plan_name'] ?? '—'),
        'Data: ' . ($meta['data_amount'] ?? '—'),
        'Validity: ' . ($meta['validity'] ?? '—'),
        'Provider plan code: ' . ($meta['api_plan_id'] ?? '—'),
        'Amount: ₦' . number_format((float) ($order['amount'] ?? 0), 2),
        'Ordered: ' . date('Y-m-d H:i', strtotime($order['created_at'] ?? 'now')),
    ];
    return implode("\n", $lines);
}
?>

<div class="page-header">
    <h1>Pending Internet Orders</h1>
    <p>Legacy pending orders only — Smile, Alpha, and Kirani are now fulfilled automatically via API.</p>
</div>

<?php if ($pendingCount > 0): ?>
<div class="card" style="margin-bottom: 1rem; border-left: 4px solid var(--warning-color);">
    <strong><?php echo (int) $pendingCount; ?></strong> order(s) waiting for processing.
</div>
<?php endif; ?>

<div class="card" style="margin-bottom: 1.5rem;">
    <div class="filter-tabs" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
        <a href="?service=" class="btn btn-sm <?php echo $filter === '' ? 'btn-primary' : 'btn-secondary'; ?>">All</a>
        <a href="?service=alpha" class="btn btn-sm <?php echo $filter === 'alpha' ? 'btn-primary' : 'btn-secondary'; ?>">Alpha</a>
        <a href="?service=kirani" class="btn btn-sm <?php echo $filter === 'kirani' ? 'btn-primary' : 'btn-secondary'; ?>">Kirani</a>
    </div>
</div>

<?php if (empty($orders)): ?>
<div class="card text-center" style="padding: 3rem;">
    <p style="font-size: 1.1rem; color: var(--text-secondary); margin: 0;">No pending orders. You're all caught up.</p>
</div>
<?php else: ?>

<div class="manual-orders-grid">
    <?php foreach ($orders as $order):
        $meta = $order['order_meta'] ?? [];
        $copyText = build_copy_text($order);
        $serviceLabel = manual_service_label($order['type']);
    ?>
    <div class="card manual-order-card" id="order-<?php echo (int) $order['id']; ?>" data-transaction-id="<?php echo (int) $order['id']; ?>">
        <div class="manual-order-header">
            <span class="service-badge service-<?php echo e($order['type']); ?>"><?php echo e($serviceLabel); ?></span>
            <span class="status pending">Pending</span>
        </div>

        <div class="manual-order-meta">
            <p><strong>Reference:</strong> <code><?php echo e($order['reference']); ?></code></p>
            <p><strong>Customer:</strong> <?php echo e($order['first_name'] . ' ' . $order['last_name']); ?></p>
            <p><strong>User phone:</strong> <?php echo e($order['user_phone']); ?></p>
            <p><strong>Account number:</strong> <code class="highlight-account"><?php echo e($meta['account_number'] ?? $order['recipient_phone']); ?></code></p>
            <p><strong>Plan:</strong> <?php echo e($meta['plan_name'] ?? '—'); ?> (<?php echo e($meta['data_amount'] ?? ''); ?>, <?php echo e($meta['validity'] ?? ''); ?>)</p>
            <p><strong>Provider code:</strong> <code><?php echo e($meta['api_plan_id'] ?? '—'); ?></code></p>
            <p><strong>Amount:</strong> <?php echo e(format_price($order['amount'])); ?></p>
            <p><strong>Ordered:</strong> <?php echo e(date('M d, Y h:i A', strtotime($order['created_at']))); ?></p>
        </div>

        <textarea class="copy-source" id="copy-<?php echo (int) $order['id']; ?>" readonly style="position:absolute;left:-9999px;"><?php echo e($copyText); ?></textarea>

        <div class="manual-order-actions">
            <button type="button" class="btn btn-secondary btn-copy-order" data-target="copy-<?php echo (int) $order['id']; ?>">Copy details</button>
            <button type="button" class="btn btn-success btn-order-success" data-id="<?php echo (int) $order['id']; ?>">Success</button>
            <button type="button" class="btn btn-danger btn-order-failed" data-id="<?php echo (int) $order['id']; ?>">Failed (refund)</button>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php endif; ?>

<input type="hidden" id="csrf_token" value="<?php echo e(Security::generateCsrfToken()); ?>">

<style>
.manual-orders-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
    gap: 1.25rem;
}
.manual-order-card {
    padding: 1.25rem;
}
.manual-order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}
.service-badge {
    font-weight: 700;
    padding: 0.25rem 0.75rem;
    border-radius: 6px;
    font-size: 0.85rem;
    text-transform: uppercase;
}
.service-smile { background: #dbeafe; color: #1e40af; }
.service-alpha { background: #fce7f3; color: #9d174d; }
.service-kirani { background: #d1fae5; color: #065f46; }
.manual-order-meta p {
    margin: 0.35rem 0;
    font-size: 0.9rem;
}
.highlight-account {
    font-size: 1.05rem;
    font-weight: 700;
    color: var(--primary-color);
}
.manual-order-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid var(--border-color);
}
.btn-success {
    background: var(--accent-color);
    color: #fff;
    border: none;
}
.btn-success:hover { background: var(--accent-hover); }
.btn-danger {
    background: var(--danger-color);
    color: #fff;
    border: none;
}
.btn-danger:hover { background: var(--danger-hover); }
.manual-order-card.processing {
    opacity: 0.6;
    pointer-events: none;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const csrfInput = document.getElementById('csrf_token');
    const actionUrl = '<?php echo e(url('ajax/admin-manual-order-action.php')); ?>';

    document.querySelectorAll('.btn-copy-order').forEach(btn => {
        btn.addEventListener('click', function() {
            const ta = document.getElementById(this.dataset.target);
            if (!ta) return;
            ta.select();
            ta.setSelectionRange(0, 99999);
            navigator.clipboard.writeText(ta.value).then(() => {
                if (typeof toast !== 'undefined') toast.success('Copied to clipboard');
                else alert('Copied to clipboard');
            }).catch(() => {
                document.execCommand('copy');
                alert('Copied to clipboard');
            });
        });
    });

    async function processOrder(transactionId, action) {
        const card = document.getElementById('order-' + transactionId);
        const label = action === 'success' ? 'mark this order as SUCCESSFUL' : 'mark as FAILED and REFUND the customer';
        if (!confirm('Are you sure you want to ' + label + '?')) {
            return;
        }

        let adminNote = '';
        if (action === 'failed') {
            adminNote = prompt('Optional reason for failure (shown in logs):', '') || '';
        }

        if (card) card.classList.add('processing');

        const formData = new FormData();
        formData.append('action', action);
        formData.append('transaction_id', transactionId);
        formData.append('admin_note', adminNote);
        formData.append('csrf_token', csrfInput.value);

        try {
            const res = await fetch(actionUrl, { method: 'POST', body: formData });
            const data = await res.json();

            if (data.csrf_token) csrfInput.value = data.csrf_token;

            if (data.success) {
                if (typeof toast !== 'undefined') toast.success(data.message);
                if (card) {
                    card.style.transition = 'opacity 0.3s';
                    card.style.opacity = '0';
                    setTimeout(() => card.remove(), 300);
                }
                const grid = document.querySelector('.manual-orders-grid');
                if (grid && grid.children.length === 0) {
                    location.reload();
                }
            } else {
                if (card) card.classList.remove('processing');
                if (typeof toast !== 'undefined') toast.error(data.message);
                else alert(data.message);
            }
        } catch (err) {
            if (card) card.classList.remove('processing');
            alert('Network error. Please try again.');
        }
    }

    document.querySelectorAll('.btn-order-success').forEach(btn => {
        btn.addEventListener('click', () => processOrder(btn.dataset.id, 'success'));
    });

    document.querySelectorAll('.btn-order-failed').forEach(btn => {
        btn.addEventListener('click', () => processOrder(btn.dataset.id, 'failed'));
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
