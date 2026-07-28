<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <a href="<?php echo e(url('admin/dashboard/')); ?>" class="logo">
            <img src="<?php echo e(url('assets/images/logo.jpg')); ?>" alt="Admin" style="height: 40px; margin-right: 10px;">
            <span>Admin</span>
        </a>

    </div>
    <nav class="sidebar-nav">
        <ul>
            <li class="nav-item">
                <a href="<?php echo e(url('admin/dashboard/')); ?>">
                    <span class="nav-icon">📊</span>
                    Dashboard
                </a>
            </li>
            
            <li class="nav-heading">Management</li>
            
            <li class="nav-item">
                <a href="<?php echo e(url('admin/dashboard/users.php')); ?>">
                    <span class="nav-icon">👥</span>
                    Users
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo e(url('admin/dashboard/transactions.php')); ?>">
                    <span class="nav-icon">💸</span>
                    Transactions
                </a>
            </li>
            <?php
            $pendingManualCount = 0;
            try {
                $pendingManualCount = (new Admin())->getPendingManualOrderCount();
            } catch (Exception $e) {
                $pendingManualCount = 0;
            }
            ?>
            <li class="nav-item">
                <a href="<?php echo e(url('admin/dashboard/manual-orders.php')); ?>">
                    <span class="nav-icon">📋</span>
                    Pending Orders
                    <?php if ($pendingManualCount > 0): ?>
                        <span style="background:#f59e0b;color:#fff;font-size:11px;padding:2px 7px;border-radius:10px;margin-left:6px;"><?php echo (int) $pendingManualCount; ?></span>
                    <?php endif; ?>
                </a>
            </li>

            <li class="nav-heading">Services</li>

            <li class="nav-item">
                <a href="<?php echo e(url('admin/dashboard/networks.php')); ?>">
                    <span class="nav-icon">📡</span>
                    Networks
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo e(url('admin/dashboard/data-plans.php')); ?>">
                    <span class="nav-icon">📱</span>
                    Data Plans
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo e(url('admin/dashboard/cable-plans.php')); ?>">
                    <span class="nav-icon">📺</span>
                    Cable Plans
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo e(url('admin/dashboard/cable-providers.php')); ?>">
                    <span class="nav-icon">📡</span>
                    Cable Providers
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo e(url('admin/dashboard/cable-api.php')); ?>">
                    <span class="nav-icon">🔌</span>
                    Cable TV API
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo e(url('admin/dashboard/electricity-discos.php')); ?>">
                    <span class="nav-icon">🏭</span>
                    Electricity DISCOs
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo e(url('admin/dashboard/electricity-api.php')); ?>">
                    <span class="nav-icon">⚡</span>
                    Electricity API
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo e(url('admin/dashboard/exam-providers.php')); ?>">
                    <span class="nav-icon">📝</span>
                    Exam Providers
                </a>
            </li>

            <li class="nav-heading">System</li>
            
            <li class="nav-item">
                <a href="<?php echo e(url('admin/dashboard/referrals.php')); ?>">
                    <span class="nav-icon">🎁</span>
                    Referral System
                </a>
            </li>

            <li class="nav-item">
                <a href="<?php echo e(url('admin/dashboard/settings.php')); ?>">
                    <span class="nav-icon">⚙️</span>
                    Site Settings
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo e(url('admin/dashboard/email-settings.php')); ?>">
                    <span class="nav-icon">📧</span>
                    Email Settings
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo e(url('admin/dashboard/email-templates.php')); ?>">
                    <span class="nav-icon">📨</span>
                    Email Templates
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo e(url('admin/dashboard/api-settings.php')); ?>">
                    <span class="nav-icon">🔌</span>
                    API Configuration
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo e(url('admin/dashboard/payment-settings.php')); ?>">
                    <span class="nav-icon">💳</span>
                    Payment Settings
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo e(url('admin/dashboard/admin-credentials.php')); ?>">
                    <span class="nav-icon">🔐</span>
                    Admin Credentials
                </a>
            </li>
            
            <li class="nav-heading">Logs</li>
            
            <li class="nav-item">
                <a href="<?php echo e(url('admin/dashboard/activity-log.php')); ?>">
                    <span class="nav-icon">📜</span>
                    Activity Log
                </a>
            </li>
        </ul>
    </nav>
    <div class="sidebar-footer">
        <a href="<?php echo e(url('admin/logout.php')); ?>" class="logout-link">
            Log Out
        </a>
    </div>
</aside>
<div class="sidebar-overlay" id="sidebar-overlay"></div>
