<?php
/**
 * MonoTalk - Админ-панель (только для verified пользователей)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';
require_once __DIR__ . '/includes/social_features.php';

requireAuth();

$lang = getLang();
$currentUser = getCurrentUser();

if (empty($currentUser['verified'])) {
    header('Location: ' . BASE_URL . '403.php');
    exit;
}

$tab = $_GET['tab'] ?? 'stats';
$allowedTabs = ['stats', 'users', 'posts', 'comments', 'subreddits', 'reports', 'logs', 'social'];
if (!in_array($tab, $allowedTabs, true)) $tab = 'stats';

$users = readData('users.json');
$posts = readData('posts.json');
$comments = readData('comments.json');
$subreddits = readData('subreddits.json');
$reports = readData('reports.json');
$openReports = array_filter($reports, fn($r) => ($r['status'] ?? 'open') === 'open');
$logs = readData('moderation_logs.json');
$dailyEntries = readData('daily_content.json');
$dailyEntryKeys = [];
foreach ($dailyEntries as $entry) $dailyEntryKeys[($entry['date'] ?? '') . ':' . ($entry['type'] ?? '')] = true;
foreach (readData('posts.json') as $socialPost) {
    $socialType = (string)($socialPost['social_type'] ?? '');
    $socialDate = (string)($socialPost['social_date'] ?? '');
    $socialKey = $socialDate . ':' . $socialType;
    if (!in_array($socialType, ['discussion', 'question'], true) || isset($dailyEntryKeys[$socialKey])) continue;
    $dailyEntries[] = ['date' => $socialDate, 'type' => $socialType, 'title' => (string)($socialPost['title'] ?? ''), 'prompt' => (string)($socialPost['content'] ?? ''), 'category' => (string)($socialPost['category'] ?? 'discussion'), 'generated' => true];
    $dailyEntryKeys[$socialKey] = true;
}
usort($dailyEntries, static fn($a, $b) => strcmp((string)($a['date'] ?? ''), (string)($b['date'] ?? '')));
$editDate = trim((string)($_GET['edit_date'] ?? ''));
$editType = trim((string)($_GET['edit_type'] ?? ''));
$editDailyEntry = null;
foreach ($dailyEntries as $entry) if (($entry['date'] ?? '') === $editDate && ($entry['type'] ?? '') === $editType) { $editDailyEntry = $entry; break; }
$pageTitle = pickLang('Админ', 'Admin', 'Admin');
$maintOnText = pickLang('Включён — посетители видят страницу техработ', 'Enabled — visitors see the maintenance page', 'Activat — vizitatorii văd pagina de mentenanță');
$maintOffText = pickLang('Выключен — сайт работает как обычно', 'Disabled — the site works as usual', 'Dezactivat — site-ul funcționează normal');
$maintHintText = pickLang(
    'При включении все страницы перенаправляются на maintenance.php. Доступ сохраняют только verified-пользователи. Логин и регистрация остаются открытыми.',
    'When enabled, all pages redirect to maintenance.php. Only verified users keep access. Login and registration stay open.',
    'Când este activat, toate paginile redirecționează către maintenance.php. Doar utilizatorii verificați păstrează accesul. Conectarea și înregistrarea rămân disponibile.'
);
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<main class="container settings-page">
    <h1><?= e(pickLang('Админ-панель', 'Admin Panel', 'Panou de administrare')) ?></h1>

    <div class="settings-tabs">
        <a href="admin.php?tab=stats" class="settings-tab <?= $tab === 'stats' ? 'active' : '' ?>">📊 <?= e(pickLang('Статистика', 'Stats', 'Statistici')) ?></a>
        <a href="admin.php?tab=users" class="settings-tab <?= $tab === 'users' ? 'active' : '' ?>">👥 <?= e(pickLang('Юзеры', 'Users', 'Utilizatori')) ?></a>
        <a href="admin.php?tab=posts" class="settings-tab <?= $tab === 'posts' ? 'active' : '' ?>">📝 <?= e(pickLang('Посты', 'Posts', 'Postări')) ?></a>
        <a href="admin.php?tab=comments" class="settings-tab <?= $tab === 'comments' ? 'active' : '' ?>">💬 <?= e(pickLang('Комменты', 'Comments', 'Comentarii')) ?></a>
        <a href="admin.php?tab=subreddits" class="settings-tab <?= $tab === 'subreddits' ? 'active' : '' ?>">📂 <?= e(pickLang('Сабы', 'Subs', 'Subreddit-uri')) ?></a>
        <a href="admin.php?tab=reports" class="settings-tab <?= $tab === 'reports' ? 'active' : '' ?>">🚩 <?= e(pickLang('Жалобы', 'Reports', 'Raportări')) ?><?= count($openReports) > 0 ? ' (' . count($openReports) . ')' : '' ?></a>
        <a href="admin.php?tab=logs" class="settings-tab <?= $tab === 'logs' ? 'active' : '' ?>">📋 <?= e(pickLang('Логи', 'Logs', 'Jurnale')) ?></a>
        <a href="admin.php?tab=social" class="settings-tab <?= $tab === 'social' ? 'active' : '' ?>">✦ <?= e(pickLang('Ежедневные темы', 'Daily topics', 'Subiecte zilnice')) ?></a>
    </div>

    <?php if ($tab === 'stats'): ?>
        <div class="settings-content">
            <section class="settings-section">
                <h2><?= e(pickLang('Статистика', 'Stats', 'Statistici')) ?></h2>
                <p>👥 <?= e(pickLang('Пользователей', 'Пользователей', 'Utilizatori')) ?>: <strong><?= count($users) ?></strong></p>
                <p>📝 <?= e(pickLang('Постов', 'Постов', 'Postări')) ?>: <strong><?= count($posts) ?></strong></p>
                <p>💬 <?= e(pickLang('Комментариев', 'Комментариев', 'Comentarii')) ?>: <strong><?= count($comments) ?></strong></p>
                <p>📂 <?= e(pickLang('Сабреддитов', 'Сабреддитов', 'Subreddit-uri')) ?>: <strong><?= count($subreddits) ?></strong></p>
                <p>🚫 <?= e(pickLang('Забанено', 'Забанено', 'Banați')) ?>: <strong><?= count(array_filter($users, fn($u) => ($u['status'] ?? 'active') === 'banned')) ?></strong></p>
                <p>✔ <?= e(pickLang('С галочкой', 'С галочкой', 'Cu bifă')) ?>: <strong><?= count(array_filter($users, fn($u) => !empty($u['verified']))) ?></strong></p>
            </section>

            <section class="settings-section">
                <h2>🔧 <?= e(pickLang('Режим техработ', 'Maintenance mode', 'Modul de mentenanță')) ?></h2>
                <div class="maintenance-toggle-row">
                    <label class="switch">
                        <input type="checkbox" id="maintenanceToggle" <?= isMaintenanceEnabled() ? 'checked' : '' ?>>
                        <span class="slider"></span>
                    </label>
                    <div class="maintenance-toggle-info">
                        <strong id="maintenanceStatusLabel"
                                data-on-text="<?= e($maintOnText) ?>"
                                data-off-text="<?= e($maintOffText) ?>">
                            <?= isMaintenanceEnabled() ? e($maintOnText) : e($maintOffText) ?>
                        </strong>
                        <div class="maintenance-toggle-hint">
                            <?= e($maintHintText) ?>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    <?php endif; ?>

    <?php if ($tab === 'users'): ?>
        <section class="settings-section">
            <h2><?= e(pickLang('Пользователи', 'Пользователи', 'Utilizatori')) ?></h2>
            <input type="text" id="adminUserSearch" class="sidebar-search-input" placeholder="<?= e(pickLang('🔍 Поиск по нику...', '🔍 Поиск по нику...', '🔍 Caută după nume de utilizator...')) ?>" style="max-width: 320px;">
            <div style="display: flex; flex-direction: column; gap: 0.75rem;" id="adminUserList">
                <?php foreach ($users as $u): ?>
                    <div class="sidebar-card admin-user-card" data-username="<?= e(mb_strtolower($u['username'])) ?>" style="margin-bottom: 0; display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
                        <div>
                            <strong>u/<?= e($u['username']) ?></strong>
                            <?= !empty($u['verified']) ? verifiedBadge() : '' ?>
                            <?= ($u['status'] ?? 'active') === 'banned' ? ' <span style="color:var(--red)">[BAN]</span>' : '' ?>
                            <div style="color: var(--text-muted); font-size: 0.85rem;">
                                <?= e($u['email'] ?? '') ?> · <?= e(pickLang('role', 'role', 'rol')) ?>: <?= e($u['role'] ?? 'user') ?> · <?= e($u['created_at'] ?? '') ?>
                            </div>
                        </div>
                        <div style="display: flex; gap: 0.4rem; flex-wrap: wrap;">
                            <a href="api/admin_toggle.php?tab=users&id=<?= (int)$u['id'] ?>&action=verify&redirect=<?= urlencode('/admin.php?tab=users') ?>" class="btn-secondary" style="padding: 0.3rem 0.6rem;"><?= !empty($u['verified']) ? e(pickLang('✖ галка', '✖ галка', '✖ debifează')) : e(pickLang('✔ галка', '✔ галка', '✔ bifează')) ?></a>
                            <a href="api/admin_toggle.php?tab=users&id=<?= (int)$u['id'] ?>&action=ban&redirect=<?= urlencode('/admin.php?tab=users') ?>" class="btn-secondary" style="padding: 0.3rem 0.6rem;"><?= ($u['status'] ?? 'active') === 'banned' ? e(pickLang('Разбан', 'Разбан', 'Deblochează')) : e(pickLang('Бан', 'Бан', 'Blochează')) ?></a>
                            <a href="api/admin_toggle.php?tab=users&id=<?= (int)$u['id'] ?>&action=role&redirect=<?= urlencode('/admin.php?tab=users') ?>" class="btn-secondary" style="padding: 0.3rem 0.6rem;"><?= e(pickLang('Role', 'Role', 'Rol')) ?>: <?= e($u['role'] ?? 'user') ?></a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($tab === 'posts'): ?>
        <section class="settings-section">
            <h2><?= e(pickLang('Посты', 'Посты', 'Postări')) ?></h2>
            <input type="text" id="adminPostSearch" class="sidebar-search-input" placeholder="<?= e(pickLang('🔍 Поиск по постам...', '🔍 Поиск по постам...', '🔍 Caută printre postări...')) ?>" style="max-width: 320px;">
            <div style="display: flex; flex-direction: column; gap: 0.75rem;" id="adminPostList">
                <?php foreach ($posts as $p): ?>
                    <div class="sidebar-card admin-post-card" data-search="<?= e(mb_strtolower(($p['title'] ?? '') . ' ' . ($p['author_name'] ?? ''))) ?>" style="margin-bottom: 0; display: flex; justify-content: space-between; align-items: center; gap: 1rem;">
                        <div>
                            <a href="post.php?id=<?= (int)$p['id'] ?>"><strong><?= e($p['title'] ?? '') ?></strong></a>
                            <div style="color: var(--text-muted); font-size: 0.85rem;">u/<?= e($p['author_name'] ?? '') ?> · ❤ <?= (int)($p['likes'] ?? 0) ?> · 👁 <?= (int)($p['views'] ?? 0) ?> · <?= e($p['created_at'] ?? '') ?></div>
                        </div>
                        <a href="api/admin_toggle.php?tab=posts&id=<?= (int)$p['id'] ?>&action=delete_post&redirect=<?= urlencode('/admin.php?tab=posts') ?>" class="btn-secondary" style="padding: 0.3rem 0.6rem; color: var(--red);" onclick="return confirm('<?= e(pickLang('Удалить пост?', 'Удалить пост?', 'Ștergi postarea?')) ?>')"><?= e(pickLang('Удалить', 'Удалить', 'Șterge')) ?></a>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($posts)): ?><p class="empty-state"><?= e(pickLang('Постов нет', 'Постов нет', 'Nu există postări')) ?></p><?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($tab === 'comments'): ?>
        <section class="settings-section">
            <h2><?= e(pickLang('Комментарии', 'Комментарии', 'Comentarii')) ?></h2>
            <input type="text" id="adminCommentSearch" class="sidebar-search-input" placeholder="<?= e(pickLang('🔍 Поиск по комментариям...', '🔍 Поиск по комментариям...', '🔍 Caută printre comentarii...')) ?>" style="max-width: 320px;">
            <div style="display: flex; flex-direction: column; gap: 0.75rem;" id="adminCommentList">
                <?php foreach ($comments as $c): ?>
                    <div class="sidebar-card admin-comment-card" data-search="<?= e(mb_strtolower(($c['content'] ?? '') . ' ' . ($c['author_name'] ?? ''))) ?>" style="margin-bottom: 0; display: flex; justify-content: space-between; align-items: center; gap: 1rem;">
                        <div>
                            <strong>u/<?= e($c['author_name'] ?? '') ?></strong>
                            <div style="color: var(--text-muted); font-size: 0.85rem;"><?= e(mb_substr($c['content'] ?? '', 0, 80)) ?>…</div>
                        </div>
                        <a href="api/admin_toggle.php?tab=comments&id=<?= (int)$c['id'] ?>&action=delete_comment&redirect=<?= urlencode('/admin.php?tab=comments') ?>" class="btn-secondary" style="padding: 0.3rem 0.6rem; color: var(--red);" onclick="return confirm('<?= e(pickLang('Удалить комментарий?', 'Удалить комментарий?', 'Ștergi comentariul?')) ?>')"><?= e(pickLang('Удалить', 'Удалить', 'Șterge')) ?></a>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($comments)): ?><p class="empty-state"><?= e(pickLang('Комментариев нет', 'Комментариев нет', 'Nu există comentarii')) ?></p><?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($tab === 'subreddits'): ?>
        <section class="settings-section">
            <h2><?= e(pickLang('Сабреддиты', 'Сабреддиты', 'Subreddit-uri')) ?></h2>
            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                <?php foreach ($subreddits as $s): ?>
                    <div class="sidebar-card" style="margin-bottom: 0; display: flex; justify-content: space-between; align-items: center; gap: 1rem;">
                        <div>
                            <strong><?= e($s['emoji'] ?? '') ?> r/<?= e($s['name'] ?? '') ?></strong>
                            <div style="color: var(--text-muted); font-size: 0.85rem;"><?= (int)($s['subscribers_count'] ?? 0) ?> <?= e(pickLang('подписчиков', 'подписчиков', ((int)($s['subscribers_count'] ?? 0) === 1 ? 'abonat' : 'abonați'))) ?></div>
                        </div>
                        <a href="api/admin_toggle.php?tab=subreddits&id=<?= e($s['id']) ?>&action=delete_subreddit&redirect=<?= urlencode('/admin.php?tab=subreddits') ?>" class="btn-secondary" style="padding: 0.3rem 0.6rem; color: var(--red);" onclick="return confirm('<?= e(pickLang('Удалить сабреддит?', 'Удалить сабреддит?', 'Ștergi subredditul?')) ?>')"><?= e(pickLang('Удалить', 'Удалить', 'Șterge')) ?></a>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($tab === 'reports'): ?>
        <section class="settings-section">
            <h2>🚩 <?= $lang === 'en' ? 'Reports' : 'Жалобы' ?></h2>
            <?php if (empty($reports)): ?>
                <p class="empty-state"><?= $lang === 'en' ? 'No reports yet.' : 'Жалоб пока нет.' ?></p>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                    <?php foreach (array_reverse($reports) as $r): ?>
                        <?php $isOpen = ($r['status'] ?? 'open') === 'open'; ?>
                        <div class="sidebar-card" style="margin-bottom: 0; opacity: <?= $isOpen ? '1' : '0.6' ?>;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap;">
                                <div style="min-width: 0;">
                                    <strong>
                                        <?= ($r['target_type'] ?? '') === 'post' ? '📝 ' . ($lang === 'en' ? 'Post' : 'Пост') : '💬 ' . ($lang === 'en' ? 'Comment' : 'Комментарий') ?>
                                        #<?= (int)($r['target_id'] ?? 0) ?>
                                    </strong>
                                    <?= $isOpen
                                        ? ' <span style="color: var(--red); font-size: 0.8rem;">[' . ($lang === 'en' ? 'OPEN' : 'ОТКРЫТА') . ']</span>'
                                        : ' <span style="color: var(--text-muted); font-size: 0.8rem;">[' . ($lang === 'en' ? 'RESOLVED' : 'ЗАКРЫТА') . ']</span>' ?>
                                    <div style="color: var(--text-muted); font-size: 0.85rem; margin-top: 0.25rem;">
                                        <?= $lang === 'en' ? 'Reason' : 'Причина' ?>: <?= e($r['reason'] ?? '') ?>
                                    </div>
                                    <div style="color: var(--text-muted); font-size: 0.85rem;">
                                        <?= $lang === 'en' ? 'Reporter' : 'Жалобщик' ?>: u/<?= e($r['reporter_name'] ?? '') ?> ·
                                        <?= $lang === 'en' ? 'Author' : 'Автор' ?>: u/<?= e($r['author_name'] ?? '') ?> ·
                                        <?= e($r['created_at'] ?? '') ?>
                                        <?php if (!empty($r['post_id'])): ?>
                                            · <a href="post.php?id=<?= (int)$r['post_id'] ?>" target="_blank"><?= $lang === 'en' ? 'Open' : 'Открыть' ?></a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php if ($isOpen): ?>
                                <div style="display: flex; gap: 0.4rem; flex-wrap: wrap;">
                                    <?php if (($r['target_type'] ?? '') === 'post'): ?>
                                        <a href="api/admin_toggle.php?id=<?= (int)($r['id'] ?? 0) ?>&action=report_delete_post&redirect=<?= urlencode('/admin.php?tab=reports') ?>" class="btn-secondary" style="padding: 0.3rem 0.6rem; color: var(--red);" onclick="return confirm('<?= $lang === 'en' ? 'Delete the post?' : 'Удалить пост?' ?>')"><?= $lang === 'en' ? 'Delete post' : 'Удалить пост' ?></a>
                                    <?php else: ?>
                                        <a href="api/admin_toggle.php?id=<?= (int)($r['id'] ?? 0) ?>&action=report_delete_comment&redirect=<?= urlencode('/admin.php?tab=reports') ?>" class="btn-secondary" style="padding: 0.3rem 0.6rem; color: var(--red);" onclick="return confirm('<?= $lang === 'en' ? 'Delete the comment?' : 'Удалить комментарий?' ?>')"><?= $lang === 'en' ? 'Delete comment' : 'Удалить коммент.' ?></a>
                                    <?php endif; ?>
                                    <a href="api/admin_toggle.php?id=<?= (int)($r['id'] ?? 0) ?>&action=report_strike&redirect=<?= urlencode('/admin.php?tab=reports') ?>" class="btn-secondary" style="padding: 0.3rem 0.6rem;" onclick="return confirm('<?= $lang === 'en' ? 'Give author a strike?' : 'Выдать автору страйк?' ?>')"><?= $lang === 'en' ? 'Strike' : 'Страйк' ?></a>
                                    <a href="api/admin_toggle.php?id=<?= (int)($r['id'] ?? 0) ?>&action=report_resolve&redirect=<?= urlencode('/admin.php?tab=reports') ?>" class="btn-secondary" style="padding: 0.3rem 0.6rem;"><?= $lang === 'en' ? 'Dismiss' : 'Отклонить' ?></a>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if ($tab === 'social'): ?>
        <section class="settings-section admin-social-section">
            <h2><?= $lang === 'en' ? 'Daily Discussion and Question of the Day' : 'Ежедневное обсуждение и вопрос дня' ?></h2>
            <p class="category-help"><?= $lang === 'en' ? 'Create or schedule a topic. Daily threads use MonoTalk’s existing post and comment system.' : 'Создавайте темы заранее или редактируйте их. Обсуждения используют существующую систему публикаций и комментариев MonoTalk.' ?></p>
            <form id="adminSocialForm" class="admin-social-form" data-endpoint="<?= e(BASE_URL) ?>api/admin_daily_content.php">
                <input type="hidden" name="_csrf" value="<?= e(csrfToken()) ?>">
                <div class="admin-social-grid">
                    <div class="form-group"><label for="socialDate"><?= $lang === 'en' ? 'Date' : 'Дата' ?></label><input id="socialDate" type="date" name="date" required value="<?= e($editDailyEntry['date'] ?? date('Y-m-d')) ?>"></div>
                    <div class="form-group"><label for="socialType"><?= $lang === 'en' ? 'Topic type' : 'Тип темы' ?></label><select id="socialType" name="type"><option value="discussion" <?= ($editDailyEntry['type'] ?? $editType) === 'discussion' ? 'selected' : '' ?>><?= $lang === 'en' ? 'Daily Discussion' : 'Ежедневное обсуждение' ?></option><option value="question" <?= ($editDailyEntry['type'] ?? $editType) === 'question' ? 'selected' : '' ?>><?= $lang === 'en' ? 'Question of the Day' : 'Вопрос дня' ?></option></select></div>
                    <div class="form-group"><label for="socialCategory"><?= $lang === 'en' ? 'Subreddit' : 'Сабреддит' ?></label><select id="socialCategory" name="category" required><?php foreach ($subreddits as $sub): ?><option value="<?= e($sub['id']) ?>" <?= ($editDailyEntry['category'] ?? 'discussion') === $sub['id'] ? 'selected' : '' ?>><?= e($sub['emoji'] ?? '') ?> <?= e(catName($sub, $lang)) ?></option><?php endforeach; ?></select></div>
                </div>
                <div class="form-group"><label for="socialTitle"><?= $lang === 'en' ? 'Title' : 'Заголовок' ?></label><input id="socialTitle" type="text" name="title" minlength="3" maxlength="160" required value="<?= e($editDailyEntry['title'] ?? '') ?>"></div>
                <div class="form-group"><label for="socialPrompt"><?= $lang === 'en' ? 'Discussion prompt' : 'Текст темы' ?></label><textarea id="socialPrompt" name="prompt" minlength="5" maxlength="2000" rows="4" required><?= e($editDailyEntry['prompt'] ?? '') ?></textarea></div>
                <button type="submit" class="btn-primary" id="socialSaveButton"><?= $editDailyEntry ? ($lang === 'en' ? 'Save changes' : 'Сохранить изменения') : ($lang === 'en' ? 'Save topic' : 'Сохранить тему') ?></button>
                <?php if ($editDailyEntry): ?><a class="btn-secondary" href="admin.php?tab=social"><?= $lang === 'en' ? 'Create another' : 'Создать другую' ?></a><?php endif; ?>
                <p class="admin-social-status" id="socialAdminStatus" role="status" hidden></p>
            </form>
        </section>
        <section class="settings-section">
            <h2><?= $lang === 'en' ? 'Scheduled topics and archive' : 'Расписание и архив' ?></h2>
            <?php if (!$dailyEntries): ?><p class="empty-state"><?= $lang === 'en' ? 'No custom topics scheduled. Automatic daily topics will continue to appear.' : 'Пользовательских тем пока нет. Ежедневные темы создаются автоматически.' ?></p><?php else: ?>
                <div class="admin-social-list">
                    <?php foreach (array_reverse($dailyEntries) as $entry): ?>
                        <article class="admin-social-item">
                            <div><span class="daily-topic-badge"><?= ($entry['type'] ?? '') === 'question' ? ($lang === 'en' ? 'QUESTION' : 'ВОПРОС') : ($lang === 'en' ? 'DISCUSSION' : 'ОБСУЖДЕНИЕ') ?></span><strong><?= e($entry['date'] ?? '') ?> · <?= e($entry['title'] ?? '') ?></strong><p><?= e(mb_substr((string)($entry['prompt'] ?? ''), 0, 140)) ?></p></div>
                            <div class="admin-social-actions"><a class="btn-secondary" href="admin.php?tab=social&amp;edit_date=<?= e(urlencode($entry['date'] ?? '')) ?>&amp;edit_type=<?= e(urlencode($entry['type'] ?? '')) ?>"><?= $lang === 'en' ? 'Edit' : 'Изменить' ?></a><?php if (($entry['date'] ?? '') > date('Y-m-d')): ?><button type="button" class="btn-secondary" data-delete-daily data-date="<?= e($entry['date']) ?>" data-type="<?= e($entry['type']) ?>"><?= $lang === 'en' ? 'Remove' : 'Удалить' ?></button><?php endif; ?></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <a href="daily.php" class="daily-archive-link"><?= $lang === 'en' ? 'Open public archive' : 'Открыть публичный архив' ?> →</a>
        </section>
    <?php endif; ?>

    <?php if ($tab === 'logs'): ?>
        <section class="settings-section">
            <h2>Логи модерации</h2>
            <?php if (empty($logs)): ?>
                <p class="empty-state">Логов пока нет.</p>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                    <?php foreach (array_reverse($logs) as $log): ?>
                        <div class="sidebar-card" style="margin-bottom: 0; font-size: 0.9rem;">
                            <strong><?= e($log['action'] ?? '') ?></strong> · <?= e($log['target'] ?? '') ?> · <?= e($log['created_at'] ?? '') ?>
                            <?php if (!empty($log['reason'])): ?><div style="color: var(--text-muted);"><?= e($log['reason']) ?></div><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>

<script>
(function() {
    function bindSearch(inputId, cardSelector, attr) {
        var input = document.getElementById(inputId);
        if (!input) return;
        input.addEventListener('input', function() {
            var q = this.value.toLowerCase().trim();
            document.querySelectorAll(cardSelector).forEach(function(card) {
                var text = (card.getAttribute(attr) || '');
                card.style.display = (q === '' || text.includes(q)) ? '' : 'none';
            });
        });
    }
    bindSearch('adminUserSearch', '.admin-user-card', 'data-username');
    bindSearch('adminPostSearch', '.admin-post-card', 'data-search');
    bindSearch('adminCommentSearch', '.admin-comment-card', 'data-search');
})();

// Переключатель режима обслуживания
(function() {
    var toggle = document.getElementById('maintenanceToggle');
    if (!toggle) return;
    var label = document.getElementById('maintenanceStatusLabel');
    var busy = false;

    toggle.addEventListener('change', async function() {
        if (busy) return;
        busy = true;
        var want = toggle.checked;
        try {
            var res = await fetch('api/set_maintenance.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ enabled: want })
            });
            var json = await res.json();
            if (json.success) {
                toggle.checked = !!json.enabled;
                if (label) {
                    label.textContent = json.enabled
                        ? (label.dataset.onText || '')
                        : (label.dataset.offText || '');
                }
            } else {
                toggle.checked = !want;
                alert(json.error || 'Ошибка');
            }
        } catch (e) {
            toggle.checked = !want;
            alert('Ошибка сети');
        }
        busy = false;
    });
})();
</script>

<?php if ($tab === 'social'): ?><script src="<?= e(BASE_URL) ?>assets/admin-social.js?v=<?= (int)@filemtime(__DIR__ . '/assets/admin-social.js') ?>"></script><?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
