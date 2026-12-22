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
$pageTitle = pickLang('Ежедневные темы', 'Daily community', 'Comunitatea zilnică');
include __DIR__ . '/includes/header.php';
?>
<main class="container daily-page">
    <header class="daily-page-head">
        <span class="portal-kicker"><?= monoIcon('grid') ?> MonoTalk · <?= e(pickLang('Сообщество', 'Community', 'Comunitate')) ?></span>
        <h1><?= e(pickLang('Ежедневные темы', 'Daily community', 'Comunitatea zilnică')) ?></h1>
        <p><?= e(pickLang('Присоединяйтесь к сегодняшнему разговору или загляните в архив.', 'Join today’s conversation or revisit a previous topic.', 'Alătură-te conversației de azi sau revizuiește un subiect anterior.')) ?></p>
    </header>
    <nav class="daily-filters" aria-label="<?= e(pickLang('Тип темы', 'Topic type', 'Tipul subiectului')) ?>">
        <a class="sort-tab <?= $type === '' ? 'active' : '' ?>" href="daily.php"><?= e(pickLang('Все темы', 'All topics', 'Toate subiectele')) ?></a>
        <a class="sort-tab <?= $type === 'discussion' ? 'active' : '' ?>" href="daily.php?type=discussion"><?= e(pickLang('Ежедневное обсуждение', 'Daily Discussion', 'Discuția zilnică')) ?></a>
        <a class="sort-tab <?= $type === 'question' ? 'active' : '' ?>" href="daily.php?type=question"><?= e(pickLang('Вопрос дня', 'Question of the Day', 'Întrebarea zilei')) ?></a>
    </nav>
    <?php if (empty($archive)): ?>
        <section class="daily-empty">
            <span class="portal-card-icon"><?= monoIcon('book') ?></span>
            <h2><?= e(pickLang('Архив только начинается', 'The archive is getting started', 'Arhiva abia începe')) ?></h2>
            <p><?= e(pickLang('Темы на сегодня появятся здесь при открытии страницы сообщества.', 'Today’s topics will appear here as soon as the community page is opened.', 'Subiectele de azi vor apărea aici de îndată ce pagina comunității este deschisă.')) ?></p>
        </section>
    <?php else: ?>
        <div class="daily-archive-list">
            <?php foreach ($archive as $topic): ?>
                <?php $isQuestion = ($topic['social_type'] ?? '') === 'question'; ?>
                <article class="daily-topic-card">
                    <div class="daily-topic-top">
                        <span class="daily-topic-badge"><?= e($isQuestion ? pickLang('ВОПРОС ДНЯ', 'QUESTION OF THE DAY', 'ÎNTREBAREA ZILEI') : pickLang('ЕЖЕДНЕВНОЕ ОБСУЖДЕНИЕ', 'DAILY DISCUSSION', 'DISCUȚIA ZILNICĂ')) ?></span>
                        <time datetime="<?= e($topic['social_date'] ?? '') ?>"><?= e(date('d.m.Y', strtotime($topic['social_date'] ?? 'now'))) ?></time>
                    </div>
                    <h2><?= e($topic['title'] ?? '') ?></h2>
                    <p><?= e($topic['content'] ?? '') ?></p>
                    <div class="daily-topic-bottom">
                        <span><?= (int)($topic['comments_count'] ?? 0) ?> <?= e(pickLang('ответов', 'replies', 'răspunsuri')) ?></span>
                        <a class="btn-secondary" href="<?= e(BASE_URL) ?>post.php?id=<?= (int)$topic['id'] ?>#comments"><?= e(pickLang('Открыть обсуждение', 'Open discussion', 'Deschide discuția')) ?> →</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if ($pageCount > 1): ?>
        <nav class="daily-pagination" aria-label="<?= e(pickLang('Страницы архива', 'Archive pages', 'Paginile arhivei')) ?>">
            <?php if ($page > 1): ?><a class="btn-secondary" href="daily.php?<?= http_build_query(array_filter(['type' => $type, 'page' => $page - 1])) ?>">← <?= e(pickLang('Новее', 'Newer', 'Mai recente')) ?></a><?php endif; ?>
            <span><?= $page ?> / <?= $pageCount ?></span>
            <?php if ($page < $pageCount): ?><a class="btn-secondary" href="daily.php?<?= http_build_query(array_filter(['type' => $type, 'page' => $page + 1])) ?>"><?= e(pickLang('Старее', 'Older', 'Mai vechi')) ?> →</a><?php endif; ?>
        </nav>
    <?php endif; ?>
    <?php if (!empty($currentDaily['discussion']) && !empty($currentDaily['question'])): ?>
        <div class="daily-today-shortcuts">
            <a href="<?= e(BASE_URL) ?>post.php?id=<?= (int)$currentDaily['discussion']['id'] ?>#comments"><?= e(pickLang('Обсуждение на сегодня', 'Today’s discussion', 'Discuția de azi')) ?> →</a>
            <a href="<?= e(BASE_URL) ?>post.php?id=<?= (int)$currentDaily['question']['id'] ?>#comments"><?= e(pickLang('Вопрос на сегодня', 'Today’s question', 'Întrebarea de azi')) ?> →</a>
        </div>
    <?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
