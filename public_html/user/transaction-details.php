<?php
$pageTitle = 'Transaction Details';
require_once 'includes/header.php';

$wallet = new Wallet();
$transactionId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$transaction = $wallet->getTransactionById($transactionId, $currentUser['id']);

?>

<div class="page-header">
    <a href="transactions.php" class="back-link">&larr; Back to Transactions</a>
    <h1>Transaction Details</h1>
</div>

<div class="receipt-container" id="receipt">
    <?php if ($transaction): ?>
        <div class="receipt-header">
            <h3>Receipt</h3>
            <p><strong>Ref:</strong> <?php echo e($transaction['reference']); ?></p>
        </div>
        <div class="receipt-body">
            <div class="receipt-item">
                <span>Status:</span>
                <span class="status <?php echo e($transaction['status']); ?>"><?php echo e(ucfirst($transaction['status'])); ?></span>
            </div>
            <div class="receipt-item">
                <span>Date:</span>
                <span><?php echo e(date('M d, Y, h:i A', strtotime($transaction['created_at']))); ?></span>
            </div>
            <div class="receipt-item">
                <span>Description:</span>
                <span><?php echo e($transaction['description']); ?></span>
            </div>
            <?php if($transaction['recipient_phone']): ?>
            <div class="receipt-item">
                <span>Recipient Number:</span>
                <span><?php echo e($transaction['recipient_phone']); ?></span>
            </div>
            <?php endif; ?>
             <?php if($transaction['recipient_account']): ?>
            <div class="receipt-item">
                <span>Recipient Account:</span>
                <span><?php echo e($transaction['recipient_account']); ?></span>
            </div>
            <?php endif; ?>
            <hr>
            <div class="receipt-item">
                <span>Amount:</span>
                <span><?php echo e(format_price($transaction['amount'])); ?></span>
            </div>
            <?php if ($transaction['discount'] > 0): ?>
            <div class="receipt-item">
                <span>Discount:</span>
                <span>- <?php echo e(format_price($transaction['discount'])); ?></span>
            </div>
            <?php endif; ?>
            <div class="receipt-item total">
                <span>Amount Paid:</span>
                <span><?php echo e(format_price($transaction['amount'] - $transaction['discount'])); ?></span>
            </div>
             <hr>
            <div class="receipt-item">
                <span>Balance Before:</span>
                <span><?php echo e(format_price($transaction['balance_before'])); ?></span>
            </div>
            <div class="receipt-item">
                <span>Balance After:</span>
                <span><?php echo e(format_price($transaction['balance_after'])); ?></span>
            </div>
        </div>
        <div class="receipt-footer">
            <p>Thank you for your patronage!</p>
        </div>
    <?php else: ?>
        <div class="card text-center">
            <p>Transaction not found or you do not have permission to view it.</p>
        </div>
    <?php endif; ?>
</div>

<?php if ($transaction): ?>
<div class="action-buttons">
    <button onclick="window.print()" class="btn-submit">Print Receipt</button>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>

<style>
.back-link {
    display: inline-block;
    margin-bottom: 15px;
    text-decoration: none;
    color: var(--primary-color);
    font-weight: 600;
}
.receipt-container {
    max-width: 500px;
    margin: 0 auto;
    background: #fff;
    border: 1px solid #ccc;
    padding: 20px;
    font-family: 'Courier New', Courier, monospace;
}
.receipt-header { text-align: center; border-bottom: 2px dashed #ccc; padding-bottom: 10px; margin-bottom: 20px; }
.receipt-header h3 { margin: 0; font-size: 24px; }
.receipt-body .receipt-item { display: flex; justify-content: space-between; margin-bottom: 10px; }
.receipt-item span:first-child { color: #555; }
.receipt-item.total { font-weight: bold; font-size: 18px; border-top: 1px solid #ccc; padding-top: 10px; }
.receipt-footer { text-align: center; border-top: 2px dashed #ccc; padding-top: 10px; margin-top: 20px; }
.action-buttons { text-align: center; margin-top: 20px; }
.status { font-weight: bold; }
.status.successful { color: #28a745; }
.status.pending { color: #ffc107; }
.status.failed { color: #dc3545; }

@media print {
    body, .dashboard-container, .main-content {
        background: #fff;
        margin: 0;
        padding: 0;
    }
    .sidebar, .top-nav, .footer, .page-header, .action-buttons, .back-link {
        display: none;
    }
    .content-area {
        padding: 0;
    }
    .receipt-container {
        width: 100%;
        max-width: 100%;
        border: none;
        box-shadow: none;
        margin: 0;
    }
}
</style>
