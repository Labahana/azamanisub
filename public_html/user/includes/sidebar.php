<!-- 
    The sidebar navigation for the user dashboard.
    It is initially hidden on mobile and can be toggled.
-->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <a href="<?php echo e(url('user/')); ?>" class="logo">
            <img src="<?php echo e(url('assets/images/logo.jpg')); ?>" alt="<?php echo e(SITE_NAME); ?>" style="height: 40px; margin-right: 10px;">
            <span><?php echo e(SITE_NAME); ?></span>
        </a>
        <button id="close-menu" class="close-menu-btn">&times;</button>
    </div>
    <nav class="sidebar-nav">
        <ul>
            <li class="nav-item active">
                <a href="<?php echo e(url('user/')); ?>">
                    <span class="nav-icon">&#127968;</span> <!-- Home Icon -->
                    <span class="nav-text">Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo e(url('user/wallet.php')); ?>">
                    <span class="nav-icon">&#128179;</span> <!-- Wallet Icon -->
                    <span class="nav-text">Fund Wallet</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo e(url('user/airtime.php')); ?>">
                    <span class="nav-icon">&#128241;</span> <!-- Mobile Icon -->
                    <span class="nav-text">Buy Airtime</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo e(url('user/data.php')); ?>">
                    <span class="nav-icon">&#127760;</span> <!-- Globe Icon -->
                    <span class="nav-text">Buy Data</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo e(url('user/cable.php')); ?>">
                    <span class="nav-icon">&#128250;</span> <!-- TV Icon -->
                    <span class="nav-text">Cable TV</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo e(url('user/electricity.php')); ?>">
                    <span class="nav-icon">&#128161;</span> <!-- Bulb Icon -->
                    <span class="nav-text">Electricity</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo e(url('user/exam.php')); ?>">
                    <span class="nav-icon">&#128218;</span> <!-- Book Icon -->
                    <span class="nav-text">Exam PINs</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo e(url('user/transactions.php')); ?>">
                    <span class="nav-icon">&#128178;</span> <!-- Money Bag Icon -->
                    <span class="nav-text">Transactions</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo e(url('user/referrals.php')); ?>">
                    <span class="nav-icon">&#127942;</span> <!-- Trophy Icon -->
                    <span class="nav-text">My Referrals</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo e(url('user/api-keys.php')); ?>">
                    <span class="nav-icon">&#128273;</span> <!-- Key Icon -->
                    <span class="nav-text">API Keys</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo e(url('user/profile.php')); ?>">
                    <span class="nav-icon">&#128100;</span> <!-- User Icon -->
                    <span class="nav-text">Profile</span>
                </a>
            </li>
        </ul>
    </nav>
    <div class="sidebar-footer">
        <a href="<?php echo e(url('auth/logout.php')); ?>" class="logout-link">
            <span class="nav-icon">&#128682;</span> <!-- Logout Icon -->
            <span class="nav-text">Logout</span>
        </a>
    </div>
</aside>
<div class="sidebar-overlay" id="sidebar-overlay"></div>
