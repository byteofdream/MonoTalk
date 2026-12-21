<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';
require_once __DIR__ . '/includes/social_features.php';

requireAuth();
$user = getCurrentUser();
if (!$user) { header('Location: ' . BASE_URL . 'login.php'); exit; }
$lang = getLang();
$requestedWeek = trim((string)($_GET['week'] ?? ''));
$recap = getWeeklyRecap((int)$user['id'], $requestedWeek);
$weekStart = new DateTimeImmutable($recap['start']);
$periodStart = $lang === 'en' ? date('M j', strtotime($recap['start'])) : date('d.m', strtotime($recap['start']));
$periodEnd = $lang === 'en' ? date('M j, Y', strtotime($recap['end'])) : date('d.m.Y', strtotime($recap['end']));
$currentWeek = (new DateTimeImmutable('monday this week'))->format('o-\WW');
$previousWeek = $weekStart->modify('-1 week')->format('o-\WW');
$nextWeek = $weekStart->modify('+1 week')->format('o-\WW');
$hasActivity = !empty($recap['data_available']) && $recap['posts'] + $recap['comments'] + $recap['likes_received'] + $recap['replies_received'] > 0;
$madePostsOrComments = $recap['posts'] + $recap['comments'] > 0;
$pageTitle = $lang === 'en' ? 'Weekly Recap' : 'Итоги недели';
include __DIR__ . '/includes/header.php';
?>
<main class="container weekly-recap-page">
    <header class="weekly-recap-head">
        <span class="portal-kicker"><?= monoIcon('spark') ?> MonoTalk · <?= $lang === 'en' ? 'Your activity' : 'Ваша активность' ?></span>
        <h1><?= $lang === 'en' ? 'Your Week in MonoTalk' : 'Ваша неделя в MonoTalk' ?></h1>
        <p><?= $lang === 'en' ? 'A personal summary based on your posts, comments, replies, and likes.' : 'Личная статистика по вашим публикациям, комментариям, ответам и лайкам.' ?></p>
        <div class="weekly-period"><?= e($periodStart) ?> — <?= e($periodEnd) ?></div>
    </header>
    <nav class="weekly-recap-nav" aria-label="<?= $lang === 'en' ? 'Recap weeks' : 'Недели отчёта' ?>">
        <a class="btn-secondary" href="weekly_recap.php?week=<?= e($previousWeek) ?>">← <?= $lang === 'en' ? 'Previous week' : 'Предыдущая неделя' ?></a>
        <?php if ($recap['week'] !== $currentWeek): ?><a class="btn-secondary" href="weekly_recap.php?week=<?= e($nextWeek) ?>"><?= $lang === 'en' ? 'Next week' : 'Следующая неделя' ?> →</a><?php endif; ?>
    </nav>
    <?php if (empty($recap['data_available'])): ?>
        <section class="weekly-empty"><h2><?= $lang === 'en' ? 'Statistics are temporarily unavailable' : 'Статистика временно недоступна' ?></h2><p><?= $lang === 'en' ? 'Some activity data could not be read. No files were changed.' : 'Не удалось прочитать часть данных активности. Файлы не изменялись.' ?></p></section>
    <?php elseif ($hasActivity): ?>
        <section class="weekly-stat-grid">
            <?php foreach ([
                ['posts', $lang === 'en' ? 'Posts created' : 'Публикации'],
                ['comments', $lang === 'en' ? 'Comments written' : 'Комментарии'],
                ['likes_received', $lang === 'en' ? 'Likes received' : 'Получено лайков'],
                ['replies_received', $lang === 'en' ? 'Replies received' : 'Получено ответов'],
                ['active_days', $lang === 'en' ? 'Active days' : 'Дней активности'],
                ['subreddits', $lang === 'en' ? 'Communities active in' : 'Активных сабреддитов'],
            ] as [$key, $label]): ?>
                <article class="weekly-stat-card"><span class="weekly-stat-label"><?= e($label) ?></span><strong data-count-to="<?= (int)$recap[$key] ?>">0</strong></article>
            <?php endforeach; ?>
        </section>
        <section class="weekly-highlight">
            <div><span class="weekly-stat-label"><?= $lang === 'en' ? 'Most active community' : 'Самое активное сообщество' ?></span><h2><?= $recap['top_subreddit'] !== '' ? 'r/' . e($recap['top_subreddit']) : ($lang === 'en' ? 'No community activity recorded' : 'Активность в сообществах не зафиксирована') ?></h2></div>
            <p><?php if ($madePostsOrComments): ?><?= $lang === 'en' ? 'Thanks for contributing to the MonoTalk community this week.' : 'Спасибо за ваш вклад в сообщество MonoTalk на этой неделе.' ?><?php else: ?><?= $lang === 'en' ? 'Your activity received reactions and replies from the community.' : 'Сообщество отреагировало на ваши публикации или комментарии.' ?><?php endif; ?></p>
        </section>
    <?php else: ?>
        <section class="weekly-empty">
            <span class="portal-card-icon"><?= monoIcon('spark') ?></span>
            <h2><?= $lang === 'en' ? 'A quiet week' : 'Спокойная неделя' ?></h2>
            <p><?= $lang === 'en' ? 'There is no recorded posting, commenting, or liking activity for this week yet.' : 'За эту неделю пока нет записей о публикациях, комментариях или лайках.' ?></p>
            <a href="index.php" class="btn-primary"><?= $lang === 'en' ? 'Browse the feed' : 'Открыть ленту' ?></a>
        </section>
    <?php endif; ?>
</main>
<script src="<?= e(BASE_URL) ?>assets/weekly-recap.js?v=<?= (int)@filemtime(__DIR__ . '/assets/weekly-recap.js') ?>"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>
