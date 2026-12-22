<?php
/**
 * MonoTalk — Пользовательское соглашение.
 * Информационный текст; не является юридическим заключением.
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';

$pageTitle = t('terms_title');
$updatedAt = t('doc_updated_date');
include __DIR__ . '/includes/header.php';
?>
<main class="terms-page">
    <header class="terms-hero">
        <span class="terms-kicker"><?= e(t('doc_kicker')) ?></span>
        <h1><?= e(t('terms_title')) ?></h1>
        <p><?= e(t('terms_hero_intro')) ?></p>
        <p class="terms-updated"><?= e(t('doc_updated_label')) ?> <time datetime="2026-12-22"><?= e($updatedAt) ?></time></p>
    </header>

    <div class="terms-layout">
        <nav class="terms-toc" aria-label="<?= e(t('doc_toc_aria')) ?>">
            <h2><?= e(t('doc_toc_heading')) ?></h2>
            <ol>
                <li><a href="#general"><?= e(t('terms_nav_general')) ?></a></li>
                <li><a href="#acceptance"><?= e(t('terms_nav_acceptance')) ?></a></li>
                <li><a href="#account"><?= e(t('terms_nav_account')) ?></a></li>
                <li><a href="#rights"><?= e(t('terms_nav_rights')) ?></a></li>
                <li><a href="#content"><?= e(t('terms_nav_content')) ?></a></li>
                <li><a href="#prohibited"><?= e(t('terms_nav_prohibited')) ?></a></li>
                <li><a href="#moderation"><?= e(t('terms_nav_moderation')) ?></a></li>
                <li><a href="#measures"><?= e(t('terms_nav_measures')) ?></a></li>
                <li><a href="#liability"><?= e(t('terms_nav_liability')) ?></a></li>
                <li><a href="#intellectual-property"><?= e(t('terms_nav_ip')) ?></a></li>
                <li><a href="#privacy"><?= e(t('terms_nav_privacy')) ?></a></li>
                <li><a href="#availability"><?= e(t('terms_nav_availability')) ?></a></li>
                <li><a href="#changes"><?= e(t('terms_nav_changes')) ?></a></li>
                <li><a href="#termination"><?= e(t('terms_nav_termination')) ?></a></li>
                <li><a href="#contact"><?= e(t('terms_nav_contact')) ?></a></li>
            </ol>
        </nav>

        <article class="terms-document">
            <section id="general"><h2><?= e(t('terms_s1_title')) ?></h2>
                <p><?= e(t('terms_s1_p1')) ?></p>
                <p><?= e(t('terms_s1_p2')) ?></p>
            </section>
            <section id="acceptance"><h2><?= e(t('terms_s2_title')) ?></h2>
                <p><?= e(t('terms_s2_p1')) ?></p>
                <p><?= e(t('terms_s2_p2')) ?></p>
            </section>
            <section id="account"><h2><?= e(t('terms_s3_title')) ?></h2>
                <p><?= e(t('terms_s3_p1')) ?></p>
                <p><?= e(t('terms_s3_p2')) ?></p>
            </section>
            <section id="rights"><h2><?= e(t('terms_s4_title')) ?></h2>
                <p><?= e(t('terms_s4_p1')) ?></p>
                <p><?= e(t('terms_s4_p2')) ?></p>
            </section>
            <section id="content"><h2><?= e(t('terms_s5_title')) ?></h2>
                <p><?= e(t('terms_s5_p1')) ?></p>
                <p><?= e(t('terms_s5_p2')) ?></p>
                <p><?= e(t('terms_s5_p3')) ?></p>
            </section>
            <section id="prohibited"><h2><?= e(t('terms_s6_title')) ?></h2>
                <p><?= e(t('terms_s6_p1')) ?></p>
                <ul>
                    <li><?= e(t('terms_s6_li1')) ?></li>
                    <li><?= e(t('terms_s6_li2')) ?></li>
                    <li><?= e(t('terms_s6_li3')) ?></li>
                    <li><?= e(t('terms_s6_li4')) ?></li>
                    <li><?= e(t('terms_s6_li5')) ?></li>
                    <li><?= e(t('terms_s6_li6')) ?></li>
                </ul>
                <p><?= e(t('terms_s6_p2')) ?></p>
            </section>
            <section id="moderation"><h2><?= e(t('terms_s7_title')) ?></h2>
                <p><?= e(t('terms_s7_p1')) ?></p>
                <p><?= e(t('terms_s7_p2')) ?></p>
            </section>
            <section id="measures"><h2><?= e(t('terms_s8_title')) ?></h2>
                <p><?= e(t('terms_s8_p1')) ?></p>
                <p><?= e(t('terms_s8_p2')) ?></p>
            </section>
            <section id="liability"><h2><?= e(t('terms_s9_title')) ?></h2>
                <p><?= e(t('terms_s9_p1')) ?></p>
                <p><?= e(t('terms_s9_p2')) ?></p>
            </section>
            <section id="intellectual-property"><h2><?= e(t('terms_s10_title')) ?></h2>
                <p><?= e(t('terms_s10_p1')) ?></p>
                <p><?= e(t('terms_s10_p2')) ?></p>
            </section>
            <section id="privacy"><h2><?= e(t('terms_s11_title')) ?></h2>
                <p><?= e(t('terms_s11_p1')) ?></p>
                <p><?= e(t('terms_s11_p2')) ?></p>
            </section>
            <section id="availability"><h2><?= e(t('terms_s12_title')) ?></h2>
                <p><?= e(t('terms_s12_p1')) ?></p>
                <p><?= e(t('terms_s12_p2')) ?></p>
            </section>
            <section id="changes"><h2><?= e(t('terms_s13_title')) ?></h2>
                <p><?= e(t('terms_s13_p1')) ?></p>
                <p><?= e(t('terms_s13_p2')) ?></p>
            </section>
            <section id="termination"><h2><?= e(t('terms_s14_title')) ?></h2>
                <p><?= e(t('terms_s14_p1')) ?></p>
                <p><?= e(t('terms_s14_p2')) ?></p>
            </section>
            <section id="contact"><h2><?= e(t('terms_s15_title')) ?></h2>
                <p><?= e(t('terms_s15_p1')) ?></p>
            </section>
            <p class="terms-end"><?= e(t('terms_end')) ?></p>
        </article>
    </div>
    <footer class="terms-footer"><a href="copyright.php"><?= e(t('copyright_link_label')) ?></a></footer>
</main>
<style>
    html { scroll-behavior: smooth; }
    .terms-page { --terms-border: var(--border, #e5e7eb); --terms-muted: var(--text-muted, #6b7280); max-width: 1120px; margin: 0 auto; padding: 48px 24px 64px; }
    .terms-hero { max-width: 760px; padding: 12px 0 34px; }
    .terms-kicker { color: var(--accent, #5865f2); font-size: .76rem; font-weight: 700; letter-spacing: .09em; text-transform: uppercase; }
    .terms-hero h1 { margin: 12px 0; font-size: clamp(2rem, 5vw, 3.15rem); line-height: 1.15; letter-spacing: -.045em; }
    .terms-hero > p { max-width: 680px; color: var(--terms-muted); line-height: 1.75; }
    .terms-hero .terms-updated { margin-top: 22px; font-size: .86rem; }
    .terms-layout { display: grid; grid-template-columns: 245px minmax(0, 720px); gap: clamp(28px, 6vw, 76px); align-items: start; }
    .terms-toc { position: sticky; top: 24px; padding: 20px; border: 1px solid var(--terms-border); border-radius: 14px; background: var(--card-bg, var(--bg-secondary, transparent)); }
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
    .terms-end { font-weight: 600; }
    .terms-footer { max-width: 720px; margin: 30px 0 0 auto; padding-top: 20px; border-top: 1px solid var(--terms-border); font-size: .88rem; }
    .terms-footer a { color: var(--accent, #5865f2); text-decoration: none; }
    .terms-footer a:hover { text-decoration: underline; }
    @media (max-width: 760px) { .terms-page { padding: 30px 16px 44px; } .terms-layout { grid-template-columns: 1fr; gap: 28px; } .terms-toc { position: static; } .terms-toc ol { grid-template-columns: 1fr 1fr; column-gap: 18px; } .terms-document h2 { font-size: 1.15rem; } }
    @media (max-width: 440px) { .terms-toc ol { grid-template-columns: 1fr; } }
    @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }
</style>
<script>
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
