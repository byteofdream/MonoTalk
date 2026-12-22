<?php
/**
 * MonoTalk - Итоги года в профиле пользователя.
 * Считает агрегированную статистику по существующим JSON-данным.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

/** Year reviews are available from January 1 through January 7 (site timezone). */
function isYearReviewAvailable(): bool {
    return date('n') === '1' && (int)date('j') <= 7;
}

/**
 * Извлекает год из даты вида "Y-m-d H:i:s" (или другой parseable-строки).
 */
function yearReviewYearFromDate($date): int {
    $date = trim((string)$date);
    if ($date === '') {
        return 0;
    }
    if (preg_match('/^(\d{4})/', $date, $matches)) {
        return (int)$matches[1];
    }
    $ts = strtotime($date);
    return $ts ? (int)date('Y', $ts) : 0;
}

/**
 * Ключ дня (Y-m-d) для подсчёта активных дней.
 */
function yearReviewDayFromDate($date): string {
    $date = trim((string)$date);
    if ($date === '') {
        return '';
    }
    if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $date, $matches)) {
        return $matches[1];
    }
    $ts = strtotime($date);
    return $ts ? date('Y-m-d', $ts) : '';
}

/**
 * Годы, за которые у пользователя есть активность (плюс текущий год).
 */
function getUserYearReviewYears(int $userId, array $user = []): array {
    $years = [((int)date('Y') - (isYearReviewAvailable() ? 1 : 0)) => true];

    foreach (readData('posts.json') as $post) {
        if ((int)($post['author_id'] ?? 0) === $userId) {
            $year = yearReviewYearFromDate($post['created_at'] ?? '');
            if ($year > 0) $years[$year] = true;
        }
    }

    foreach (readData('comments.json') as $comment) {
        if ((int)($comment['author_id'] ?? 0) === $userId) {
            $year = yearReviewYearFromDate($comment['created_at'] ?? '');
            if ($year > 0) $years[$year] = true;
        }
    }

    foreach (readData('likes.json') as $like) {
        if ((int)($like['user_id'] ?? 0) === $userId) {
            $year = yearReviewYearFromDate($like['created_at'] ?? '');
            if ($year > 0) $years[$year] = true;
        }
    }

    foreach (readData('favorites.json') as $favorite) {
        if ((int)($favorite['user_id'] ?? 0) === $userId) {
            $year = yearReviewYearFromDate($favorite['created_at'] ?? '');
            if ($year > 0) $years[$year] = true;
        }
    }

    $list = array_map('intval', array_keys($years));
    rsort($list, SORT_NUMERIC);
    return $list;
}

/**
 * Сводка активности пользователя за указанный год.
 */
