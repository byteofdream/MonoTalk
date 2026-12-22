<?php
/** Social features built on MonoTalk's existing JSON post/comment data. */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

function socialReadJson(string $file): ?array {
    $path = DATA_DIR . $file;
    if (!is_file($path)) return [];
    $raw = file_get_contents($path);
    if ($raw === false) return null;
    $data = json_decode($raw, true);
    return is_array($data) ? $data : null;
}

function socialJsonWrite(string $file, array $data): bool {
    // Use the same per-file lock and atomic replacement as all other JSON writes.
    return writeData($file, $data);
}

function socialDefaultTopics(string $date, string $lang): array {
    $en = [
        'discussion' => [
            ['Daily discussion', 'What has been on your mind today? Share a small win, a new idea, or anything you would like to talk about.'],
            ['What are you working on?', 'Tell the community about something you are learning, making, or hoping to finish.'],
            ['Community check-in', 'How is your week going so far? What has surprised you recently?'],
            ['What are you enjoying lately?', 'Share a game, song, book, project, or moment you have enjoyed.'],
            ['Open conversation', 'Bring a question, recommendation, or interesting thought for the community.'],
            ['Small wins thread', 'What is one small thing that went well for you recently?'],
            ['Weekend plans', 'What would you like to make time for this weekend?'],
        ],
        'question' => [
            ['Question of the Day', 'What is one skill you would like to learn, and what makes it interesting to you?'],
            ['Question of the Day', 'Which small change would make your everyday routine better?'],
            ['Question of the Day', 'What is something you changed your mind about recently?'],
            ['Question of the Day', 'If you could spend a day learning from someone, what would you want to learn?'],
            ['Question of the Day', 'What makes an online community feel welcoming to you?'],
            ['Question of the Day', 'What is a piece of media you would happily experience again for the first time?'],
            ['Question of the Day', 'What is one thing you hope to try in the coming week?'],
        ],
    ];
    $ru = [
        'discussion' => [
            ['Ежедневное обсуждение', 'О чём вы сегодня думали? Расскажите о небольшом успехе, новой идее или просто начните разговор.'],
            ['Над чем вы работаете?', 'Расскажите сообществу, чему учитесь, что создаёте или что хотите завершить.'],
            ['Как ваши дела?', 'Как проходит неделя? Что интересного вас недавно удивило?'],
            ['Что вам нравится в последнее время?', 'Поделитесь игрой, музыкой, книгой, проектом или приятным моментом.'],
            ['Открытое обсуждение', 'Предложите вопрос, рекомендацию или интересную мысль для сообщества.'],
            ['Небольшие победы', 'Что одно небольшое хорошее случилось с вами недавно?'],
            ['Планы на выходные', 'Чему вы хотели бы уделить время в эти выходные?'],
        ],
        'question' => [
            ['Вопрос дня', 'Какому навыку вы хотели бы научиться и чем он вас заинтересовал?'],
            ['Вопрос дня', 'Какое небольшое изменение сделало бы вашу повседневную жизнь лучше?'],
            ['Вопрос дня', 'О чём вы недавно изменили своё мнение?'],
            ['Вопрос дня', 'Чему бы вы хотели научиться у человека, с которым можно провести один день?'],
            ['Вопрос дня', 'Что помогает онлайн-сообществу стать дружелюбным?'],
            ['Вопрос дня', 'Какое произведение вы хотели бы снова увидеть или прочитать впервые?'],
            ['Вопрос дня', 'Что нового вы надеетесь попробовать на следующей неделе?'],
        ],
    ];
    $ro = [
        'discussion' => [
            ['Discuția zilnică', 'Ce ți-a stat în minte astăzi? Povestește-ne despre o mică reușită, o idee nouă sau orice subiect despre care ai vrea să vorbim.'],
            ['La ce lucrezi?', 'Spune comunității ce înveți, ce creezi sau ce speri să termini.'],
            ['Cum mai ești?', 'Cum merge săptămâna ta? Ce te-a surprins în ultima vreme?'],
            ['Ce îți place în ultima vreme?', 'Recomandă un joc, o piesă, o carte, un proiect sau un moment care ți-a plăcut.'],
            ['Discuție deschisă', 'Adu o întrebare, o recomandare sau o idee interesantă pentru comunitate.'],
            ['Mici reușite', 'Care este un lucru mic care ți-a ieșit bine în ultima vreme?'],
            ['Planuri de weekend', 'Pentru ce ți-ar plăcea să-ți faci timp în weekend?'],
        ],
        'question' => [
            ['Întrebarea zilei', 'Ce abilitate ai vrea să înveți și de ce ți se pare interesantă?'],
            ['Întrebarea zilei', 'Ce schimbare mică ți-ar face rutina zilnică mai bună?'],
            ['Întrebarea zilei', 'Despre ce ți-ai schimbat părerea recent?'],
            ['Întrebarea zilei', 'Dacă ai putea învăța o zi de la cineva, ce ai vrea să înveți?'],
            ['Întrebarea zilei', 'Ce face ca o comunitate online să ți se pară primitoare?'],
            ['Întrebarea zilei', 'Ce film, joc sau carte ai vrea să poți descoperi din nou pentru prima dată?'],
            ['Întrebarea zilei', 'Ce lucru ai spera să încerci săptămâna viitoare?'],
        ],
    ];
    $bank = $lang === 'ru' ? $ru : ($lang === 'ro' ? $ro : $en);
    $day = (int)(new DateTimeImmutable($date))->format('z');
    return [
        'discussion' => ['title' => $bank['discussion'][$day % count($bank['discussion'])][0], 'prompt' => $bank['discussion'][$day % count($bank['discussion'])][1]],
        'question' => ['title' => $bank['question'][$day % count($bank['question'])][0], 'prompt' => $bank['question'][$day % count($bank['question'])][1]],
    ];
}

