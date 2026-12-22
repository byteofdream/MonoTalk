<?php
require_once __DIR__ . '/social_features.php';

function renderPollWidget(array $post, int $userId, string $lang): void {
    $state = getPollState((int)($post['id'] ?? 0), $userId);
    if (!$state) return;
    $resultsVisible = !empty($state['show_results']);
    ?>
    <section class="poll-card" data-poll-card data-post-id="<?= (int)$state['post_id'] ?>" data-csrf="<?= e(csrfToken()) ?>">
        <div class="poll-heading">
            <span class="poll-eyebrow"><?= pickLang('ГОЛОСОВАНИЕ', 'POLL', 'SONDAJ') ?></span>
            <h3><?= e($state['title']) ?></h3>
            <?php if (!empty($state['ends_at'])): ?><span class="poll-deadline"><?= $state['closed'] ? pickLang('Завершено', 'Closed', 'Încheiat') : pickLang('До', 'Ends', 'Până la') ?> <?= e(date('d.m.Y H:i', strtotime($state['ends_at']))) ?></span><?php endif; ?>
        </div>
        <form class="poll-vote-form" data-poll-form<?= $state['can_vote'] ? '' : ' hidden' ?>>
            <div class="poll-options" role="group" aria-label="<?= e($state['title']) ?>">
                <?php foreach ($state['options'] as $option): ?>
                    <label class="poll-option">
                        <input type="<?= $state['allow_multiple'] ? 'checkbox' : 'radio' ?>" name="poll_option<?= $state['allow_multiple'] ? '[]' : '' ?>" value="<?= e($option['id']) ?>" <?= in_array($option['id'], $state['my_vote'], true) ? 'checked' : '' ?>>
                        <span><?= e($option['text']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <div class="poll-actions">
                <button type="submit" class="btn-primary poll-submit"><?= !empty($state['voted']) ? pickLang('Изменить голос', 'Update vote', 'Actualizează votul') : pickLang('Голосовать', 'Vote', 'Votează') ?></button>
                <button type="button" class="poll-results-toggle" data-poll-results><?= pickLang('Результаты', 'View results', 'Vezi rezultatele') ?></button>
            </div>
            <p class="poll-error" data-poll-error role="status" hidden></p>
        </form>
        <div class="poll-results<?= $resultsVisible ? ' is-visible' : '' ?>" data-poll-results-panel<?= $resultsVisible ? '' : ' hidden' ?>>
            <?php foreach ($state['options'] as $option): ?>
                <div class="poll-result" data-option-id="<?= e($option['id']) ?>">
                    <div class="poll-result-label"><span><?= e($option['text']) ?></span><strong><?= (int)$option['percent'] ?>%</strong></div>
                    <div class="poll-progress"><span style="width: <?= (int)$option['percent'] ?>%"></span></div>
                    <small><?= (int)$option['votes'] ?> <?= pickLang('голосов', 'votes', 'voturi') ?></small>
                </div>
            <?php endforeach; ?>
        </div>
        <footer class="poll-footer"><span data-poll-voter-count><?= (int)$state['voter_count'] ?> <?= pickLang('участников', 'voters', 'votanți') ?></span>
            <?php if ($state['closed']): ?><span><?= pickLang('Голосование завершено', 'Voting is closed', 'Votarea s-a încheiat') ?></span><?php elseif ($state['voted']): ?><span><?= pickLang('Ваш голос учтён', 'Your vote is counted', 'Votul tău a fost înregistrat') ?></span><?php endif; ?>
        </footer>
    </section>
    <?php
}
