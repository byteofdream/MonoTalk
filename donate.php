<?php
/**
 * MonoTalk - Поддержка проекта (криптовалюты)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';

$lang = getLang();
$pageTitle = t('donate_title');

$wallets = [
    [
        'id' => 'usdt',
        'name' => 'USDT',
        'network' => 'TRC20 (Tron)',
        'glyph' => '₮',
        'address' => 'TMj9dSndVHAzfiNzTG2mJtRLegJPzJQB8y',
    ],
    [
        'id' => 'eth',
        'name' => 'ETH',
        'network' => 'ERC20 (Ethereum)',
        'glyph' => 'Ξ',
        'address' => '0x0ac6964dc3942d7d6c80f1961f6c07a3c40de8cf',
    ],
    [
        'id' => 'sol',
        'name' => 'SOL',
        'network' => 'Solana',
        'glyph' => '◎',
        'address' => 'CdYavtii7kixAqzB8ecoRigNzQzWCKUXsXRdVAU8RBJx',
    ],
];
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<main class="container donate-page">
    <div class="donate-topbar">
        <a class="donate-back" href="<?= e(BASE_URL) ?>index.php"><span aria-hidden="true">←</span> <?= e(t('donate_back')) ?></a>
    </div>

    <section class="donate-hero">
        <p class="donate-kicker"><?= e(t('donate_kicker')) ?></p>
        <h1><?= e(t('donate_heading')) ?></h1>
        <p class="donate-intro"><?= e(t('donate_intro')) ?></p>
        <p class="donate-choose"><?= e(t('donate_choose')) ?></p>
    </section>

    <section class="donate-wallets" aria-label="<?= e(t('donate_aria')) ?>">
        <?php foreach ($wallets as $wallet): ?>
        <article class="donate-card donate-card--<?= e($wallet['id']) ?>">
            <header class="donate-card-head">
                <span class="donate-coin-badge" aria-hidden="true"><?= e($wallet['glyph']) ?></span>
                <div class="donate-coin-copy">
                    <h2 class="donate-coin-name"><?= e($wallet['name']) ?></h2>
                    <p class="donate-coin-network"><?= e(t('donate_network')) ?>: <?= e($wallet['network']) ?></p>
                </div>
            </header>

            <div class="donate-address-row">
                <code class="donate-address" id="donateAddress<?= e(ucfirst($wallet['id'])) ?>"><?= e($wallet['address']) ?></code>
                <button
                    type="button"
                    class="donate-copy"
                    data-copy-address="<?= e($wallet['address']) ?>"
                    data-label-default="<?= e(t('donate_copy')) ?>"
                    data-label-copied="<?= e(t('donate_copied')) ?>"
                    data-label-error="<?= e(t('donate_error')) ?>"
                    aria-describedby="donateAddress<?= e(ucfirst($wallet['id'])) ?>"
                ><?= e(t('donate_copy')) ?></button>
            </div>

            <p class="donate-wallet-warning"><?= e(sprintf(t('donate_warning'), $wallet['name'], $wallet['network'])) ?></p>
        </article>
        <?php endforeach; ?>
    </section>

    <p class="donate-verify"><?= e(t('donate_verify')) ?></p>

    <section class="donate-thanks">
        <span class="donate-thanks-icon" aria-hidden="true">♥</span>
        <div>
            <h2><?= e(t('donate_thanks_title')) ?></h2>
            <p><?= e(t('donate_thanks_text')) ?></p>
        </div>
    </section>
</main>

<script src="<?= e(BASE_URL) ?>assets/donate.js"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>
