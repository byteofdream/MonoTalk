<?php
/**
 * MonoTalk — Declaration of Authorship & Intellectual Property.
 * Public authorship statement; localized via includes/lang.php.
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';
$pageTitle = t('copyright_title');
$updatedAt = t('doc_updated_date');
include __DIR__ . '/includes/header.php';
?>
<main class="terms-page authorship-page">
<header class="terms-hero"><span class="terms-kicker"><?= e(t('copyright_kicker')) ?></span><h1><?= e(t('copyright_title')) ?></h1>
<p class="subtitle"><?= e(t('copyright_subtitle')) ?></p>
<p><?= e(t('copyright_hero_intro')) ?></p>
<p class="terms-updated"><?= e(t('doc_updated_label')) ?> <time datetime="2026-12-22"><?= e($updatedAt) ?></time></p></header>
<aside class="notice"><strong><?= e(t('copyright_notice_title')) ?></strong><p><?= e(t('copyright_notice_text')) ?></p></aside>
<div class="terms-layout"><nav class="terms-toc" aria-label="<?= e(t('copyright_toc_heading')) ?>"><h2><?= e(t('copyright_toc_heading')) ?></h2><ol>
<li><a href="#declaration"><?= e(t('copyright_nav_declaration')) ?></a></li><li><a href="#origin"><?= e(t('copyright_nav_origin')) ?></a></li><li><a href="#project"><?= e(t('copyright_nav_project')) ?></a></li><li><a href="#ip"><?= e(t('copyright_nav_ip')) ?></a></li><li><a href="#thirdparty"><?= e(t('copyright_nav_thirdparty')) ?></a></li><li><a href="#independence"><?= e(t('copyright_nav_independence')) ?></a></li><li><a href="#notice"><?= e(t('copyright_nav_notice')) ?></a></li><li><a href="#use"><?= e(t('copyright_nav_use')) ?></a></li><li><a href="#author"><?= e(t('copyright_nav_author')) ?></a></li></ol></nav>
<article class="terms-document">
<section id="declaration"><h2><?= e(t('copyright_s1_title')) ?></h2><p><?= e(t('copyright_s1_p1')) ?></p><p><?= e(t('copyright_s1_p2')) ?></p><div class="author-field"><span><?= e(t('copyright_author_label')) ?></span><strong><?= e(t('copyright_author_value')) ?></strong></div></section>
<section id="origin"><h2><?= e(t('copyright_s2_title')) ?></h2><p><?= e(t('copyright_s2_p1')) ?></p><p><?= e(t('copyright_s2_p2')) ?></p></section>
<section id="project"><h2><?= e(t('copyright_s3_title')) ?></h2><dl class="facts"><div><dt><?= e(t('copyright_fact_project_label')) ?></dt><dd><?= e(t('copyright_fact_project_value')) ?></dd></div><div><dt><?= e(t('copyright_fact_developer_label')) ?></dt><dd><?= e(t('copyright_fact_developer_value')) ?> <small><?= e(t('copyright_fact_developer_note')) ?></small></dd></div><div><dt><?= e(t('copyright_fact_type_label')) ?></dt><dd><?= e(t('copyright_fact_type_value')) ?></dd></div><div><dt><?= e(t('copyright_fact_category_label')) ?></dt><dd><?= e(t('copyright_fact_category_value')) ?></dd></div><div><dt><?= e(t('copyright_fact_stack_label')) ?></dt><dd><?= e(t('copyright_fact_stack_value')) ?></dd></div><div><dt><?= e(t('copyright_fact_devtype_label')) ?></dt><dd><?= e(t('copyright_fact_devtype_value')) ?></dd></div><div><dt><?= e(t('copyright_fact_period_label')) ?></dt><dd><?= e(t('copyright_fact_period_value')) ?></dd></div><div><dt><?= e(t('copyright_fact_date_label')) ?></dt><dd><?= e($updatedAt) ?></dd></div></dl><p><?= e(t('copyright_s3_p1')) ?></p></section>
<section id="ip"><h2><?= e(t('copyright_s4_title')) ?></h2><p><?= e(t('copyright_s4_p1')) ?></p><p><?= e(t('copyright_s4_p2')) ?></p></section>
<section id="thirdparty"><h2><?= e(t('copyright_s5_title')) ?></h2><p><?= e(t('copyright_s5_p1')) ?></p><ul><li><strong><?= e(t('copyright_s5_li1_strong')) ?></strong><?= e(t('copyright_s5_li1_before')) ?><a href="LICENSE"><?= e(t('copyright_s5_li1_link')) ?></a><?= e(t('copyright_s5_li1_after')) ?></li><li><strong><?= e(t('copyright_s5_li2_strong')) ?></strong><?= e(t('copyright_s5_li2_text')) ?></li></ul><p><?= e(t('copyright_s5_p2')) ?></p></section>
<section id="independence"><h2><?= e(t('copyright_s6_title')) ?></h2><p><?= e(t('copyright_s6_p1')) ?></p><p><?= e(t('copyright_s6_p2')) ?></p></section>
<section id="notice"><h2><?= e(t('copyright_s7_title')) ?></h2><div class="legal"><p class="copyright-line"><?= e(t('copyright_line')) ?></p><p><?= e(t('copyright_s7_p1')) ?></p><p><?= e(t('copyright_s7_p2')) ?></p><p><?= e(t('copyright_s7_p3')) ?></p></div></section>
<section id="use"><h2><?= e(t('copyright_s8_title')) ?></h2><ul><li><?= e(t('copyright_s8_li1')) ?></li><li><?= e(t('copyright_s8_li2')) ?></li><li><?= e(t('copyright_s8_li3')) ?></li><li><?= e(t('copyright_s8_li4')) ?></li></ul><p><?= e(t('copyright_s8_p1')) ?></p></section>
<section id="author"><h2><?= e(t('copyright_s9_title')) ?></h2><p><?= e(t('copyright_s9_p1')) ?></p><dl class="facts"><div><dt><?= e(t('copyright_fact_author_label')) ?></dt><dd><?= e(t('copyright_fact_author_value')) ?></dd></div><div><dt><?= e(t('copyright_fact_project_label')) ?></dt><dd><?= e(t('copyright_fact_project_value')) ?></dd></div><div><dt><?= e(t('copyright_fact_developer_label')) ?></dt><dd><?= e(t('copyright_fact_developer_value')) ?> <small><?= e(t('copyright_fact_developer_short')) ?></small></dd></div><div><dt><?= e(t('copyright_fact_start_year_label')) ?></dt><dd><?= e(t('copyright_fact_start_year_value')) ?></dd></div><div><dt><?= e(t('copyright_fact_date_label')) ?></dt><dd><?= e($updatedAt) ?></dd></div><div><dt><?= e(t('copyright_fact_contact_label')) ?></dt><dd><?= e(t('copyright_fact_contact_value')) ?></dd></div></dl></section>
<p class="disclaimer"><?= e(t('copyright_disclaimer')) ?></p></article></div>
<nav class="related" aria-label="<?= e(t('copyright_related_aria')) ?>"><a href="terms.php"><?= e(t('terms_title')) ?></a><a href="privacy.php"><?= e(t('privacy_title')) ?></a><a href="index.php"><?= e(t('copyright_related_home')) ?></a></nav></main>
<style>
html{scroll-behavior:smooth}.authorship-page{--b:var(--border,#e5e7eb);--m:var(--text-muted,#6b7280);max-width:1120px;margin:auto;padding:48px 24px 64px}
.authorship-page .terms-hero{max-width:790px;padding:12px 0 34px}.authorship-page .terms-kicker{color:var(--accent,#5865f2);font-size:.76rem;font-weight:700;letter-spacing:.09em;text-transform:uppercase}
.authorship-page h1{margin:12px 0;font-size:clamp(2rem,5vw,3.15rem);line-height:1.15;letter-spacing:-.045em}.authorship-page .subtitle{font-weight:600;color:var(--text,#1a1a1a)}.authorship-page .terms-hero>p{max-width:700px;color:var(--m);line-height:1.75}
.authorship-page .terms-layout{display:grid;grid-template-columns:245px minmax(0,720px);gap:clamp(28px,6vw,76px);align-items:start}.authorship-page .terms-toc{position:sticky;top:24px;padding:20px;border:1px solid var(--b);border-radius:14px;background:var(--card-bg,transparent)}
.authorship-page .terms-toc ol{display:grid;gap:4px;padding-left:20px;color:var(--m);font-size:.8rem;line-height:1.55}.authorship-page .terms-toc a{color:inherit;text-decoration:none}.authorship-page .terms-toc a:hover{color:var(--accent,#5865f2);text-decoration:underline}
.authorship-page .terms-document{min-width:0}.authorship-page section{scroll-margin-top:24px;padding-bottom:25px;margin-bottom:25px;border-bottom:1px solid var(--b)}.authorship-page .terms-document h2{font-size:1.22rem;line-height:1.4}
.authorship-page .terms-document p,.authorship-page .terms-document li{color:var(--m);font-size:.93rem;line-height:1.82}.authorship-page .terms-document a{color:var(--accent,#5865f2);text-decoration:none}.authorship-page .terms-document a:hover{text-decoration:underline}
.notice,.legal{padding:18px 20px;border:1px solid var(--b);border-left:3px solid var(--accent,#5865f2);border-radius:12px;background:var(--card-bg,transparent)}.notice{margin:0 0 34px}.notice p{margin:5px 0 0;color:var(--m);font-size:.88rem;line-height:1.7}
.author-field{display:flex;flex-wrap:wrap;gap:8px 18px;padding:14px 16px;border:1px solid var(--b);border-radius:10px}.author-field span,.facts dt{color:var(--m);font-size:.8rem}
.facts{display:grid;margin:16px 0;border:1px solid var(--b);border-radius:12px;overflow:hidden}.facts>div{display:grid;grid-template-columns:minmax(155px,.7fr) 1.3fr;gap:12px;padding:12px 15px;border-bottom:1px solid var(--b)}.facts>div:last-child{border:0}
.facts dt{font-weight:600}.facts dd{margin:0;color:var(--text,inherit);font-size:.88rem;line-height:1.6}.facts small{display:block;color:var(--m);font-size:.78rem}
.copyright-line{color:var(--text,inherit)!important;font-weight:700}.legal p:last-child{margin-bottom:0}.disclaimer{margin-top:28px;padding:16px 18px;border-left:2px solid var(--b);font-size:.82rem!important}
.related{display:flex;flex-wrap:wrap;gap:10px 22px;max-width:720px;margin:30px 0 0 auto;padding-top:20px;border-top:1px solid var(--b);font-size:.86rem}.related a{color:var(--accent,#5865f2);text-decoration:none}
@media(max-width:760px){.authorship-page{padding:30px 16px 44px}.authorship-page .terms-layout{grid-template-columns:1fr;gap:28px}.authorship-page .terms-toc{position:static}.authorship-page .terms-toc ol{grid-template-columns:1fr 1fr;column-gap:18px}}
@media(max-width:480px){.authorship-page .terms-toc ol{grid-template-columns:1fr}.facts>div{grid-template-columns:1fr;gap:4px}}
@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}}
</style><script>
document.querySelectorAll('.authorship-page .terms-toc a[href^="#"]').forEach(function(a){a.addEventListener('click',function(e){var t=document.querySelector(a.getAttribute('href'));if(!t)return;e.preventDefault();t.scrollIntoView({behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'auto':'smooth'});history.replaceState(null,'',a.getAttribute('href'));});});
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
