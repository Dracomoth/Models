<?php
/**
 * Application Header Partial
 * 
 * Left: Sandwich toggle, application title, relevant system info.
 * Right: Logged user avatar circle (or initials) with dropdown & logout.
 */

require_once dirname(__DIR__, 2) . '/services/LayoutService.php';

// Prepare layout context if not already set
if (!isset($layoutContext)) {
    $layoutContext = LayoutService::getContext($currentUser ?? $user ?? null);
}

$user = $layoutContext['user'];
$appName = $layoutContext['appName'];
$appEnv = $layoutContext['appEnv'];
$systemVersion = $layoutContext['systemVersion'];
$isDbOnline = $layoutContext['isDbOnline'];
$initials = $layoutContext['initials'];
$avatarPath = $layoutContext['avatarPath'];
$displayName = !empty($user) ? trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) : 'User';
if ($displayName === '') {
    $displayName = $user['username'] ?? 'User';
}
?>
<header class="app-header">
    <div class="header-container">
        <!-- Header Left: Sandwich Icon, App Title, System Info -->
        <div class="header-left">
            <!-- Sandwich Icon / Sidebar Toggle -->
            <button type="button" class="sidebar-toggle-btn" id="btn-sidebar-toggle" 
                    aria-label="Toggle navigation menu" aria-controls="app-sidebar" aria-expanded="false" 
                    title="Toggle navigation sidebar">
                <span class="hamburger-bar"></span>
                <span class="hamburger-bar"></span>
                <span class="hamburger-bar"></span>
            </button>

            <!-- Application Title -->
            <a href="/" class="brand-link" title="<?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?> - Dashboard">
                <span class="brand-logo-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 3l1.9 4.7L18.6 9.6l-4.7 1.9L12 16.2l-1.9-4.7-4.7-1.9 4.7-1.9L12 3z"></path>
                        <path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9L19 15z"></path>
                        <path d="M5 17l.6 1.4L7 19l-1.4.6L5 21l-.6-1.4L3 19l1.4-.6L5 17z"></path>
                    </svg>
                </span>
                <span class="brand-name"><?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>

        <!-- Header Right: User Avatar Circle (navigates to User Information page) -->
        <div class="header-right">
            <a href="/profile" class="user-avatar-btn" id="btn-user-avatar" 
               aria-label="User Information" 
               title="<?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($user['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>) - View & Edit Profile">
                <?php if (!empty($avatarPath)): ?>
                    <img src="<?= htmlspecialchars($avatarPath, ENT_QUOTES, 'UTF-8') ?>" 
                         alt="<?= htmlspecialchars($user['username'] ?? 'User', ENT_QUOTES, 'UTF-8') ?>" 
                         class="user-avatar-img" 
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                <?php endif; ?>
                <span class="user-avatar-initials" style="<?= !empty($avatarPath) ? 'display: none;' : '' ?>">
                    <?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?>
                </span>
            </a>
        </div>
    </div>
</header>
