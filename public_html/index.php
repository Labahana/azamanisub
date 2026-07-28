<?php
/**
 * VTU Platform - Landing Page
 * Modern, conversion-optimized landing page
 */

// Start session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Load configuration
require_once 'config/config.php';
require_once 'config/constants.php';
require_once 'config/autoload.php';
require_once 'includes/helpers.php';

// Check if user is logged in
if (isset($_SESSION['user_id'])) {
    header('Location: user/');
    exit;
}

// Get site name from settings or use default
$siteName = defined('SITE_NAME') ? SITE_NAME : 'azamanisub';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($siteName); ?> - Instant Airtime, Data & Bill Payments</title>
    <meta name="description" content="Buy airtime, data bundles, pay bills instantly with discounts. Fast, secure, and available 24/7.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/jpeg" href="assets/images/logo.jpg">
    <style>
        :root {
            --primary: #0066CC;
            --primary-dark: #0052a3;
            --secondary: #00C851;
            --accent: #FF8800;
            --dark: #1a1a2e;
            --light: #F8F9FA;
            --gray: #6c757d;
            --white: #ffffff;
            --shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06);
            --shadow-lg: 0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            line-height: 1.6;
            color: var(--dark);
            background: var(--light);
        }

        /* Navigation */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(10px);
            z-index: 1000;
            padding: 1rem 0;
            box-shadow: var(--shadow);
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--primary);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .logo-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }

        .nav-links {
            display: flex;
            gap: 2rem;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: var(--dark);
            font-weight: 500;
            transition: color 0.3s;
        }

        .nav-links a:hover {
            color: var(--primary);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            font-size: 1rem;
        }

        .btn-primary {
            background: var(--primary);
            color: var(--white);
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-secondary {
            background: transparent;
            color: var(--primary);
            border: 2px solid var(--primary);
        }

        .btn-secondary:hover {
            background: var(--primary);
            color: var(--white);
        }

        .btn-large {
            padding: 1rem 2rem;
            font-size: 1.1rem;
        }

        /* Hero Section */
        .hero {
            padding: 8rem 2rem 4rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: var(--white);
            position: relative;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }

        .hero-container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: center;
            position: relative;
            z-index: 1;
        }

        .hero-content h1 {
            font-size: 3.5rem;
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 1rem;
        }

        .hero-content .site-name {
            color: var(--accent);
            display: block;
            font-size: 1.2rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 0.5rem;
        }

        .hero-content p {
            font-size: 1.25rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }

        .hero-buttons {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .trust-badges {
            display: flex;
            gap: 2rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }

        .trust-badge {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
        }

        .trust-badge span {
            font-size: 1.2rem;
        }

        .hero-visual {
            position: relative;
        }

        .hero-image {
            width: 100%;
            max-width: 500px;
            border-radius: 20px;
            box-shadow: var(--shadow-lg);
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
            100% { transform: translateY(0px); }
        }

        /* Services Section */
        .services {
            padding: 5rem 2rem;
            background: var(--white);
        }

        .section-header {
            text-align: center;
            max-width: 600px;
            margin: 0 auto 3rem;
        }

        .section-header h2 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--dark);
        }

        .section-header p {
            color: var(--gray);
            font-size: 1.1rem;
        }

        .services-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .service-card {
            background: var(--white);
            border: 1px solid #e9ecef;
            border-radius: 16px;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s;
            text-decoration: none;
            color: var(--dark);
        }

        .service-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary);
        }

        .service-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
        }

        .service-icon svg {
            width: 34px;
            height: 34px;
            stroke: white;
            fill: none;
        }

        .service-card h3 {
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
        }

        .service-card p {
            color: var(--gray);
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }

        .discount-badge {
            display: inline-block;
            background: var(--secondary);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        /* Features Section */
        .features {
            padding: 5rem 2rem;
            background: var(--light);
        }

        .features-grid {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .feature-item {
            text-align: center;
            padding: 2rem;
        }

        .feature-icon {
            margin-bottom: 1rem;
            display: flex;
            justify-content: center;
        }

        .feature-icon svg {
            width: 48px;
            height: 48px;
            stroke: var(--primary);
            fill: none;
        }

        .trust-badge svg {
            width: 20px;
            height: 20px;
            stroke: currentColor;
            fill: none;
            flex-shrink: 0;
        }

        .trust-badge svg.icon-star {
            fill: currentColor;
            stroke: none;
        }

        .icon-arrow svg {
            width: 20px;
            height: 20px;
            stroke: currentColor;
            fill: none;
            vertical-align: middle;
        }

        .feature-item h3 {
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
        }

        .feature-item p {
            color: var(--gray);
        }

        /* How It Works */
        .how-it-works {
            padding: 5rem 2rem;
            background: var(--white);
        }

        .steps-container {
            max-width: 1000px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            gap: 2rem;
            flex-wrap: wrap;
        }

        .step {
            flex: 1;
            min-width: 250px;
            text-align: center;
            position: relative;
        }

        .step:not(:last-child)::after {
            content: '\2192';
            position: absolute;
            right: -1.5rem;
            top: 2rem;
            font-size: 2rem;
            color: var(--primary);
        }

        .step-number {
            width: 60px;
            height: 60px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0 auto 1rem;
        }

        .step h3 {
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
        }

        .step p {
            color: var(--gray);
        }

        /* Pricing Preview */
        .pricing {
            padding: 5rem 2rem;
            background: linear-gradient(135deg, var(--dark), #2d2d44);
            color: white;
        }

        .pricing-table {
            max-width: 700px;
            margin: 0 auto;
            background: rgba(255,255,255,0.1);
            border-radius: 16px;
            overflow: hidden;
        }

        .pricing-row {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            padding: 1rem 2rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .pricing-row.header {
            background: rgba(255,255,255,0.1);
            font-weight: 600;
        }

        .pricing-row:last-child {
            border-bottom: none;
        }

        /* Live Activity */
        .live-activity {
            padding: 1.5rem;
            background: var(--secondary);
            color: white;
            text-align: center;
            font-weight: 500;
        }

        .live-indicator {
            display: inline-block;
            width: 8px;
            height: 8px;
            background: white;
            border-radius: 50%;
            margin-right: 0.5rem;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        /* CTA Section */
        .cta-section {
            padding: 5rem 2rem;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            text-align: center;
        }

        .cta-section h2 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .cta-section p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }

        /* Footer */
        .footer {
            padding: 3rem 2rem 2rem;
            background: var(--dark);
            color: white;
        }

        .footer-container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
        }

        .footer-section h4 {
            margin-bottom: 1rem;
            color: var(--accent);
        }

        .footer-section a {
            display: block;
            color: #adb5bd;
            text-decoration: none;
            margin-bottom: 0.5rem;
            transition: color 0.3s;
        }

        .footer-section a:hover {
            color: white;
        }

        .footer-bottom {
            max-width: 1200px;
            margin: 2rem auto 0;
            padding-top: 2rem;
            border-top: 1px solid #495057;
            text-align: center;
            color: #adb5bd;
        }

        /* Mobile login button - hidden on desktop */
        .mobile-login-btn {
            display: none;
        }

        /* WhatsApp Float Button */
        .whatsapp-float {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 60px;
            height: 60px;
            background: #25D366;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
            z-index: 9999;
            transition: transform 0.3s, box-shadow 0.3s;
            text-decoration: none;
        }
        .whatsapp-float:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 20px rgba(0,0,0,0.4);
        }
        .whatsapp-float svg {
            width: 32px;
            height: 32px;
            fill: white;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }

            .mobile-login-btn {
                display: inline-flex;
                padding: 0.6rem 1.2rem;
                font-size: 0.9rem;
            }

            .hero-container {
                grid-template-columns: 1fr;
                text-align: center;
            }

            .hero-content h1 {
                font-size: 2.5rem;
            }

            .hero-buttons {
                justify-content: center;
            }

            .hero-visual {
                order: 1;
            }

            .step:not(:last-child)::after {
                display: none;
            }

            .pricing-row {
                grid-template-columns: 1fr;
                text-align: center;
                gap: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="/" class="logo">
                <img src="assets/images/logo.jpg" alt="<?php echo e($siteName); ?>" style="height: 40px; margin-right: 10px;">
                <?php echo e($siteName); ?>
            </a>
            <div class="nav-links">
                <a href="#services">Services</a>
                <a href="#pricing">Pricing</a>
                <a href="<?php echo e(url('auth/login.php')); ?>" class="btn btn-secondary">Login</a>
                <a href="<?php echo e(url('auth/register.php')); ?>" class="btn btn-primary">Get Started</a>
            </div>
            <a href="<?php echo e(url('auth/login.php')); ?>" class="btn btn-primary mobile-login-btn">Login</a>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-container">
            <div class="hero-content">
                <span class="site-name"><?php echo e($siteName); ?></span>
                <h1>Instant Airtime, Data & Bill Payments</h1>
                <p>Get up to 5% discount on all purchases. Fast, secure, and available 24/7. Join thousands of Nigerians saving money on their daily subscriptions.</p>
                <div class="hero-buttons">
                    <a href="<?php echo e(url('auth/register.php')); ?>" class="btn btn-primary btn-large">
                        Get Started Free
                        <span class="icon-arrow"><svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></span>
                    </a>
                    <a href="#pricing" class="btn btn-secondary btn-large">View Prices</a>
                </div>
                <div class="trust-badges">
                    <div class="trust-badge">
                        <svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                        <span>50,000+ Happy Customers</span>
                    </div>
                    <div class="trust-badge">
                        <svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        <span>Secure Payments</span>
                    </div>
                    <div class="trust-badge">
                        <svg class="icon-star" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        <span>4.9/5 Rating</span>
                    </div>
                </div>
            </div>
            <div class="hero-visual">
                <img src="assets/images/herosection.jfif" alt="VTU Application Interface" class="hero-image">
            </div>
        </div>
    </section>

    <!-- Live Activity Ticker -->
    <div class="live-activity">
        <span class="live-indicator"></span>
        <span id="activity-text">John just bought MTN 1GB data plan for ₦280</span>
    </div>

    <!-- Services Section -->
    <section class="services" id="services">
        <div class="section-header">
            <h2>Our Services</h2>
            <p>Everything you need in one place. Fast delivery, great discounts, and excellent customer support.</p>
        </div>
        <div class="services-grid">
            <a href="<?php echo e(url('auth/register.php')); ?>" class="service-card">
                <div class="service-icon"><svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg></div>
                <h3>Airtime Top-up</h3>
                <p>Instant airtime for all networks with amazing discounts</p>
                <span class="discount-badge">3% OFF</span>
            </a>
            <a href="<?php echo e(url('auth/register.php')); ?>" class="service-card">
                <div class="service-icon"><svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg></div>
                <h3>Data Bundles</h3>
                <p>Affordable data plans for MTN, Airtel, Glo & 9mobile</p>
                <span class="discount-badge">5% OFF</span>
            </a>
            <a href="<?php echo e(url('auth/register.php')); ?>" class="service-card">
                <div class="service-icon"><svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="15" rx="2"/><polyline points="17 2 12 7 7 2"/></svg></div>
                <h3>Cable TV</h3>
                <p>Renew your DSTV, GOTV, and Startimes subscriptions</p>
                <span class="discount-badge">No Extra Fee</span>
            </a>
            <a href="<?php echo e(url('auth/register.php')); ?>" class="service-card">
                <div class="service-icon"><svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg></div>
                <h3>Electricity Bills</h3>
                <p>Pay your electricity bills instantly, no queuing</p>
                <span class="discount-badge">Fast</span>
            </a>
            <a href="<?php echo e(url('auth/register.php')); ?>" class="service-card">
                <div class="service-icon"><svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg></div>
                <h3>Exam PINs</h3>
                <p>WAEC, NECO, JAMB result checking PINs available</p>
                <span class="discount-badge">Instant</span>
            </a>
            <a href="<?php echo e(url('auth/register.php')); ?>" class="service-card">
                <div class="service-icon"><svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4h-4z"/></svg></div>
                <h3>Wallet Funding</h3>
                <p>Fund your wallet via bank transfer or card payment</p>
                <span class="discount-badge">Secure</span>
            </a>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features">
        <div class="section-header">
            <h2>Why Choose Us</h2>
            <p>We provide the best VTU services in Nigeria with unbeatable benefits</p>
        </div>
        <div class="features-grid">
            <div class="feature-item">
                <div class="feature-icon"><svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg></div>
                <h3>Instant Delivery</h3>
                <p>Your airtime and data are delivered within seconds of payment confirmation</p>
            </div>
            <div class="feature-item">
                <div class="feature-icon"><svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div>
                <h3>Best Prices</h3>
                <p>Get discounts on every purchase. Save more when you buy more</p>
            </div>
            <div class="feature-item">
                <div class="feature-icon"><svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></div>
                <h3>100% Secure</h3>
                <p>Your transactions are protected with bank-level encryption</p>
            </div>
            <div class="feature-item">
                <div class="feature-icon"><svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg></div>
                <h3>24/7 Support</h3>
                <p>Our customer service team is always ready to help you</p>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section class="how-it-works">
        <div class="section-header">
            <h2>How It Works</h2>
            <p>Get started in 3 simple steps</p>
        </div>
        <div class="steps-container">
            <div class="step">
                <div class="step-number">1</div>
                <h3>Create Account</h3>
                <p>Sign up for free in less than 30 seconds</p>
            </div>
            <div class="step">
                <div class="step-number">2</div>
                <h3>Fund Wallet</h3>
                <p>Add money via bank transfer or card payment</p>
            </div>
            <div class="step">
                <div class="step-number">3</div>
                <h3>Make Purchase</h3>
                <p>Buy airtime, data, or pay bills instantly</p>
            </div>
        </div>
    </section>

    <!-- Pricing Preview -->
    <section class="pricing" id="pricing">
        <div class="section-header">
            <h2 style="color: white;">Our Pricing</h2>
            <p style="color: rgba(255,255,255,0.8);">Transparent pricing with no hidden fees</p>
        </div>
        <div class="pricing-table">
            <div class="pricing-row header">
                <div>Service</div>
                <div>Discount</div>
                <div>You Pay</div>
            </div>
            <div class="pricing-row">
                <div>MTN Airtime</div>
                <div>3%</div>
                <div>₦97 for ₦100</div>
            </div>
            <div class="pricing-row">
                <div>Airtel Airtime</div>
                <div>3%</div>
                <div>₦97 for ₦100</div>
            </div>
            <div class="pricing-row">
                <div>MTN Data (1GB)</div>
                <div>5%</div>
                <div>₦266 instead of ₦280</div>
            </div>
            <div class="pricing-row">
                <div>DSTV/GOTV</div>
                <div>₦0</div>
                <div>Same as official price</div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <h2>Ready to Start Saving?</h2>
        <p>Join thousands of Nigerians who trust us for their daily airtime and data needs</p>
        <a href="<?php echo e(url('auth/register.php')); ?>" class="btn btn-primary btn-large" style="background: white; color: var(--primary);">
            Create Free Account
            <span class="icon-arrow"><svg viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg></span>
        </a>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-section">
                <h4><?php echo e($siteName); ?></h4>
                <p style="color: #adb5bd; margin-bottom: 1rem;">Your trusted partner for airtime, data, and bill payments in Nigeria.</p>
            </div>
            <div class="footer-section">
                <h4>Quick Links</h4>
                <a href="<?php echo e(url('auth/login.php')); ?>">Login</a>
                <a href="<?php echo e(url('auth/register.php')); ?>">Register</a>
                <a href="#services">Services</a>
                <a href="#pricing">Pricing</a>
                <a href="<?php echo e(url('privacy-policy.php')); ?>">Privacy Policy</a>
                <a href="<?php echo e(url('terms-of-service.php')); ?>">Terms of Service</a>
                <a href="<?php echo e(url('delete-account.php')); ?>">Delete Account</a>
                <a href="<?php echo e(url('support.php')); ?>">Support</a>
            </div>
            <div class="footer-section">
                <h4>Services</h4>
                <a href="<?php echo e(url('auth/register.php')); ?>">Buy Airtime</a>
                <a href="<?php echo e(url('auth/register.php')); ?>">Buy Data</a>
                <a href="<?php echo e(url('auth/register.php')); ?>">Cable TV</a>
                <a href="<?php echo e(url('auth/register.php')); ?>">Electricity</a>
            </div>
            <div class="footer-section">
                <h4>Contact</h4>
                <a href="mailto:support@azamanisub.com.ng">support@azamanisub.com.ng</a>
                <a href="tel:08012345678">08012345678</a>
                <p style="color: #adb5bd; margin-top: 1rem;">Lagos, Nigeria</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> <?php echo e($siteName); ?>. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Live Activity Ticker
        const activities = [
            "John just bought MTN 1GB data plan for ₦280",
            "Sarah renewed her DSTV subscription",
            "Michael bought Airtel airtime worth ₦500",
            "Ada purchased 9mobile 2GB data plan",
            "Chris paid his electricity bill",
            "Grace bought GLO airtime worth ₦1000",
            "David renewed his GOTV subscription"
        ];

        let currentActivity = 0;
        const activityText = document.getElementById('activity-text');

        setInterval(() => {
            currentActivity = (currentActivity + 1) % activities.length;
            activityText.style.opacity = '0';
            setTimeout(() => {
                activityText.textContent = activities[currentActivity];
                activityText.style.opacity = '1';
            }, 300);
        }, 4000);

        // Smooth scroll for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>

    <!-- WhatsApp Support Button -->
    <a href="https://wa.me/2348074084402?text=Hello%2C%20I%20need%20support%20with%20my%20account" target="_blank" class="whatsapp-float" title="Chat with us on WhatsApp">
        <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
        </svg>
    </a>
</body>
</html>
