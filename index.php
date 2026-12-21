<?php
/**
 * MonoTalk - Главная страница (Reddit-style)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';
require_once __DIR__ . '/includes/poll_widget.php';

$lang = getLang();
$dailySocial = ensureDailySocialPosts($lang);
$pageTitle = t('nav_home');
$category = $_GET['category'] ?? '';
$sort = $_GET['sort'] ?? 'hot';
$posts = getPosts($category, $sort);

// Показываем подписанные сабреддиты если залогирован, иначе - все
$currentUser = isLoggedIn() ? getCurrentUser() : null;
$subreddits = $currentUser ? getUserSubscriptionsData((int)$currentUser['id']) : getSubreddits();

$excerptLength = 500;
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<main class="main-layout main-layout--single main-layout--feed">
    <div class="content-area">
        <?php if ($flash = getFlash()): ?>
            <div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <div class="cache-notice" id="cacheNotice" hidden>
            <div class="cache-notice-body">
                <span class="cache-notice-icon">⚠️</span>
                <div>
                    <strong><?= e(t('cache_notice_title')) ?></strong>
                    <p><?= e(t('cache_notice_text')) ?></p>
                </div>
            </div>
            <button type="button" class="cache-notice-close" id="cacheNoticeClose" aria-label="<?= e(t('cache_notice_close')) ?>">✕</button>
        </div>
        <script>
            (function () {
                var notice = document.getElementById('cacheNotice');
                var closeBtn = document.getElementById('cacheNoticeClose');
                if (!notice) return;
                var KEY = 'mt_cache_notice_v1';
                try {
                    if (!localStorage.getItem(KEY)) notice.hidden = false;
                } catch (e) {
                    notice.hidden = false;
                }
                closeBtn.addEventListener('click', function () {
                    notice.hidden = true;
                    try { localStorage.setItem(KEY, '1'); } catch (e) {}
                });
            })();
        </script>

        <div class="feed-header">
            <div class="sort-tabs">
                <a href="index.php?<?= http_build_query(array_filter(['category' => $category ?: null]) + ['sort' => 'hot']) ?>" class="sort-tab <?= $sort === 'hot' ? 'active' : '' ?>"><?= e(t('sort_hot')) ?></a>
                <a href="index.php?<?= http_build_query(array_filter(['category' => $category ?: null]) + ['sort' => 'new']) ?>" class="sort-tab <?= $sort === 'new' ? 'active' : '' ?>"><?= e(t('sort_new')) ?></a>
                <a href="index.php?<?= http_build_query(array_filter(['category' => $category ?: null]) + ['sort' => 'popular']) ?>" class="sort-tab <?= $sort === 'popular' ? 'active' : '' ?>"><?= e(t('sort_popular')) ?></a>
                <a href="index.php?<?= http_build_query(array_filter(['category' => $category ?: null]) + ['sort' => 'discussed']) ?>" class="sort-tab <?= $sort === 'discussed' ? 'active' : '' ?>"><?= e(t('sort_discussed')) ?></a>
            </div>
        </div>

        <?php if ($category && $subred = getSubredditById($category)): ?>
            <div class="subreddit-banner">
                <div class="banner-header">
                    <div class="banner-info">
                        <h1 class="banner-title">
                            <span class="banner-emoji"><?= e($subred['emoji'] ?? '') ?></span>
                            r/<?= e(catName($subred, $lang)) ?>
                        </h1>
                        <p class="subreddit-meta">
                            <span id="subscribersCount"><?= (int)($subred['subscribers_count'] ?? 0) ?></span> subscribers
                        </p>
                        <?php if (!empty($subred['description'])): ?>
                            <p class="banner-description"><?= e($subred['description']) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="banner-actions">
                        <button class="btn-secondary share-sub-btn" data-sub="<?= e(catName($subred, $lang)) ?>">🔗 <?= $lang === 'en' ? 'Share' : 'Поделиться' ?></button>
                        <?php if (isLoggedIn()): ?>
                            <?php
                            $user = getCurrentUser();
                            $isSubscribed = in_array($subred['id'], $user['subscriptions'] ?? []);
                            ?>
                            <button class="btn-primary subscribe-btn"
                                    data-subreddit-id="<?= e($subred['id']) ?>"
                                    data-action="<?= $isSubscribed ? 'unsubscribe' : 'subscribe' ?>"
                                    data-subscribe-text="<?= e(t('subscribe')) ?>"
                                    data-unsubscribe-text="<?= e(t('unsubscribe')) ?>">
                                <?= $isSubscribed ? t('unsubscribe') : t('subscribe') ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($dailySocial['question'])): $questionPost = $dailySocial['question']; ?>
            <section class="question-day-card">
                <div class="question-day-copy">
                    <span class="question-day-label"><?= $lang === 'en' ? 'QUESTION OF THE DAY' : 'ВОПРОС ДНЯ' ?></span>
                    <h2><?= e($questionPost['title']) ?></h2>
                    <p><?= e($questionPost['content']) ?></p>
                    <div class="question-day-meta"><?= e(date('d.m.Y', strtotime($questionPost['social_date'] ?? 'now'))) ?> · <?= (int)($questionPost['comments_count'] ?? 0) ?> <?= $lang === 'en' ? 'replies' : 'ответов' ?></div>
                </div>
                <div class="question-day-actions">
                    <a class="btn-primary question-day-link" href="<?= e(BASE_URL) ?>post.php?id=<?= (int)$questionPost['id'] ?>#comments"><?= $lang === 'en' ? 'Answer today’s question' : 'Ответить на вопрос' ?></a>
                    <?php if (!empty($dailySocial['discussion'])): ?><a class="btn-secondary" href="<?= e(BASE_URL) ?>post.php?id=<?= (int)$dailySocial['discussion']['id'] ?>#comments"><?= $lang === 'en' ? 'Daily Discussion' : 'Ежедневное обсуждение' ?></a><?php endif; ?>
                </div>
            </section>
            <a class="daily-archive-link" href="<?= e(BASE_URL) ?>daily.php"><?= $lang === 'en' ? 'Daily discussions and question archive' : 'Архив ежедневных обсуждений и вопросов' ?> →</a>
        <?php endif; ?>

        <div class="posts-feed">
            <?php foreach ($posts as $i => $post): ?>
                <?php
                $cat = getSubredditById($post['category'] ?? '');
                $postLiked = isLoggedIn() && hasUserLiked(getCurrentUser()['id'], 'post', (int)$post['id']);
                $preview = getPostPreviewText((string)($post['content'] ?? ''), $excerptLength);
                $excerpt = $preview['excerpt'];
                $hasMore = !empty($preview['has_more']);
                ?>
                <article class="post-card-reddit" data-id="<?= (int)$post['id'] ?>" style="animation-delay: <?= $i * 0.03 ?>s">
                    <div class="post-vote-side">
                        <button class="vote-btn like-btn <?= $postLiked ? 'liked' : '' ?>" data-type="post" data-id="<?= (int)$post['id'] ?>" title="<?= e(t('like_title')) ?>" <?= !isLoggedIn() ? 'disabled' : '' ?>>
                            <span class="vote-icon">♥</span>
                        </button>
                        <span class="vote-count"><?= (int)($post['likes'] ?? 0) ?></span>
                    </div>
                    <div class="post-body">
                        <a href="index.php?category=<?= e($cat['id']) ?>" class="post-category-badge" onclick="event.stopPropagation();"><?= e($cat['emoji'] ?? '') ?> r/<?= e(catName($cat, $lang)) ?></a>
                        <a href="<?= e(BASE_URL) ?>post.php?id=<?= (int)$post['id'] ?>" class="post-link">
                            <h2 class="post-title"><?= e($post['title']) ?></h2>
                            <?php if (!empty($post['image'])): ?>
                                <div class="post-image-preview-wrap">
                                    <img src="<?= e(BASE_URL . $post['image']) ?>" alt="" class="post-image-preview">
                                </div>
                            <?php endif; ?>
                            <div class="post-excerpt"><?= nl2br(e($excerpt)) ?><?= $hasMore ? '...' : '' ?></div>
                            <?php if ($hasMore): ?>
                                <span class="read-more"><?= e(t('read_more')) ?></span>
                            <?php endif; ?>
                        </a>
                        <?php if (!empty($post['poll'])) renderPollWidget($post, (int)($currentUser['id'] ?? 0), $lang); ?>
                        <div class="post-meta-line">
                            <?= e(t('post_published')) ?> <?php if ((int)($post['author_id'] ?? 0) > 0): $authorId = (int)($post['author_id'] ?? 0); ?><a href="<?= e(BASE_URL) ?>profile.php?user=<?= e($post['author_name'] ?? '') ?>"><strong>u/<?= e($post['author_name'] ?? '') ?></strong><?= isUserVerifiedById($authorId) ? verifiedBadge() : '' ?></a><?php else: ?><strong>u/<?= e($post['author_name'] ?? 'Anonymous') ?></strong><?php endif; ?>
                            · <?= e(formatDate($post['created_at'] ?? '')) ?>
                        </div>
                        <div class="post-actions-bar">
                            <a href="<?= e(BASE_URL) ?>post.php?id=<?= (int)$post['id'] ?>#comments" class="action-link">
                                💬 <?= (int)($post['comments_count'] ?? 0) ?> <?= e(t('post_comments')) ?>
                            </a>
                            <span class="action-link share-post" data-url="<?= e(BASE_URL) ?>post.php?id=<?= (int)$post['id'] ?>"><?= e(t('post_share')) ?></span>
                            <span class="action-link">👁 <?= (int)($post['views'] ?? 0) ?></span>
                            <?php $favSaved = isLoggedIn() && hasUserFavorited(getCurrentUser()['id'], (int)$post['id']); ?>
                            <button class="action-link fav-btn <?= $favSaved ? 'saved' : '' ?>" data-post-id="<?= (int)$post['id'] ?>" <?= !isLoggedIn() ? 'disabled' : '' ?>><?= $favSaved ? '★' : '☆' ?> <?= $lang === 'en' ? 'Save' : 'Сохранить' ?></button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if (empty($posts)): ?>
            <div class="empty-state-reddit">
                <p><?= e(t('empty_posts')) ?></p>
                <a href="<?= e(BASE_URL) ?>create.php" class="btn-primary"><?= e(t('btn_create_first')) ?></a>
            </div>
        <?php endif; ?>
    </div>

    </main>

<?php include __DIR__ . '/includes/footer.php'; ?>