function ensureDailySocialPosts(string $lang = 'en', ?string $forDate = null): array {
    $date = $forDate ?: date('Y-m-d');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return [];
    if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0755, true);
    $lock = fopen(DATA_DIR . '.daily-social.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) {
        if (is_resource($lock)) fclose($lock);
        return [];
    }
    try {
        $schedule = socialReadJson('daily_content.json');
        $posts = socialReadJson('posts.json');
        $categories = socialReadJson('subreddits.json');
        if ($schedule === null || $posts === null || $categories === null) return [];
        $defaults = socialDefaultTopics($date, $lang);
        $category = null;
        foreach ($categories as $sub) {
            if (($sub['id'] ?? '') === 'discussion') { $category = (string)$sub['id']; break; }
        }
        if ($category === null && !empty($categories[0]['id'])) $category = (string)$categories[0]['id'];
        if ($category === null) return [];

        $result = [];
        $changed = false;
        foreach (['discussion', 'question'] as $type) {
            $entry = null;
            foreach ($schedule as $scheduled) {
                if (($scheduled['date'] ?? '') === $date && ($scheduled['type'] ?? '') === $type) {
                    $entry = $scheduled;
                    break;
                }
            }
            if (!$entry) $entry = ['date' => $date, 'type' => $type] + $defaults[$type];
            $title = trim((string)($entry['title'] ?? '')) ?: $defaults[$type]['title'];
            $prompt = trim((string)($entry['prompt'] ?? '')) ?: $defaults[$type]['prompt'];
            $selectedCategory = (string)($entry['category'] ?? $category);
            $categoryExists = false;
            foreach ($categories as $sub) if ((string)($sub['id'] ?? '') === $selectedCategory) { $categoryExists = true; break; }
            if (!$categoryExists) $selectedCategory = $category;
            $postIndex = null;
            foreach ($posts as $index => $post) {
                if (($post['social_type'] ?? '') === $type && ($post['social_date'] ?? '') === $date) {
                    $postIndex = $index;
                    break;
                }
            }
            if ($postIndex === null) {
                $id = 1;
                foreach ($posts as $post) $id = max($id, (int)($post['id'] ?? 0) + 1);
                $post = [
                    'id' => $id, 'title' => $title, 'content' => $prompt, 'category' => $selectedCategory,
                    'author_id' => 0, 'author_name' => 'MonoTalk', 'anonymous' => false, 'image' => '',
                    'created_at' => $date . ' 00:00:00', 'likes' => 0, 'comments_count' => 0,
                    'views' => 0, 'social_type' => $type, 'social_date' => $date,
                ];
                $posts[] = $post;
                $changed = true;
            } else {
                if (($posts[$postIndex]['title'] ?? '') !== $title || ($posts[$postIndex]['content'] ?? '') !== $prompt || ($posts[$postIndex]['category'] ?? '') !== $selectedCategory) {
                    $posts[$postIndex]['title'] = $title;
                    $posts[$postIndex]['content'] = $prompt;
                    $posts[$postIndex]['category'] = $selectedCategory;
                    $changed = true;
                }
                $post = $posts[$postIndex];
            }
            $result[$type] = $post;
        }
        if ($changed && !socialJsonWrite('posts.json', $posts)) return [];
        return $result;
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function getDailySocialArchive(string $type = ''): array {
    $allowed = ['discussion', 'question'];
    if ($type !== '' && !in_array($type, $allowed, true)) return [];
    $posts = socialReadJson('posts.json');
    $schedule = socialReadJson('daily_content.json');
    $categories = socialReadJson('subreddits.json');
    if ($posts === null) return [];
    $scheduleReadable = $schedule !== null;
    $schedule = $schedule ?? [];
    $categoryIds = array_map(static fn($sub) => (string)($sub['id'] ?? ''), $categories ?? []);
    $changed = false;
    $postIndexes = [];
    foreach ($posts as $index => $post) {
        $postIndexes[(string)($post['social_date'] ?? '') . ':' . (string)($post['social_type'] ?? '')] = $index;
    }
    foreach ($schedule as $entry) {
        $key = (string)($entry['date'] ?? '') . ':' . (string)($entry['type'] ?? '');
        if (isset($postIndexes[$key])) {
            $index = $postIndexes[$key];
            foreach (['title' => 'title', 'prompt' => 'content', 'category' => 'category'] as $source => $target) {
                if (!isset($entry[$source])) continue;
                if ($source === 'category' && !in_array((string)$entry[$source], $categoryIds, true)) continue;
                if (($posts[$index][$target] ?? '') !== $entry[$source]) { $posts[$index][$target] = $entry[$source]; $changed = true; }
            }
        }
    }
    if ($changed && $scheduleReadable && $categories !== null) socialJsonWrite('posts.json', $posts);
    $posts = array_values(array_filter($posts, static function ($post) use ($type) {
        return in_array(($post['social_type'] ?? ''), ['discussion', 'question'], true)
            && ($type === '' || ($post['social_type'] ?? '') === $type);
    }));
    usort($posts, static fn($a, $b) => strcmp((string)($b['social_date'] ?? ''), (string)($a['social_date'] ?? '')));
    return $posts;
}

function getPollState(int $postId, int $userId = 0): ?array {
    $post = getPostById($postId);
    if (!$post || empty($post['poll']) || !is_array($post['poll'])) return null;
    $poll = $post['poll'];
    $options = is_array($poll['options'] ?? null) ? $poll['options'] : [];
    $votes = socialReadJson('poll_votes.json');
    if ($votes === null) return null;
    $totals = [];
    $voterCount = 0;
    $myVote = [];
    $myVoted = false;
    foreach ($options as $option) $totals[(string)($option['id'] ?? '')] = 0;
    foreach ($votes as $vote) {
        if ((int)($vote['post_id'] ?? 0) !== $postId) continue;
        $voterCount++;
        $selected = array_map('strval', (array)($vote['option_ids'] ?? []));
        foreach ($selected as $optionId) if (isset($totals[$optionId])) $totals[$optionId]++;
        if ($userId > 0 && (int)($vote['user_id'] ?? 0) === $userId) { $myVoted = true; $myVote = $selected; }
    }
    $endsAt = trim((string)($poll['ends_at'] ?? ''));
    $closed = $endsAt !== '' && strtotime($endsAt) <= time();
    $choices = [];
    $totalChoices = array_sum($totals);
    foreach ($options as $option) {
        $id = (string)($option['id'] ?? '');
        $count = (int)($totals[$id] ?? 0);
        $choices[] = [
            'id' => $id,
            'text' => (string)($option['text'] ?? ''),
            'votes' => $count,
            'percent' => $totalChoices > 0 ? (int)round($count / $totalChoices * 100) : 0,
        ];
    }
    return [
        'post_id' => $postId, 'title' => (string)($poll['title'] ?? ''), 'options' => $choices,
        'allow_multiple' => !empty($poll['allow_multiple']), 'allow_change' => !empty($poll['allow_change']),
        'ends_at' => $endsAt, 'closed' => $closed, 'voter_count' => $voterCount,
        'voted' => $myVoted, 'my_vote' => $myVote,
        'can_vote' => $userId > 0 && !$closed && (!$myVoted || !empty($poll['allow_change'])),
        'show_results' => $myVoted || $closed || $userId <= 0,
    ];
}

function getWeeklyRecap(int $userId, string $week = ''): array {
    $now = new DateTimeImmutable('now');
    if ($week === '') $week = $now->format('o-\WW');
    if (!preg_match('/^(\d{4})-W(\d{2})$/', $week, $parts)) $week = $now->format('o-\WW');
    $year = (int)substr($week, 0, 4);
    $weekNumber = (int)substr($week, 6, 2);
    if ($year < 2015 || $year > (int)$now->format('o') + 1 || $weekNumber < 1 || $weekNumber > 53) {
        $start = $now->modify('monday this week')->setTime(0, 0, 0);
        $week = $start->format('o-\\WW');
        $year = (int)$start->format('o');
        $weekNumber = (int)$start->format('W');
    }
    $start = (new DateTimeImmutable())->setISODate($year, $weekNumber, 1)->setTime(0, 0, 0);
    if ($start->format('o-\WW') !== $week || $start > $now->modify('monday this week')) {
        $start = $now->modify('monday this week')->setTime(0, 0, 0);
        $week = $start->format('o-\WW');
    }
    $end = $start->modify('+1 week');
    $signatureParts = [];
    foreach (['posts.json', 'comments.json', 'likes.json', 'subreddits.json'] as $file) {
        $path = DATA_DIR . $file;
        $signatureParts[] = is_file($path) ? (string)filemtime($path) . ':' . (string)filesize($path) : '0:0';
    }
    $signature = hash('sha256', implode('|', $signatureParts) . '|' . getLang());
    $cache = readData('weekly_recap_cache.json');
    $cacheKey = $userId . ':' . $week;
    if (!empty($cache[$cacheKey]) && ($cache[$cacheKey]['signature'] ?? '') === $signature) return $cache[$cacheKey]['data'];

    $posts = socialReadJson('posts.json');
    $comments = socialReadJson('comments.json');
    $likes = socialReadJson('likes.json');
    $subreddits = socialReadJson('subreddits.json');
    if ($posts === null || $comments === null || $likes === null || $subreddits === null) {
        return [
            'week' => $week, 'start' => $start->format('Y-m-d'), 'end' => $end->modify('-1 day')->format('Y-m-d'),
            'posts' => 0, 'comments' => 0, 'likes_received' => 0, 'replies_received' => 0,
            'active_days' => 0, 'subreddits' => 0, 'top_subreddit' => '', 'data_available' => false,
        ];
    }
    $ownPostIds = [];
    $ownCommentIds = [];
    $parentAuthors = [];
    foreach ($posts as $post) if ((int)($post['author_id'] ?? 0) === $userId) $ownPostIds[(int)$post['id']] = $post;
    foreach ($comments as $comment) {
        $parentAuthors[(int)($comment['id'] ?? 0)] = (int)($comment['author_id'] ?? 0);
        if ((int)($comment['author_id'] ?? 0) === $userId) $ownCommentIds[(int)$comment['id']] = $comment;
    }
    $inWeek = static function ($value) use ($start, $end): bool {
        $ts = strtotime((string)$value);
        return $ts !== false && $ts >= $start->getTimestamp() && $ts < $end->getTimestamp();
    };
    $createdPosts = array_filter($ownPostIds, static fn($post) => $inWeek($post['created_at'] ?? ''));
    $createdComments = array_filter($ownCommentIds, static fn($comment) => $inWeek($comment['created_at'] ?? ''));
    $postOwner = [];
    foreach ($posts as $post) $postOwner[(int)($post['id'] ?? 0)] = (int)($post['author_id'] ?? 0);
    $replyCount = 0;
    foreach ($comments as $comment) {
        if (!$inWeek($comment['created_at'] ?? '') || (int)($comment['author_id'] ?? 0) === $userId) continue;
        $parentId = (int)($comment['parent_id'] ?? 0);
        $postAuthorId = $postOwner[(int)($comment['post_id'] ?? 0)] ?? 0;
        if (($parentId > 0 && ($parentAuthors[$parentId] ?? 0) === $userId) || $postAuthorId === $userId) $replyCount++;
    }
    $commentOwner = [];
    foreach ($comments as $comment) $commentOwner[(int)($comment['id'] ?? 0)] = (int)($comment['author_id'] ?? 0);
    $receivedLikes = 0;
    $activityDays = [];
    $subredditActivity = [];
    foreach ($createdPosts as $post) {
        $day = substr((string)($post['created_at'] ?? ''), 0, 10); if ($day !== '') $activityDays[$day] = true;
        $sub = (string)($post['category'] ?? ''); if ($sub !== '') $subredditActivity[$sub] = ($subredditActivity[$sub] ?? 0) + 1;
    }
    $postCategory = [];
    foreach ($posts as $post) $postCategory[(int)($post['id'] ?? 0)] = (string)($post['category'] ?? '');
    foreach ($createdComments as $comment) {
        $day = substr((string)($comment['created_at'] ?? ''), 0, 10); if ($day !== '') $activityDays[$day] = true;
        $sub = $postCategory[(int)($comment['post_id'] ?? 0)] ?? ''; if ($sub !== '') $subredditActivity[$sub] = ($subredditActivity[$sub] ?? 0) + 1;
    }
    foreach ($likes as $like) {
        if (!$inWeek($like['created_at'] ?? '')) continue;
        $type = (string)($like['target_type'] ?? '');
        $targetId = (int)($like['target_id'] ?? 0);
        $owner = $type === 'post' ? ($postOwner[$targetId] ?? 0) : ($type === 'comment' ? ($commentOwner[$targetId] ?? 0) : 0);
        if ($owner === $userId) $receivedLikes++;
        if ((int)($like['user_id'] ?? 0) === $userId) {
            $day = substr((string)($like['created_at'] ?? ''), 0, 10); if ($day !== '') $activityDays[$day] = true;
        }
    }
    arsort($subredditActivity);
    $activeSubreddit = '';
    if ($subredditActivity) {
        $activeId = (string)array_key_first($subredditActivity);
        foreach ($subreddits as $sub) if ((string)($sub['id'] ?? '') === $activeId) { $suffix = getLang() === 'en' ? '_en' : (getLang() === 'ro' ? '_ro' : ''); $activeSubreddit = (string)($sub['name' . $suffix] ?? $sub['name_en'] ?? $sub['name'] ?? $activeId); break; }
        if ($activeSubreddit === '') $activeSubreddit = $activeId;
    }
    $data = [
        'week' => $week, 'start' => $start->format('Y-m-d'), 'end' => $end->modify('-1 day')->format('Y-m-d'),
        'posts' => count($createdPosts), 'comments' => count($createdComments), 'likes_received' => $receivedLikes,
        'replies_received' => $replyCount, 'active_days' => count($activityDays),
        'subreddits' => count($subredditActivity), 'top_subreddit' => $activeSubreddit,
        'data_available' => true,
    ];
    $cache[$cacheKey] = ['signature' => $signature, 'data' => $data, 'cached_at' => time()];
    if (count($cache) > 500) {
        uasort($cache, static fn($a, $b) => (int)($b['cached_at'] ?? 0) <=> (int)($a['cached_at'] ?? 0));
        $cache = array_slice($cache, 0, 500, true);
    }
    socialJsonWrite('weekly_recap_cache.json', $cache);
    return $data;
}
