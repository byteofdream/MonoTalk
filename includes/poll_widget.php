<?php
require_once __DIR__ . '/social_features.php';

function renderPollWidget(array $post, int $userId, string $lang): void {
    $state = getPollState((int)($post['id'] ?? 0), $userId);
    if (!$state) return;
    $isEn = $lang === 'en';
    $resultsVisible = !empty($state['show_results']);
    ?>
    <section class="poll-card" data-poll-card data-post-id="<?= (int)$state['post_id'] ?>" data-csrf="<?= e(csrfToken()) ?>">
        <div class="poll-heading">
            <span class="poll-eyebrow"><?= $isEn ? 'POLL' : 'ГОЛОСОВАНИЕ' ?></span>
            <h3><?= e($state['title']) ?></h3>
            <?php if (!empty($state['ends_at'])): ?><span class="poll-deadline"><?= $state['closed'] ? ($isEn ? 'Closed' : 'Завершено') : ($isEn ? 'Ends' : 'До') ?> <?= e(date('d.m.Y H:i', strtotime($state['ends_at']))) ?></span><?php endif; ?>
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
                <button type="submit" class="btn-primary poll-submit"><?= !empty($state['voted']) ? ($isEn ? 'Update vote' : 'Изменить голос') : ($isEn ? 'Vote' : 'Голосовать') ?></button>
                <button type="button" class="poll-results-toggle" data-poll-results><?= $isEn ? 'View results' : 'Результаты' ?></button>
            </div>
            <p class="poll-error" data-poll-error role="status" hidden></p>
        </form>
        <div class="poll-results<?= $resultsVisible ? ' is-visible' : '' ?>" data-poll-results-panel<?= $resultsVisible ? '' : ' hidden' ?>>
            <?php foreach ($state['options'] as $option): ?>
                <div class="poll-result" data-option-id="<?= e($option['id']) ?>">
                    <div class="poll-result-label"><span><?= e($option['text']) ?></span><strong><?= (int)$option['percent'] ?>%</strong></div>
                    <div class="poll-progress"><span style="width: <?= (int)$option['percent'] ?>%"></span></div>
                    <small><?= (int)$option['votes'] ?> <?= $isEn ? 'votes' : 'голосов' ?></small>
                </div>
            <?php endforeach; ?>
        </div>
        <footer class="poll-footer"><span data-poll-voter-count><?= (int)$state['voter_count'] ?> <?= $isEn ? 'voters' : 'участников' ?></span>
            <?php if ($state['closed']): ?><span><?= $isEn ? 'Voting is closed' : 'Голосование завершено' ?></span><?php elseif ($state['voted']): ?><span><?= $isEn ? 'Your vote is counted' : 'Ваш голос учтён' ?></span><?php endif; ?>
        </footer>
    </section>
    <?php
}
