<?php
/**
 * MonoTalk — Политика конфиденциальности.
 * Описание наблюдаемых практик проекта; перед публикацией проверьте TODO-комментарии.
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';

$pageTitle = t('privacy_title');
$updatedAt = t('doc_updated_date');
include __DIR__ . '/includes/header.php';
?>
<main class="terms-page privacy-page">
    <header class="terms-hero">
        <span class="terms-kicker"><?= e(t('doc_kicker')) ?></span>
        <h1><?= e(t('privacy_title')) ?></h1>
        <p><?= e(t('privacy_hero_intro')) ?></p>
        <p class="terms-updated"><?= e(t('doc_updated_label')) ?> <time datetime="2026-12-22"><?= e($updatedAt) ?></time></p>
    </header>

    <aside class="privacy-notice" role="note">
        <strong><?= e(t('privacy_notice_title')) ?></strong>
        <p><?= e(t('privacy_notice_text')) ?></p>
    </aside>

    <div class="terms-layout">
        <nav class="terms-toc" aria-label="<?= e(t('doc_toc_aria')) ?>">
            <h2><?= e(t('doc_toc_heading')) ?></h2>
            <ol>
                <li><a href="#general"><?= e(t('privacy_nav_general')) ?></a></li>
                <li><a href="#data"><?= e(t('privacy_nav_data')) ?></a></li>
                <li><a href="#registration"><?= e(t('privacy_nav_registration')) ?></a></li>
                <li><a href="#content"><?= e(t('privacy_nav_content')) ?></a></li>
                <li><a href="#technical"><?= e(t('privacy_nav_technical')) ?></a></li>
                <li><a href="#cookies"><?= e(t('privacy_nav_cookies')) ?></a></li>
                <li><a href="#monogate"><?= e(t('privacy_nav_monogate')) ?></a></li>
                <li><a href="#retention"><?= e(t('privacy_nav_retention')) ?></a></li>
                <li><a href="#sharing"><?= e(t('privacy_nav_sharing')) ?></a></li>
                <li><a href="#security"><?= e(t('privacy_nav_security')) ?></a></li>
                <li><a href="#rights"><?= e(t('privacy_nav_rights')) ?></a></li>
                <li><a href="#minors"><?= e(t('privacy_nav_minors')) ?></a></li>
                <li><a href="#changes"><?= e(t('privacy_nav_changes')) ?></a></li>
                <li><a href="#contact"><?= e(t('privacy_nav_contact')) ?></a></li>
            </ol>
        </nav>

        <article class="terms-document">
            <section id="general"><h2><?= e(t('privacy_s1_title')) ?></h2>
                <p><?= e(t('privacy_s1_p1')) ?></p>
                <p><?= e(t('privacy_s1_p2')) ?></p>
            </section>
            <section id="data"><h2><?= e(t('privacy_s2_title')) ?></h2>
                <p><?= e(t('privacy_s2_p1')) ?></p>
                <ul>
                    <li><strong><?= e(t('privacy_s2_li1_label')) ?></strong> <?= e(t('privacy_s2_li1')) ?></li>
                    <li><strong><?= e(t('privacy_s2_li2_label')) ?></strong> <?= e(t('privacy_s2_li2')) ?></li>
                    <li><strong><?= e(t('privacy_s2_li3_label')) ?></strong> <?= e(t('privacy_s2_li3')) ?></li>
                    <li><strong><?= e(t('privacy_s2_li4_label')) ?></strong> <?= e(t('privacy_s2_li4')) ?></li>
                    <li><strong><?= e(t('privacy_s2_li5_label')) ?></strong> <?= e(t('privacy_s2_li5')) ?></li>
                </ul>
                <p><?= e(t('privacy_s2_p2')) ?></p>
            </section>
            <section id="registration"><h2><?= e(t('privacy_s3_title')) ?></h2>
                <p><?= e(t('privacy_s3_p1')) ?></p>
                <p><?= e(t('privacy_s3_p2')) ?></p>
            </section>
            <section id="content"><h2><?= e(t('privacy_s4_title')) ?></h2>
                <p><?= e(t('privacy_s4_p1')) ?></p>
                <p><?= e(t('privacy_s4_p2')) ?></p>
                <p><?= e(t('privacy_s4_p3')) ?></p>
            </section>
            <section id="technical"><h2><?= e(t('privacy_s5_title')) ?></h2>
                <p><?= e(t('privacy_s5_p1')) ?></p>
                <p><?= e(t('privacy_s5_p2_before')) ?><strong><?= e(t('doc_todo_label')) ?></strong><?= e(t('privacy_s5_p2_after')) ?></p>
                <p><?= e(t('privacy_s5_p3')) ?></p>
            </section>
            <section id="cookies"><h2><?= e(t('privacy_s6_title')) ?></h2>
                <p><?= e(t('privacy_s6_p1')) ?></p>
                <ul>
                    <li><?= e(t('privacy_s6_li1')) ?></li>
                    <li><?= e(t('privacy_s6_li2')) ?></li>
                    <li><?= e(t('privacy_s6_li3_before')) ?><code>monogate_pass</code><?= e(t('privacy_s6_li3_after')) ?></li>
                </ul>
                <p><?= e(t('privacy_s6_p2')) ?></p>
                <p><?= e(t('privacy_s6_p3')) ?></p>
            </section>
            <section id="monogate"><h2><?= e(t('privacy_s7_title')) ?></h2>
                <p><?= e(t('privacy_s7_p1')) ?></p>
                <p><?= e(t('privacy_s7_p2')) ?></p>
            </section>
            <section id="retention"><h2><?= e(t('privacy_s8_title')) ?></h2>
                <p><?= e(t('privacy_s8_p1')) ?></p>
                <p><?= e(t('privacy_s8_p2_before')) ?><strong><?= e(t('doc_todo_label')) ?></strong><?= e(t('privacy_s8_p2_after')) ?></p>
            </section>
            <section id="sharing"><h2><?= e(t('privacy_s9_title')) ?></h2>
                <p><?= e(t('privacy_s9_p1')) ?></p>
                <p><?= e(t('privacy_s9_p2')) ?></p>
            </section>
            <section id="security"><h2><?= e(t('privacy_s10_title')) ?></h2>
                <p><?= e(t('privacy_s10_p1')) ?></p>
                <p><?= e(t('privacy_s10_p2')) ?></p>
            </section>
            <section id="rights"><h2><?= e(t('privacy_s11_title')) ?></h2>
                <p><?= e(t('privacy_s11_p1')) ?></p>
                <p><?= e(t('privacy_s11_p2')) ?></p>
            </section>
            <section id="minors"><h2><?= e(t('privacy_s12_title')) ?></h2>
                <p><?= e(t('privacy_s12_p1')) ?></p>
                <p><?= e(t('privacy_s12_p2')) ?></p>
            </section>
            <section id="changes"><h2><?= e(t('privacy_s13_title')) ?></h2>
                <p><?= e(t('privacy_s13_p1')) ?></p>
            </section>
            <section id="contact"><h2><?= e(t('privacy_s14_title')) ?></h2>
                <p><?= e(t('privacy_s14_p1')) ?></p>
            </section>
            <p class="privacy-related"><?= e(t('privacy_related_label')) ?> <a href="terms.php"><?= e(t('terms_title')) ?></a> <?= e(t('privacy_related_and')) ?> <a href="copyright.php"><?= e(t('copyright_link_label')) ?></a>.</p>
        </article>
    </div>
</main>
<style>
    html { scroll-behavior: smooth; }
    .terms-page { --terms-border: var(--border, #e5e7eb); --terms-muted: var(--text-muted, #6b7280); max-width: 1120px; margin: 0 auto; padding: 48px 24px 64px; }
    .terms-hero { max-width: 760px; padding: 12px 0 34px; }
    .terms-kicker { color: var(--accent, #5865f2); font-size: .76rem; font-weight: 700; letter-spacing: .09em; text-transform: uppercase; }
    .terms-hero h1 { margin: 12px 0; font-size: clamp(2rem, 5vw, 3.15rem); line-height: 1.15; letter-spacing: -.045em; }
    .terms-hero > p { max-width: 680px; color: var(--terms-muted); line-height: 1.75; }
    .terms-hero .terms-updated { margin-top: 22px; font-size: .86rem; }
    .privacy-notice { max-width: 1041px; margin: 0 0 34px; padding: 18px 20px; border: 1px solid var(--terms-border); border-left: 3px solid var(--accent, #5865f2); border-radius: 12px; background: var(--card-bg, transparent); }
    .privacy-notice strong { display: block; margin-bottom: 5px; font-size: .9rem; }
    .privacy-notice p { margin: 0; color: var(--terms-muted); font-size: .88rem; line-height: 1.7; }
    .terms-layout { display: grid; grid-template-columns: 245px minmax(0, 720px); gap: clamp(28px, 6vw, 76px); align-items: start; }
    .terms-toc { position: sticky; top: 24px; padding: 20px; border: 1px solid var(--terms-border); border-radius: 14px; background: var(--card-bg, transparent); }
    .terms-toc h2 { margin: 0 0 12px; font-size: .95rem; }
    .terms-toc ol { display: grid; gap: 3px; margin: 0; padding-left: 20px; color: var(--terms-muted); font-size: .8rem; line-height: 1.5; }
    .terms-toc a { color: inherit; text-decoration: none; }
    .terms-toc a:hover, .terms-toc a:focus-visible { color: var(--accent, #5865f2); text-decoration: underline; }
    .terms-document { min-width: 0; }
    .terms-document section { scroll-margin-top: 24px; padding: 0 0 25px; margin: 0 0 25px; border-bottom: 1px solid var(--terms-border); }
    .terms-document h2 { margin: 0 0 12px; font-size: 1.25rem; line-height: 1.4; }
    .terms-document p, .terms-document li { color: var(--terms-muted); font-size: .94rem; line-height: 1.85; }
    .terms-document p { margin: 0 0 12px; }
    .terms-document ul { padding-left: 23px; }
    .terms-document strong { color: var(--text, inherit); }
    .terms-document a { color: var(--accent, #5865f2); text-decoration: none; }
    .terms-document a:hover { text-decoration: underline; }
    .terms-document code { padding: .1em .35em; border-radius: 4px; background: var(--bg, #f4f4f4); font-size: .9em; }
    .privacy-related { padding-top: 8px; font-weight: 600; }
    @media (max-width: 760px) { .terms-page { padding: 30px 16px 44px; } .terms-layout { grid-template-columns: 1fr; gap: 28px; } .terms-toc { position: static; } .terms-toc ol { grid-template-columns: 1fr 1fr; column-gap: 18px; } .terms-document h2 { font-size: 1.15rem; } }
    @media (max-width: 440px) { .terms-toc ol { grid-template-columns: 1fr; } }
    @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }
</style>
<script>
    document.querySelectorAll('.terms-toc a[href^="#"]').forEach(function (link) {
        link.addEventListener('click', function (event) {
            var target = document.querySelector(link.getAttribute('href'));
            if (!target) return;
            event.preventDefault();
            target.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
            history.replaceState(null, '', link.getAttribute('href'));
        });
    });
    document.addEventListener('click', function (event) {
        var target = event.target;
        var link = target && target.closest ? target.closest('a[href*="set_language.php"]') : null;
        if (!link || !window.location.hash) return;
        try {
            var url = new URL(link.getAttribute('href'), window.location.origin);
            var redirect = url.searchParams.get('redirect') || '';
            if (redirect.indexOf('#') === -1) {
                url.searchParams.set('redirect', redirect + window.location.hash);
                link.setAttribute('href', url.pathname + url.search);
            }
        } catch (e) {}
    });
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
