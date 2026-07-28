<?php

declare(strict_types=1);

require_once __DIR__ . '/profile-sections.php';

/** @var array<string, mixed> $user */
/** @var string|null $profileActiveKey */
$profileActiveKey = $profileActiveKey ?? null;
$sections         = user_profile_sections($user);

$iconSvg = static function (string $icon): string {
    return match ($icon) {
        'personal' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
        'identity' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h4M7 12h6"/><circle cx="17" cy="12" r="2"/></svg>',
        'password' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>',
        'pin' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="7" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="17" cy="12" r="1.5"/><rect x="2" y="6" width="20" height="12" rx="2"/></svg>',
        'account' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg>',
        default => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/></svg>',
    };
};
?>
<nav class="settings-menu" aria-label="Profile sections">
    <?php foreach ($sections as $section): ?>
    <a href="<?= e($section['href']) ?>"
       class="settings-menu__item <?= $profileActiveKey === $section['key'] ? 'settings-menu__item--active' : '' ?>">
        <span class="settings-menu__icon" aria-hidden="true"><?= $iconSvg($section['icon']) ?></span>
        <span class="settings-menu__text">
            <span class="settings-menu__label"><?= e($section['label']) ?></span>
            <span class="settings-menu__subtitle"><?= e($section['subtitle']) ?></span>
        </span>
        <span class="settings-menu__chevron" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18l6-6-6-6"/></svg>
        </span>
    </a>
    <?php endforeach; ?>
</nav>
