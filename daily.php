<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';
require_once __DIR__ . '/includes/social_features.php';

$lang = getLang();
$type = (string)($_GET['type'] ?? '');
if (!in_array($type, ['', 'discussion', 'question'], true)) $type = '';
$currentDaily = ensureDailySocialPosts($lang);
$archive = getDailySocialArchive($type);
$topicCount = count($archive);
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 24;
$pageCount = max(1, (int)ceil($topicCount / $perPage));
$page = min($page, $pageCount);
$archive = array_slice($archive, ($page - 1) * $perPage, $perPage);
$pageTitle = $lang === 'en' ? 'Daily community' : 'Ежедневные темы';
include __DIR__ . '/includes/header.php';
?>
<main class="container daily-page">
    <header class="daily-page-head">
        <span class="portal-kicker"><?= monoIcon('grid') ?> MonoTalk · <?= $lang === 'en' ? 'Community' : 'Сообщество' ?></span>
        <h1><?= $lang === 'en' ? 'Daily community' : 'Ежедневные темы' ?></h1>
        <p><?= $lang === 'en' ? 'Join today’s conversation or revisit a previous topic.' : 'Присоединяйтесь к сегодняшнему разговору или загляните в архив.' ?></p>
    </header>
    <nav class="daily-filters" aria-label="<?= $lang === 'en' ? 'Topic type' : 'Тип темы' ?>">
        <a class="sort-tab <?= $type === '' ? 'active' : '' ?>" href="daily.php"><?= $lang === 'en' ? 'All topics' : 'Все темы' ?></a>
        <a class="sort-tab <?= $type === 'discussion' ? 'active' : '' ?>" href="daily.php?type=discussion"><?= $lang === 'en' ? 'Daily Discussion' : 'Ежедневное обсуждение' ?></a>
        <a class="sort-tab <?= $type === 'question' ? 'active' : '' ?>" href="daily.php?type=question"><?= $lang === 'en' ? 'Question of the Day' : 'Вопрос дня' ?></a>
    </nav>
    <?php if (empty($archive)): ?>
        <section class="daily-empty">
            <span class="portal-card-icon"><?= monoIcon('book') ?></span>
            <h2><?= $lang === 'en' ? 'The archive is getting started' : 'Архив только начинается' ?></h2>
            <p><?= $lang === 'en' ? 'Today’s topics will appear here as soon as the community page is opened.' : 'Темы на сегодня появятся здесь при открытии страницы сообщества.' ?></p>
        </section>
    <?php else: ?>
        <div class="daily-archive-list">
            <?php foreach ($archive as $topic): ?>
                <?php $isQuestion = ($topic['social_type'] ?? '') === 'question'; ?>
                <article class="daily-topic-card">
                    <div class="daily-topic-top">
                        <span class="daily-topic-badge"><?= $isQuestion ? ($lang === 'en' ? 'QUESTION OF THE DAY' : 'ВОПРОС ДНЯ') : ($lang === 'en' ? 'DAILY DISCUSSION' : 'ЕЖЕДНЕВНОЕ ОБСУЖДЕНИЕ') ?></span>
                        <time datetime="<?= e($topic['social_date'] ?? '') ?>"><?= e(date('d.m.Y', strtotime($topic['social_date'] ?? 'now'))) ?></time>
                    </div>
                    <h2><?= e($topic['title'] ?? '') ?></h2>
                    <p><?= e($topic['content'] ?? '') ?></p>
                    <div class="daily-topic-bottom">
                        <span><?= (int)($topic['comments_count'] ?? 0) ?> <?= $lang === 'en' ? 'replies' : 'ответов' ?></span>
                        <a class="btn-secondary" href="<?= e(BASE_URL) ?>post.php?id=<?= (int)$topic['id'] ?>#comments"><?= $lang === 'en' ? 'Open discussion' : 'Открыть обсуждение' ?> →</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if ($pageCount > 1): ?>
        <nav class="daily-pagination" aria-label="<?= $lang === 'en' ? 'Archive pages' : 'Страницы архива' ?>">
            <?php if ($page > 1): ?><a class="btn-secondary" href="daily.php?<?= http_build_query(array_filter(['type' => $type, 'page' => $page - 1])) ?>">← <?= $lang === 'en' ? 'Newer' : 'Новее' ?></a><?php endif; ?>
            <span><?= $page ?> / <?= $pageCount ?></span>
            <?php if ($page < $pageCount): ?><a class="btn-secondary" href="daily.php?<?= http_build_query(array_filter(['type' => $type, 'page' => $page + 1])) ?>"><?= $lang === 'en' ? 'Older' : 'Старее' ?> →</a><?php endif; ?>
        </nav>
    <?php endif; ?>
    <?php if (!empty($currentDaily['discussion']) && !empty($currentDaily['question'])): ?>
        <div class="daily-today-shortcuts">
            <a href="<?= e(BASE_URL) ?>post.php?id=<?= (int)$currentDaily['discussion']['id'] ?>#comments"><?= $lang === 'en' ? 'Today’s discussion' : 'Обсуждение на сегодня' ?> →</a>
            <a href="<?= e(BASE_URL) ?>post.php?id=<?= (int)$currentDaily['question']['id'] ?>#comments"><?= $lang === 'en' ? 'Today’s question' : 'Вопрос на сегодня' ?> →</a>
        </div>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
