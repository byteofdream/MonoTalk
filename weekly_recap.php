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
$periodStart = date(pickLang('d.m', 'M j', 'd.m'), strtotime($recap['start']));
$periodEnd = date(pickLang('d.m.Y', 'M j, Y', 'd.m.Y'), strtotime($recap['end']));
$currentWeek = (new DateTimeImmutable('monday this week'))->format('o-\WW');
$previousWeek = $weekStart->modify('-1 week')->format('o-\WW');
$nextWeek = $weekStart->modify('+1 week')->format('o-\WW');
$hasActivity = !empty($recap['data_available']) && $recap['posts'] + $recap['comments'] + $recap['likes_received'] + $recap['replies_received'] > 0;
$madePostsOrComments = $recap['posts'] + $recap['comments'] > 0;
$pageTitle = pickLang('Итоги недели', 'Weekly Recap', 'Retrospectiva săptămânii');
include __DIR__ . '/includes/header.php';
?>
<main class="container weekly-recap-page">
    <header class="weekly-recap-head">
        <span class="portal-kicker"><?= monoIcon('spark') ?> MonoTalk · <?= e(pickLang('Ваша активность', 'Your activity', 'Activitatea ta')) ?></span>
        <h1><?= e(pickLang('Ваша неделя в MonoTalk', 'Your Week in MonoTalk', 'Săptămâna ta pe MonoTalk')) ?></h1>
        <p><?= e(pickLang('Личная статистика по вашим публикациям, комментариям, ответам и лайкам.', 'A personal summary based on your posts, comments, replies, and likes.', 'Un rezumat personal bazat pe postările, comentariile, răspunsurile și aprecierile tale.')) ?></p>
        <div class="weekly-period"><?= e($periodStart) ?> — <?= e($periodEnd) ?></div>
    </header>
    <nav class="weekly-recap-nav" aria-label="<?= e(pickLang('Недели отчёта', 'Recap weeks', 'Săptămânile din retrospectivă')) ?>">
        <a class="btn-secondary" href="weekly_recap.php?week=<?= e($previousWeek) ?>">← <?= e(pickLang('Предыдущая неделя', 'Previous week', 'Săptămâna anterioară')) ?></a>
        <?php if ($recap['week'] !== $currentWeek): ?><a class="btn-secondary" href="weekly_recap.php?week=<?= e($nextWeek) ?>"><?= e(pickLang('Следующая неделя', 'Next week', 'Săptămâna următoare')) ?> →</a><?php endif; ?>
    </nav>
    <?php if (empty($recap['data_available'])): ?>
        <section class="weekly-empty"><h2><?= e(pickLang('Статистика временно недоступна', 'Statistics are temporarily unavailable', 'Statisticile sunt temporar indisponibile')) ?></h2><p><?= e(pickLang('Не удалось прочитать часть данных активности. Файлы не изменялись.', 'Some activity data could not be read. No files were changed.', 'Unele date de activitate nu au putut fi citite. Fișierele nu au fost modificate.')) ?></p></section>
    <?php elseif ($hasActivity): ?>
        <section class="weekly-stat-grid">
            <?php foreach ([
                ['posts', pickLang('Публикации', 'Posts created', 'Postări create')],
                ['comments', pickLang('Комментарии', 'Comments written', 'Comentarii scrise')],
                ['likes_received', pickLang('Получено лайков', 'Likes received', 'Aprecieri primite')],
                ['replies_received', pickLang('Получено ответов', 'Replies received', 'Răspunsuri primite')],
                ['active_days', pickLang('Дней активности', 'Active days', 'Zile active')],
                ['subreddits', pickLang('Активных сабреддитов', 'Communities active in', 'Comunități active')],
            ] as [$key, $label]): ?>
                <article class="weekly-stat-card"><span class="weekly-stat-label"><?= e($label) ?></span><strong data-count-to="<?= (int)$recap[$key] ?>">0</strong></article>
            <?php endforeach; ?>
        </section>
        <section class="weekly-highlight">
            <div><span class="weekly-stat-label"><?= e(pickLang('Самое активное сообщество', 'Most active community', 'Cea mai activă comunitate')) ?></span><h2><?= $recap['top_subreddit'] !== '' ? 'r/' . e($recap['top_subreddit']) : e(pickLang('Активность в сообществах не зафиксирована', 'No community activity recorded', 'Nu s-a înregistrat activitate în comunități')) ?></h2></div>
            <p><?php if ($madePostsOrComments): ?><?= e(pickLang('Спасибо за ваш вклад в сообщество MonoTalk на этой неделе.', 'Thanks for contributing to the MonoTalk community this week.', 'Mulțumim pentru contribuția ta la comunitatea MonoTalk în această săptămână.')) ?><?php else: ?><?= e(pickLang('Сообщество отреагировало на ваши публикации или комментарии.', 'Your activity received reactions and replies from the community.', 'Activitatea ta a primit reacții și răspunsuri din partea comunității.')) ?><?php endif; ?></p>
        </section>
    <?php else: ?>
        <section class="weekly-empty">
            <span class="portal-card-icon"><?= monoIcon('spark') ?></span>
            <h2><?= e(pickLang('Спокойная неделя', 'A quiet week', 'O săptămână liniștită')) ?></h2>
            <p><?= e(pickLang('За эту неделю пока нет записей о публикациях, комментариях или лайках.', 'There is no recorded posting, commenting, or liking activity for this week yet.', 'Încă nu există activitate înregistrată de postare, comentare sau apreciere pentru această săptămână.')) ?></p>
            <a href="index.php" class="btn-primary"><?= e(pickLang('Открыть ленту', 'Browse the feed', 'Deschide fluxul')) ?></a>
        </section>
    <?php endif; ?>
</main>
<script src="<?= e(BASE_URL) ?>assets/weekly-recap.js?v=<?= (int)@filemtime(__DIR__ . '/assets/weekly-recap.js') ?>"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>
