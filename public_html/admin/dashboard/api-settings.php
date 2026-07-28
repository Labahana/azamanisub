<?php
$pageTitle = 'API Settings';
require_once '../includes/header.php';
?>

<h1>Configuration</h1>
<p>Select a service to configure its API settings.</p>

<div class="cards-container">
    <a href="airtime-api.php" class="card-link">
        <div class="card">
            <div class="card-icon">&#128241;</div>
            <h3>Airtime API</h3>
            <p>Configure provider and keys for Airtime.</p>
        </div>
    </a>

    <a href="data-api.php" class="card-link">
        <div class="card">
            <div class="card-icon">&#128246;</div>
            <h3>Data API</h3>
            <p>Configure provider and keys for Data bundles.</p>
        </div>
    </a>

    <a href="cable-api.php" class="card-link">
        <div class="card">
            <div class="card-icon">&#128250;</div>
            <h3>Cable TV API</h3>
            <p>Configure provider and keys for Cable TV.</p>
        </div>
    </a>

    <a href="electricity-api.php" class="card-link">
        <div class="card">
            <div class="card-icon">&#128161;</div>
            <h3>Electricity API</h3>
            <p>Configure provider and keys for Electricity bills.</p>
        </div>
    </a>
    <a href="exam-pins-api.php" class="card-link">
        <div class="card">
            <div class="card-icon">&#127891;</div>
            <h3>Exam Pins API</h3>
            <p>Configure provider and keys for Exam Pins.</p>
        </div>
    </a>

    <a href="smile-api.php" class="card-link">
        <div class="card">
            <div class="card-icon">&#128225;</div>
            <h3>Smile Internet API</h3>
            <p>Configure provider and keys for Smile 4G data.</p>
        </div>
    </a>

    <a href="alpha-api.php" class="card-link">
        <div class="card">
            <div class="card-icon">&#128225;</div>
            <h3>Alpha Internet API</h3>
            <p>Configure provider and keys for Alpha Internet.</p>
        </div>
    </a>

    <a href="kirani-api.php" class="card-link">
        <div class="card">
            <div class="card-icon">&#128225;</div>
            <h3>Kirani Internet API</h3>
            <p>Configure provider and keys for Kirani Internet.</p>
        </div>
    </a>
    
    <a href="add-data-plan-type.php" class="card-link">
        <div class="card">
            <div class="card-icon">&#128193;</div>
            <h3>Add Data Plan Type</h3>
            <p>Create new plan categories (e.g. SME, Corporate).</p>
        </div>
    </a>

    <!-- New Provider Shortcuts -->
    <a href="add-provider.php" class="card-link">
        <div class="card" style="border: 1px solid #007bff;">
            <div class="card-icon">&#128225;</div>
            <h3>Add API Provider</h3>
            <p>Register a new service provider.</p>
        </div>
    </a>

    <a href="manage-providers.php" class="card-link">
        <div class="card">
            <div class="card-icon">&#128451;</div>
            <h3>Manage Providers</h3>
            <p>View and edit existing providers.</p>
        </div>
    </a>

    <!-- Payment Gateway Shortcut -->
    <a href="payment-settings.php" class="card-link">
        <div class="card" style="border: 1px solid #28a745;">
            <div class="card-icon">&#128179;</div>
            <h3>Payment Gateways</h3>
            <p>Configure Monnify, Paystack, etc.</p>
        </div>
    </a>
</div>

<?php require_once '../includes/footer.php'; ?>


