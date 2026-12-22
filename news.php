<?php
/**
 * MonoTalk - Новости форума
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/lang.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$lang = getLang();
$news = readData('news.json');
$pageTitle = pickLang('Новости', 'News', 'Știri');
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<main class="container news-page">
    <h1><?= e(pickLang('Новости форума', 'Forum News', 'Știrile forumului')) ?></h1>
    <p class="news-intro"><?= e(pickLang('Свежие обновления и анонсы MonoTalk.', 'Latest updates and announcements about MonoTalk.', 'Ultimele actualizări și anunțuri despre MonoTalk.')) ?></p>

    <div class="news-list">
        <?php foreach (array_reverse($news) as $item): ?>
            <?php
            if ($lang === 'ro') {
                $newsTitle = $item['title_ro'] ?? $item['title_en'] ?? $item['title_ru'] ?? '';
                $newsContent = $item['content_ro'] ?? $item['content_en'] ?? $item['content_ru'] ?? '';
            } elseif ($lang === 'en') {
                $newsTitle = $item['title_en'] ?? $item['title_ru'];
                $newsContent = $item['content_en'] ?? $item['content_ru'];
            } else {
                $newsTitle = $item['title_ru'] ?? '';
                $newsContent = $item['content_ru'] ?? '';
            }
            ?>
            <article class="news-card">
                <time class="news-date" datetime="<?= e($item['date'] ?? '') ?>"><?= e(date('d.m.Y', strtotime($item['date'] ?? 'now'))) ?></time>
                <h2><?= e($newsTitle) ?></h2>
                <p><?= nl2br(e($newsContent)) ?></p>
            </article>
        <?php endforeach; ?>
    </div>

    <?php if (empty($news)): ?>
        <p class="empty-state"><?= e(pickLang('Пока нет новостей.', 'No news yet.', 'Încă nu există știri.')) ?></p>
    <?php endif; ?>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
