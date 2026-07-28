<?php

declare(strict_types=1);

/**
 * User profile hub sections.
 *
 * @param array<string, mixed> $user
 * @return list<array{key: string, href: string, label: string, subtitle: string, icon: string}>
 */
function user_profile_sections(array $user): array
{
    $phone = trim((string) ($user['phone'] ?? ''));
    $pinSet = !empty($user['transaction_pin_set']);

    $personalSub = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
    if ($phone !== '') {
        $personalSub .= ' · ' . $phone;
    }

    if (!empty($user['has_kyc'])) {
        $identitySub = strtoupper((string) ($user['kyc_id_type'] ?? 'ID')) . ' on file';
        if (!empty($user['has_virtual_account'])) {
            $identitySub .= ' · Funding active';
        } else {
            $identitySub .= ' · Funding pending';
        }
    } else {
        $identitySub = 'Not verified · Required for wallet funding';
    }

    return [
        [
            'key'      => 'personal',
            'href'     => url('user/profile-personal.php'),
            'label'    => 'Personal information',
            'subtitle' => $personalSub !== '' ? $personalSub : 'Name and phone',
            'icon'     => 'personal',
        ],
        [
            'key'      => 'identity',
            'href'     => url('user/profile-identity.php'),
            'label'    => 'Identity verification',
            'subtitle' => $identitySub,
            'icon'     => 'identity',
        ],
        [
            'key'      => 'password',
            'href'     => url('user/profile-password.php'),
            'label'    => 'Password',
            'subtitle' => 'Change your login password',
            'icon'     => 'password',
        ],
        [
            'key'      => 'pin',
            'href'     => url('user/profile-pin.php'),
            'label'    => 'Transaction PIN',
            'subtitle' => $pinSet ? 'PIN configured' : 'Not set · Required for purchases',
            'icon'     => 'pin',
        ],
        [
            'key'      => 'account',
            'href'     => url('user/profile-account.php'),
            'label'    => 'Account',
            'subtitle' => 'ID, role, referral code, member since',
            'icon'     => 'account',
        ],
    ];
}
