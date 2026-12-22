    <footer class="footer">
        <p><?= e(t('site_copyright')) ?></p>
    </footer>
<?php
require_once __DIR__ . '/year_review.php';
    $footerScript = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    if (!empty($headerUser) && $footerScript !== 'year_review.php' && isYearReviewAvailable()):
    ?>
    <aside class="year-reminder" id="yearReminder" aria-label="<?= e(t('yr_reminder_aria')) ?>" hidden>
        <button type="button" class="year-reminder-close" id="yearReminderClose" aria-label="<?= e(t('yr_reminder_close')) ?>">&times;</button>
        <span class="year-reminder-icon" aria-hidden="true">🎁</span>
        <div class="year-reminder-copy">
            <h2><?= e(t('yr_reminder_title')) ?></h2>
            <p><?= e(t('yr_reminder_text')) ?></p>
        </div>
        <div class="year-reminder-actions">
            <a class="btn-primary year-reminder-btn" href="<?= e(BASE_URL) ?>year_review.php"><?= e(t('yr_reminder_open')) ?></a>
            <a class="year-reminder-link" href="<?= e(BASE_URL) ?>profile.php"><?= e(t('yr_reminder_profile')) ?></a>
        </div>
    </aside>
    <script src="<?= e(BASE_URL) ?>assets/year-reminder.js"></script>
    <?php endif; ?>
    <script src="<?= e(BASE_URL) ?>assets/trust-system.js"></script>
    <script src="<?= e(BASE_URL) ?>assets/level-system.js"></script>
    <script src="<?= e(BASE_URL) ?>assets/sidebar.js?v=<?= (int)@filemtime(__DIR__ . '/../assets/sidebar.js') ?>"></script>
    <script src="<?= e(BASE_URL) ?>assets/script.js?v=<?= (int)@filemtime(__DIR__ . '/../assets/script.js') ?>"></script>
    <?php if (in_array($footerScript, ['login.php', 'register.php'], true)): ?>
    <script src="<?= e(BASE_URL) ?>assets/monogate.js?v=<?= (int)@filemtime(__DIR__ . '/../assets/monogate.js') ?>"></script>
    <?php endif; ?>
    <script src="<?= e(BASE_URL) ?>assets/motion.js?v=<?= (int)@filemtime(__DIR__ . '/../assets/motion.js') ?>"></script>
    <?php if (in_array($footerScript, ['index.php', 'post.php'], true)): ?>
    <script src="<?= e(BASE_URL) ?>assets/polls.js?v=<?= (int)@filemtime(__DIR__ . '/../assets/polls.js') ?>"></script>
    <?php endif; ?>
    <?php if ($footerScript === 'messages.php'): ?>
    <script src="<?= e(BASE_URL) ?>assets/messages.js"></script>
    <?php endif; ?>
</body>
</html>
