<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/messages.php';
require_once __DIR__ . '/lang.php';

$currentLang = getLang();
if (!isset($pageTitle)) $pageTitle = 'MonoTalk';
$currentPath = $_SERVER['REQUEST_URI'] ?? '/';
$currentUrl = sanitizeRedirect($currentPath, BASE_URL . 'index.php');
$currentTheme = getTheme();
$headerUser = isLoggedIn() ? getCurrentUser() : null;

$sidebarSubscriptions = $headerUser ? getUserSubscriptionsData((int)$headerUser['id']) : [];
$sidebarUnreadMessages = $headerUser ? getUnreadMessagesCount((int)$headerUser['id']) : 0;

// Режим обслуживания: редирект для всех, кроме verified и exempt-страниц
enforceMaintenance();
?>
<!DOCTYPE html>
<html lang="<?= e($currentLang) ?>" data-theme="<?= e($currentTheme) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - MonoTalk</title>
    <link rel="icon" type="image/svg+xml" href="<?= e(BASE_URL) ?>favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>assets/style.css?v=<?= (int)@filemtime(__DIR__ . '/../assets/style.css') ?>">
</head>
<?php
$bodyClasses = [];
if (($_COOKIE['opt_compact'] ?? '0') === '1') $bodyClasses[] = 'compact-mode';
if (($_COOKIE['opt_hide_images'] ?? '0') === '1') $bodyClasses[] = 'hide-images';
?>
<body
    class="<?= e(implode(' ', $bodyClasses)) ?>"
    data-base-url="<?= e(BASE_URL) ?>"
    data-current-user-id="<?= (int)($headerUser['id'] ?? 0) ?>"
    data-csrf-token="<?= e(csrfToken()) ?>"
    data-status-online="<?= e(t('user_status_online')) ?>"
    data-status-recent="<?= e(t('user_status_recent')) ?>"
    data-status-minutes-template="<?= e(t('user_status_minutes_ago')) ?>"
    data-status-hours-template="<?= e(t('user_status_hours_ago')) ?>"
    data-status-days-template="<?= e(t('user_status_days_ago')) ?>"
    data-status-weeks-template="<?= e(t('user_status_weeks_ago')) ?>"
    data-status-months-template="<?= e(t('user_status_months_ago')) ?>"
    data-status-years-template="<?= e(t('user_status_years_ago')) ?>"
    data-achievements-toast="<?= e(t('ach_unlocked_toast')) ?>">
    <nav class="navbar">
        <div class="nav-brand">
            <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-controls="mtSidebar" aria-expanded="false" aria-label="<?= e(t('sidebar_open')) ?>" title="<?= e(t('sidebar_open')) ?>">
                <?= monoIcon('menu') ?>
            </button>
            <a href="<?= e(BASE_URL) ?>index.php" class="logo">
                <img src="<?= e(BASE_URL) ?>assets/icons/brand.svg" alt="" class="logo-mark logo-mark--light">
                <img src="<?= e(BASE_URL) ?>assets/icons/brand-white.svg" alt="" class="logo-mark logo-mark--dark">
                <span class="logo-text">
                    <span>MonoTalk</span>
                    <span class="logo-holiday"><?= e(t('logo_holiday')) ?></span>
                </span>
            </a>
        </div>
        <form class="nav-search" action="<?= e(BASE_URL) ?>search.php" method="get">
            <input type="search" name="q" placeholder="<?= e(t('nav_search_placeholder')) ?>" minlength="2" class="nav-search-input">
            <button type="submit" class="nav-search-btn" title="<?= e(t('nav_search_placeholder')) ?>" aria-label="<?= e(t('search')) ?>">
                <img src="<?= e(BASE_URL) ?>assets/icons/search.svg" alt="" class="nav-search-icon nav-search-icon--light">
                <img src="<?= e(BASE_URL) ?>assets/icons/search-white.svg" alt="" class="nav-search-icon nav-search-icon--dark">
            </button>
        </form>
        <div class="nav-links">
            <a href="<?= e(BASE_URL) ?>news.php">
                <img src="<?= e(BASE_URL) ?>assets/icons/news.svg" alt="" class="nav-icon nav-icon--light">
                <img src="<?= e(BASE_URL) ?>assets/icons/news-white.svg" alt="" class="nav-icon nav-icon--dark">
                <?= e(t('nav_news')) ?>
            </a>
            <a href="<?= e(BASE_URL) ?>settings.php">
                <img src="<?= e(BASE_URL) ?>assets/icons/settings.svg" alt="" class="nav-icon nav-icon--light">
                <img src="<?= e(BASE_URL) ?>assets/icons/settings-white.svg" alt="" class="nav-icon nav-icon--dark">
                <?= e(t('nav_settings')) ?>
            </a>
            <?php if ($headerUser && !empty($headerUser['verified'])): ?>
                <a href="<?= e(BASE_URL) ?>admin.php"><?= e(t('nav_admin')) ?></a>
            <?php endif; ?>
            <?php if ($headerUser): ?>
                <?php $unreadNotifs = getUnreadNotificationsCount((int)$headerUser['id']); ?>
                <div class="lang-switcher notif-switcher">
                    <button class="lang-btn notif-toggle" type="button" data-notifications-toggle aria-haspopup="true" title="<?= e(t('notif_title')) ?>">🔔<?php if ($unreadNotifs > 0): ?><span class="notif-badge"><?= $unreadNotifs ?></span><?php endif; ?></button>
                    <div class="lang-dropdown notif-dropdown">
                        <?php $notifs = array_slice(array_reverse(getUserNotifications((int)$headerUser['id'])), 0, 10); ?>
                        <?php if (empty($notifs)): ?>
                            <span class="notif-empty"><?= e(t('notif_empty')) ?></span>
                        <?php else: ?>
                            <?php foreach ($notifs as $n): ?>
                                <?php
                                $notifLink = trim((string)($n['link'] ?? ''));
                                $notifHref = $notifLink !== '' ? BASE_URL . ltrim($notifLink, '/') : '#';
                                ?>
                                <a href="<?= e($notifHref) ?>" class="<?= empty($n['read']) ? 'notif-unread' : '' ?>"><?= e($n['text']) ?></a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            <div class="lang-switcher">
                <button class="lang-btn" type="button" aria-haspopup="true" aria-expanded="false" title="<?= e(t('lang_switch_title')) ?>"><span class="lang-flag" aria-hidden="true"><?php if ($currentLang === 'en'): ?>&#x1F1EC;&#x1F1E7;<?php elseif ($currentLang === 'ro'): ?>&#x1F1F7;&#x1F1F4;<?php else: ?>&#x1F1F7;&#x1F1FA;<?php endif; ?></span><?= e(strtoupper($currentLang)) ?></button>
                <div class="lang-dropdown">
                    <a href="<?= e(BASE_URL) ?>api/set_language.php?lang=ru&amp;redirect=<?= e(urlencode($currentUrl)) ?>"><span class="lang-flag" aria-hidden="true">&#x1F1F7;&#x1F1FA;</span><?= e(t('lang_ru')) ?></a>
                    <a href="<?= e(BASE_URL) ?>api/set_language.php?lang=en&amp;redirect=<?= e(urlencode($currentUrl)) ?>"><span class="lang-flag" aria-hidden="true">&#x1F1EC;&#x1F1E7;</span><?= e(t('lang_en')) ?></a>
                    <a href="<?= e(BASE_URL) ?>api/set_language.php?lang=ro&amp;redirect=<?= e(urlencode($currentUrl)) ?>"><span class="lang-flag" aria-hidden="true">&#x1F1F7;&#x1F1F4;</span><?= e(t('lang_ro')) ?></a>
                </div>
            </div>
            <?php if ($headerUser): ?>
                <a href="<?= e(BASE_URL) ?>create.php" class="nav-create" title="<?= e(t('nav_create')) ?>">
                    <img src="<?= e(BASE_URL) ?>assets/icons/plus-circle.svg" alt="" class="nav-icon nav-icon--light nav-create-icon">
                    <img src="<?= e(BASE_URL) ?>assets/icons/plus-circle-white.svg" alt="" class="nav-icon nav-icon--dark nav-create-icon">
                    <span class="nav-create-tip"><?= e(t('nav_create')) ?></span>
                </a>
                <div class="dropdown">
                    <button class="dropdown-btn" aria-haspopup="true" aria-expanded="false">
                        <?php if (!empty($headerUser['avatar'])): ?>
                            <img src="<?= e(strpos($headerUser['avatar'], 'http') === 0 ? $headerUser['avatar'] : BASE_URL . $headerUser['avatar']) ?>" alt="" class="nav-avatar">
                        <?php else: ?>
                            <span class="nav-avatar-placeholder"><?= e(mb_substr($headerUser['username'], 0, 1)) ?></span>
                        <?php endif; ?>
                        <span class="dropdown-arrow">▼</span>
                    </button>
                    <div class="dropdown-menu">
                        <a href="<?= e(BASE_URL) ?>profile.php"><?= e(t('nav_profile')) ?></a>
                        <a href="<?= e(BASE_URL) ?>messages.php"><?= e(t('sidebar_messages')) ?></a>
                        <a href="<?= e(BASE_URL) ?>portal.php"><?= e(t('portal_title')) ?></a>
                        <a href="<?= e(BASE_URL) ?>api/logout.php"><?= e(t('nav_logout')) ?></a>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= e(BASE_URL) ?>login.php"><?= e(t('nav_login')) ?></a>
                <a href="<?= e(BASE_URL) ?>register.php" class="btn-primary"><?= e(t('nav_register')) ?></a>
            <?php endif; ?>
        </div>
    </nav>

    <div class="mt-sidebar-backdrop" id="mtSidebarBackdrop" hidden></div>
    <aside class="mt-sidebar" id="mtSidebar" aria-hidden="true" aria-label="<?= e(t('sidebar_nav')) ?>">
        <div class="mt-sidebar-top">
            <a href="<?= e(BASE_URL) ?>index.php" class="mt-sidebar-brand">
                <img src="<?= e(BASE_URL) ?>assets/icons/brand.svg" alt="" class="logo-mark logo-mark--light">
                <img src="<?= e(BASE_URL) ?>assets/icons/brand-white.svg" alt="" class="logo-mark logo-mark--dark">
                <span>MonoTalk</span>
            </a>
            <button type="button" class="mt-sidebar-close" id="sidebarClose" aria-label="<?= e(t('sidebar_close')) ?>" title="<?= e(t('sidebar_close')) ?>">
                <?= monoIcon('close') ?>
            </button>
        </div>

        <div class="mt-sidebar-scroll">
            <nav class="mt-sidebar-nav" aria-label="<?= e(t('sidebar_nav')) ?>">
                <a class="mt-sidebar-link" href="<?= e(BASE_URL) ?>index.php">
                    <?= monoIcon('home') ?>
                    <span><?= e(t('sidebar_home')) ?></span>
                </a>
                <a class="mt-sidebar-link" href="<?= e(BASE_URL) ?>rules.php">
                    <?= monoIcon('book') ?>
                    <span><?= e(t('sidebar_rules')) ?></span>
                </a>

                <div class="mt-sidebar-group">
                    <button type="button" class="mt-sidebar-link mt-sidebar-collapse-toggle" id="sidebarSubredditsToggle" aria-expanded="false" aria-controls="sidebarSubredditsPanel">
                        <?= monoIcon('menu') ?>
                        <span><?= e(t('sidebar_categories')) ?></span>
                        <span class="mt-sidebar-chevron"><?= monoIcon('chevron') ?></span>
                    </button>
                    <div class="mt-sidebar-collapse" id="sidebarSubredditsPanel">
                        <div class="mt-sidebar-collapse-inner">
                            <div class="mt-sidebar-subs">
                                <?php if (!$headerUser): ?>
                                    <p class="mt-sidebar-empty"><?= e(t('sidebar_login_prompt')) ?></p>
                                    <a class="mt-sidebar-empty-link" href="<?= e(BASE_URL) ?>login.php?redirect=<?= e(urlencode('index.php')) ?>"><?= e(t('sidebar_login')) ?></a>
                                <?php elseif (empty($sidebarSubscriptions)): ?>
                                    <p class="mt-sidebar-empty"><?= e(t('sidebar_no_subs')) ?></p>
                                    <a class="mt-sidebar-empty-link" href="<?= e(BASE_URL) ?>search.php?type=subreddits"><?= e(t('sidebar_find_subs')) ?></a>
                                <?php else: ?>
                                    <?php foreach ($sidebarSubscriptions as $sub): ?>
                                        <a class="mt-sidebar-sub" href="<?= e(BASE_URL) ?>index.php?category=<?= e(urlencode((string)$sub['id'])) ?>">
                                            <span class="mt-sidebar-sub-emoji"><?= e($sub['emoji'] ?? '') ?></span>
                                            <span class="mt-sidebar-sub-name">r/<?= e(catName($sub, $currentLang)) ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <a class="mt-sidebar-link" href="<?= e(BASE_URL) ?>portal.php">
                    <?= monoIcon('apps') ?>
                    <span><?= e(t('portal_title')) ?></span>
                </a>
                <a class="mt-sidebar-link" href="<?= e(BASE_URL) ?>messages.php" data-message-link>
                    <?= monoIcon('send') ?>
                    <span><?= e(t('sidebar_messages')) ?></span>
                    <?php if ($sidebarUnreadMessages > 0): ?>
                        <span class="mt-sidebar-badge" data-message-badge><?= $sidebarUnreadMessages > 99 ? '99+' : (int)$sidebarUnreadMessages ?></span>
                    <?php endif; ?>
                </a>
            </nav>

            <div class="mt-sidebar-divider"></div>

            <nav class="mt-sidebar-nav" aria-label="<?= e(t('sidebar_account')) ?>">
                <?php if ($headerUser): ?>
                    <a class="mt-sidebar-link" href="<?= e(BASE_URL) ?>profile.php">
                        <?= monoIcon('user') ?>
                        <span>u/<?= e($headerUser['username']) ?></span>
                    </a>
                    <a class="mt-sidebar-link" href="<?= e(BASE_URL) ?>create.php">
                        <?= monoIcon('plus') ?>
                        <span><?= e(t('sidebar_create')) ?></span>
                    </a>
                    <a class="mt-sidebar-link" href="<?= e(BASE_URL) ?>settings.php">
                        <?= monoIcon('settings') ?>
                        <span><?= e(t('sidebar_settings')) ?></span>
                    </a>
                    <a class="mt-sidebar-link mt-sidebar-link--muted" href="<?= e(BASE_URL) ?>api/logout.php">
                        <?= monoIcon('logout') ?>
                        <span><?= e(t('sidebar_logout')) ?></span>
                    </a>
                <?php else: ?>
                    <a class="mt-sidebar-link" href="<?= e(BASE_URL) ?>login.php">
                        <?= monoIcon('user') ?>
                        <span><?= e(t('sidebar_login')) ?></span>
                    </a>
                    <a class="mt-sidebar-link mt-sidebar-link--primary" href="<?= e(BASE_URL) ?>register.php">
                        <?= monoIcon('spark') ?>
                        <span><?= e(t('sidebar_register')) ?></span>
                    </a>
                <?php endif; ?>
            </nav>
        </div>

        <div class="mt-sidebar-footer">
            <span><?= e(t('site_copyright')) ?></span>
            <nav class="mt-sidebar-legal" aria-label="<?= e(t('sidebar_legal_aria')) ?>">
                <a href="<?= e(BASE_URL) ?>terms.php"><?= e(t('sidebar_legal_terms')) ?></a>
                <a href="<?= e(BASE_URL) ?>copyright.php"><?= e(t('sidebar_legal_copyright')) ?></a>
                <a href="<?= e(BASE_URL) ?>privacy.php"><?= e(t('sidebar_legal_privacy')) ?></a>
            </nav>
        </div>
    </aside>
