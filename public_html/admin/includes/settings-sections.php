<?php

declare(strict_types=1);

/**
 * Admin settings hub sections (menu metadata + live subtitles).
 *
 * @return list<array{key: string, href: string, label: string, subtitle: string, icon: string}>
 */
function admin_settings_sections(): array
{
    $app      = setting('app', ['name' => APP_NAME, 'maintenance_mode' => false]);
    $notice   = dashboard_notification();
    $referral = setting('referral', ['enabled' => false, 'bonus_percent' => 2]);
    $email    = setting('email', ['host' => '']);
    $api      = setting('api', ['reseller_enabled' => true, 'rate_limit' => 60]);

    $appName = (string) ($app['name'] ?? APP_NAME);
    $maint   = !empty($app['maintenance_mode']) ? 'Maintenance on' : 'Maintenance off';

    $noticeSub = $notice['enabled']
        ? ('On · ' . ($notice['subject'] !== '' ? $notice['subject'] : 'Notifications'))
        : 'Off';

    $referralSub = !empty($referral['enabled'])
        ? 'Enabled · ' . ($referral['bonus_percent'] ?? 2) . '% bonus'
        : 'Disabled';

    $emailHost = trim((string) ($email['host'] ?? ''));
    $emailSub  = $emailHost !== '' ? $emailHost : 'SMTP not configured';

    $apiSub = !empty($api['reseller_enabled'])
        ? 'Reseller API on · ' . (int) ($api['rate_limit'] ?? 60) . '/min'
        : 'Reseller API off';

    $paymentsSub  = 'No active gateway';
    $providersSub = '0 providers';
    try {
        $pdo = Database::getInstance();
        $activeGw = $pdo->query(
            "SELECT title FROM payment_gateways WHERE status = 'active' LIMIT 1"
        )->fetchColumn();
        if ($activeGw) {
            $paymentsSub = 'Active: ' . (string) $activeGw;
        }

        $totalProviders = (int) $pdo->query('SELECT COUNT(*) FROM api_providers')->fetchColumn();
        $activeProviders = (int) $pdo->query(
            "SELECT COUNT(*) FROM api_providers WHERE is_active = 1"
        )->fetchColumn();
        $providersSub = $activeProviders . ' active · ' . $totalProviders . ' total';
    } catch (Throwable) {
        // Tables may be missing on fresh installs
    }

    return [
        [
            'key'      => 'general',
            'href'     => url('admin/dashboard/settings-general.php'),
            'label'    => 'General',
            'subtitle' => $appName . ' · ' . $maint,
            'icon'     => 'general',
        ],
        [
            'key'      => 'notification',
            'href'     => url('admin/dashboard/settings-notification.php'),
            'label'    => 'Dashboard notification',
            'subtitle' => $noticeSub,
            'icon'     => 'notification',
        ],
        [
            'key'      => 'referrals',
            'href'     => url('admin/dashboard/settings-referrals.php'),
            'label'    => 'Referrals',
            'subtitle' => $referralSub,
            'icon'     => 'referrals',
        ],
        [
            'key'      => 'email',
            'href'     => url('admin/dashboard/settings-email.php'),
            'label'    => 'Email',
            'subtitle' => $emailSub,
            'icon'     => 'email',
        ],
        [
            'key'      => 'api',
            'href'     => url('admin/dashboard/settings-api.php'),
            'label'    => 'API',
            'subtitle' => $apiSub,
            'icon'     => 'api',
        ],
        [
            'key'      => 'payments',
            'href'     => url('admin/dashboard/settings-payments.php'),
            'label'    => 'Payments',
            'subtitle' => $paymentsSub,
            'icon'     => 'payments',
        ],
        [
            'key'      => 'providers',
            'href'     => url('admin/dashboard/settings-providers.php'),
            'label'    => 'Providers',
            'subtitle' => $providersSub,
            'icon'     => 'providers',
        ],
    ];
}
