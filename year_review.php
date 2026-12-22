<?php
/**
 * MonoTalk - Итоги года: отдельная страница с открытием-подарком
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/leveling.php';
require_once __DIR__ . '/includes/lang.php';
require_once __DIR__ . '/includes/year_review.php';

$lang = getLang();

// The annual review is only available through January 7.
if (!isYearReviewAvailable()) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

// Определяем, чьи итоги смотрим
$requestedUserRaw = $_GET['user'] ?? $_GET['username'] ?? '';
$requestedUser = is_string($requestedUserRaw) ? trim($requestedUserRaw) : '';
$currentUser = isLoggedIn() ? getCurrentUser() : null;

if ($requestedUser !== '') {
    $user = getUserByUsername($requestedUser);
    if (!$user) {
        header('Location: ' . BASE_URL . '404.php');
        exit;
    }
    $isOwnProfile = $currentUser && (int)$currentUser['id'] === (int)$user['id'];
} else {
    if (!$currentUser) {
        header('Location: ' . BASE_URL . 'login.php?redirect=' . urlencode(BASE_URL . 'year_review.php'));
        exit;
    }
    $user = $currentUser;
    $isOwnProfile = true;
}

$userId = (int)$user['id'];
$username = (string)($user['username'] ?? '');
$profileAccent = trim((string)($user['accent'] ?? ''));
$profileAvatar = trim((string)($user['avatar'] ?? ''));
$avatarSrc = $profileAvatar !== '' ? (strpos($profileAvatar, 'http') === 0 ? $profileAvatar : BASE_URL . $profileAvatar) : '';
$profileUrl = BASE_URL . 'profile.php' . ($isOwnProfile ? '' : '?user=' . urlencode($username));

$user = ensureUserLevelData($user);
$levelProgress = getLevelProgressData($user);

// Доступные годы и выбранный год
$reviewYears = getUserYearReviewYears($userId, $user);
$currentYear = (int)date('Y');
$yearParam = $_GET['year'] ?? null;
$yearProvided = is_scalar($yearParam) && (string)$yearParam !== '';
$defaultYear = $currentYear - 1;
$selectedYear = $yearProvided ? (int)$yearParam : $defaultYear;
if (!in_array($selectedYear, $reviewYears, true)) {
    $selectedYear = in_array($defaultYear, $reviewYears, true) ? $defaultYear : (int)$reviewYears[0];
}
$review = getUserYearReview($userId, $selectedYear, $user);

// Подарок показываем только при обычном входе; open=1 или выбор года открывают итоги сразу
$opened = !empty($_GET['open']) || $yearProvided;

$pageQuery = $isOwnProfile ? '' : 'user=' . urlencode($username) . '&';
$pageUrl = BASE_URL . 'year_review.php?' . $pageQuery;
$giftHref = $pageUrl . 'year=' . $selectedYear . '&open=1';

$pageTitle = t('yr_title') . ' — u/' . $username;
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<main class="container year-page"<?= $profileAccent !== '' ? ' style="--profile-accent: ' . e($profileAccent) . '"' : '' ?>>
    <div class="year-topbar">
        <a class="year-back" href="<?= e($profileUrl) ?>"><span aria-hidden="true">←</span> <?= e(t('yr_back_profile')) ?></a>
    </div>

    <div class="year-stage<?= $opened ? ' is-open' : '' ?>" id="yearStage">
        <section class="year-gift" id="yearGift" aria-labelledby="yearGiftTitle">
            <div class="year-gift-art" aria-hidden="true">
                <div class="gift-box">
                    <span class="gift-body"></span>
                    <span class="gift-lid"></span>
                    <span class="gift-bow">🎀</span>
                </div>
            </div>
            <h1 class="year-gift-title" id="yearGiftTitle">
                <?= e($isOwnProfile ? t('yr_gift_title_own') : sprintf(t('yr_gift_title_other'), $username)) ?>
            </h1>
            <p class="year-gift-sub"><?= e(sprintf(t('yr_gift_sub'), $selectedYear)) ?></p>
            <a class="btn-primary year-gift-btn" id="yearGiftOpen" href="<?= e($giftHref) ?>"><?= e(t('yr_gift_open')) ?></a>
            <p class="year-gift-hint"><?= e(t('yr_gift_hint')) ?></p>
        </section>

        <div class="year-result" id="yearResult"<?= $opened ? '' : ' hidden' ?>>
            <div class="year-years" role="navigation" aria-label="<?= e(t('yr_years_aria')) ?>">
                <?php foreach ($reviewYears as $reviewYear): ?>
                    <a class="year-chip<?= (int)$reviewYear === $selectedYear ? ' is-active' : '' ?>"
                       href="<?= e($pageUrl . 'year=' . (int)$reviewYear . '&open=1') ?>"<?= (int)$reviewYear === $selectedYear ? ' aria-current="true"' : '' ?>><?= (int)$reviewYear ?></a>
                <?php endforeach; ?>
            </div>

            <section class="year-hero" data-year="<?= (int)$selectedYear ?>">
                <div class="year-hero-user">
                    <?php if ($avatarSrc !== ''): ?>
                        <img src="<?= e($avatarSrc) ?>" alt="" class="year-hero-avatar">
                    <?php else: ?>
                        <span class="year-hero-avatar-placeholder" aria-hidden="true"><?= e(mb_substr($username, 0, 1)) ?></span>
                    <?php endif; ?>
                    <div class="year-hero-info">
                        <p class="year-hero-kicker"><?= e(t('yr_kicker')) ?></p>
                        <h1 class="year-hero-title">
                            <?= e($isOwnProfile ? t('yr_hero_own') : sprintf(t('yr_hero_other'), $username)) ?><?php if (isUserVerifiedById($userId)): ?><?= verifiedBadge() ?><?php endif; ?>
                        </h1>
                        <p class="year-hero-meta">
                            <span class="year-hero-badge"><?= e(sprintf(t('yr_subtitle'), $selectedYear)) ?></span>
                            <span class="year-hero-badge"><?= e(sprintf(t('yr_level_badge'), (int)$levelProgress['level'])) ?> · <?= e($levelProgress['level_name']) ?></span>
                        </p>
                    </div>
                </div>
            </section>

            <?php if ($review['has_activity']): ?>
                <?php $yrStats = $review['stats']; ?>
                <section class="year-block">
                    <h2 class="year-block-title"><?= e(t('yr_stats_title')) ?></h2>
                    <div class="year-stats-grid">
                        <div class="year-stat year-stat--accent">
                            <span class="year-stat-icon" aria-hidden="true">📝</span>
                            <span class="year-stat-value"><?= number_format((int)$yrStats['posts']) ?></span>
                            <span class="year-stat-label"><?= e(t('yr_posts')) ?></span>
                        </div>
                        <div class="year-stat">
                            <span class="year-stat-icon" aria-hidden="true">💬</span>
                            <span class="year-stat-value"><?= number_format((int)$yrStats['comments']) ?></span>
                            <span class="year-stat-label"><?= e(t('yr_comments')) ?></span>
                        </div>
                        <div class="year-stat">
                            <span class="year-stat-icon" aria-hidden="true">♥</span>
                            <span class="year-stat-value"><?= number_format((int)$yrStats['likes_received']) ?></span>
                            <span class="year-stat-label"><?= e(t('yr_likes_received')) ?></span>
                        </div>
                        <div class="year-stat">
                            <span class="year-stat-icon" aria-hidden="true">👁</span>
                            <span class="year-stat-value"><?= number_format((int)$yrStats['views']) ?></span>
                            <span class="year-stat-label"><?= e(t('yr_views')) ?></span>
                        </div>
                        <div class="year-stat">
                            <span class="year-stat-icon" aria-hidden="true">👍</span>
                            <span class="year-stat-value"><?= number_format((int)$yrStats['likes_given']) ?></span>
                            <span class="year-stat-label"><?= e(t('yr_likes_given')) ?></span>
                        </div>
                        <div class="year-stat">
                            <span class="year-stat-icon" aria-hidden="true">🔖</span>
                            <span class="year-stat-value"><?= number_format((int)$yrStats['favorites']) ?></span>
                            <span class="year-stat-label"><?= e(t('yr_favorites')) ?></span>
                        </div>
                    </div>
                </section>

                <?php if (!empty($review['best_post']) || !empty($review['favorite_sub']) || (int)$review['active_days'] > 0): ?>
                <section class="year-block">
                    <h2 class="year-block-title"><?= e(t('yr_highlights_title')) ?></h2>
                    <div class="year-highlights-grid">
                        <?php if (!empty($review['best_post'])): $bestPost = $review['best_post']; ?>
                        <div class="year-highlight year-highlight--post">
                            <span class="year-highlight-label"><?= e(t('yr_best_post')) ?></span>
                            <a class="year-highlight-title" href="<?= e(BASE_URL) ?>post.php?id=<?= (int)$bestPost['id'] ?>"><?= e($bestPost['title']) ?></a>
                            <?php if (!empty($bestPost['category_name'])): ?>
                                <span class="year-highlight-meta"><?= e(trim($bestPost['category_emoji'] . ' ' . $bestPost['category_name'])) ?></span>
                            <?php endif; ?>
                            <span class="year-highlight-meta">♥ <?= (int)$bestPost['likes'] ?> · 💬 <?= (int)$bestPost['comments'] ?> · 👁 <?= (int)$bestPost['views'] ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($review['favorite_sub'])): $favoriteSub = $review['favorite_sub']; ?>
                        <div class="year-highlight">
                            <span class="year-highlight-label"><?= e(t('yr_favorite_sub')) ?></span>
                            <span class="year-highlight-title"><?= e(trim($favoriteSub['emoji'] . ' ' . $favoriteSub['name'])) ?></span>
                            <span class="year-highlight-meta">📝 <?= (int)$favoriteSub['posts'] ?> · 💬 <?= (int)$favoriteSub['comments'] ?></span>
                        </div>
                        <?php endif; ?>
                        <?php if ((int)$review['active_days'] > 0): ?>
                        <div class="year-highlight">
                            <span class="year-highlight-label"><?= e(t('yr_active_days')) ?></span>
                            <span class="year-highlight-title"><?= number_format((int)$review['active_days']) ?></span>
                            <span class="year-highlight-meta"><?= e(sprintf(t('yr_subtitle'), $selectedYear)) ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </section>
                <?php endif; ?>
            <?php else: ?>
                <section class="year-empty">
                    <span class="year-empty-icon" aria-hidden="true">🎁</span>
                    <h2><?= e(t('yr_empty_title')) ?></h2>
                    <p><?= e(sprintf(t($isOwnProfile ? 'yr_empty_own' : 'yr_empty_other'), $selectedYear)) ?></p>
                    <?php if ($isOwnProfile): ?>
                        <a class="btn-primary" href="<?= e(BASE_URL) ?>create.php"><?= e(t('yr_go_create')) ?></a>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <section class="year-letter">
                <span class="year-letter-icon" aria-hidden="true">🎉</span>
                <div>
                    <h2><?= e(t('yr_congrats_title')) ?></h2>
                    <p><?= e($isOwnProfile ? sprintf(t('yr_congrats_own'), $selectedYear) : sprintf(t('yr_congrats_other'), $username)) ?></p>
                    <p class="year-letter-sign"><?= e(t('yr_signature')) ?></p>
                </div>
            </section>
        </div>
    </div>
</main>

<script src="<?= e(BASE_URL) ?>assets/year-review.js"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>