function getUserYearReview(int $userId, int $year, array $user = []): array {
    $posts = readData('posts.json');
    $comments = readData('comments.json');
    $likes = readData('likes.json');
    $favorites = readData('favorites.json');

    $subMap = [];
    foreach (getSubreddits() as $sub) {
        $subMap[(string)($sub['id'] ?? '')] = $sub;
    }

    $postById = [];
    $userPostIds = [];
    foreach ($posts as $post) {
        $postId = (int)($post['id'] ?? 0);
        if ($postId <= 0) continue;
        $postById[$postId] = $post;
        if ((int)($post['author_id'] ?? 0) === $userId) {
            $userPostIds[$postId] = true;
        }
    }

    $userCommentIds = [];
    foreach ($comments as $comment) {
        $commentId = (int)($comment['id'] ?? 0);
        if ($commentId > 0 && (int)($comment['author_id'] ?? 0) === $userId) {
            $userCommentIds[$commentId] = true;
        }
    }

    $stats = [
        'posts' => 0,
        'comments' => 0,
        'likes_received' => 0,
        'views' => 0,
        'likes_given' => 0,
        'favorites' => 0,
    ];
    $activeDays = [];
    $subActivity = [];
    $bestPost = null;
    $bestScore = null;

    // Посты пользователя за год
    foreach ($posts as $post) {
        if ((int)($post['author_id'] ?? 0) !== $userId) continue;
        if (yearReviewYearFromDate($post['created_at'] ?? '') !== $year) continue;

        $stats['posts']++;
        $views = max(0, (int)($post['views'] ?? 0));
        $stats['views'] += $views;

        $day = yearReviewDayFromDate($post['created_at'] ?? '');
        if ($day !== '') $activeDays[$day] = true;

        $category = (string)($post['category'] ?? '');
        if ($category !== '') {
            if (!isset($subActivity[$category])) {
                $subActivity[$category] = ['posts' => 0, 'comments' => 0];
            }
            $subActivity[$category]['posts']++;
        }

        $score = [
            (int)($post['likes'] ?? 0),
            (int)($post['comments_count'] ?? 0),
            $views,
        ];
        if ($bestScore === null || $score > $bestScore) {
            $bestScore = $score;
            $bestPost = [
                'id' => (int)($post['id'] ?? 0),
                'title' => (string)($post['title'] ?? ''),
                'likes' => $score[0],
                'comments' => $score[1],
                'views' => $score[2],
                'category' => $category,
            ];
        }
    }

    // Комментарии пользователя за год
    foreach ($comments as $comment) {
        if ((int)($comment['author_id'] ?? 0) !== $userId) continue;
        if (yearReviewYearFromDate($comment['created_at'] ?? '') !== $year) continue;

        $stats['comments']++;

        $day = yearReviewDayFromDate($comment['created_at'] ?? '');
        if ($day !== '') $activeDays[$day] = true;

        $postId = (int)($comment['post_id'] ?? 0);
        $category = (string)($postById[$postId]['category'] ?? '');
        if ($category !== '') {
            if (!isset($subActivity[$category])) {
                $subActivity[$category] = ['posts' => 0, 'comments' => 0];
            }
            $subActivity[$category]['comments']++;
        }
    }

    // Лайки: поставленные пользователем и полученные на его контент
    foreach ($likes as $like) {
        $likeYear = yearReviewYearFromDate($like['created_at'] ?? '');
        if ($likeYear !== $year) continue;

        $likeUserId = (int)($like['user_id'] ?? 0);
        $targetType = (string)($like['target_type'] ?? '');
        $targetId = (int)($like['target_id'] ?? 0);

        $belongsToUser = ($targetType === 'post' && isset($userPostIds[$targetId]))
            || ($targetType === 'comment' && isset($userCommentIds[$targetId]));

        if ($likeUserId === $userId) {
            $stats['likes_given']++;
            $day = yearReviewDayFromDate($like['created_at'] ?? '');
            if ($day !== '') $activeDays[$day] = true;
        }

        if ($belongsToUser) {
            $stats['likes_received']++;
        }
    }

    // Сохранённые посты за год
    foreach ($favorites as $favorite) {
        if ((int)($favorite['user_id'] ?? 0) !== $userId) continue;
        if (yearReviewYearFromDate($favorite['created_at'] ?? '') !== $year) continue;

        $stats['favorites']++;
        $day = yearReviewDayFromDate($favorite['created_at'] ?? '');
        if ($day !== '') $activeDays[$day] = true;
    }

    // Любимый сабреддит: больше всего постов и комментариев за год
    $favoriteSub = null;
    if (!empty($subActivity)) {
        uasort($subActivity, static function (array $a, array $b): int {
            return ($b['posts'] + $b['comments']) <=> ($a['posts'] + $a['comments']);
        });
        $subId = (string)array_key_first($subActivity);
        $sub = $subMap[$subId] ?? null;
        $lang = getLang();
        $favoriteSub = [
            'id' => $subId,
            'name' => $sub ? catName($sub, $lang) : $subId,
            'emoji' => (string)($sub['emoji'] ?? ''),
            'posts' => (int)$subActivity[$subId]['posts'],
            'comments' => (int)$subActivity[$subId]['comments'],
        ];
    }

    if ($bestPost !== null) {
        $sub = $subMap[$bestPost['category']] ?? null;
        $bestPost['category_emoji'] = (string)($sub['emoji'] ?? '');
        $bestPost['category_name'] = $sub ? catName($sub, getLang()) : $bestPost['category'];
    }

    $hasActivity = $stats['posts'] > 0
        || $stats['comments'] > 0
        || $stats['likes_received'] > 0
        || $stats['likes_given'] > 0
        || $stats['favorites'] > 0;

    return [
        'year' => $year,
        'has_activity' => $hasActivity,
        'stats' => $stats,
        'best_post' => $bestPost,
        'favorite_sub' => $favoriteSub,
        'active_days' => count($activeDays),
    ];
}
