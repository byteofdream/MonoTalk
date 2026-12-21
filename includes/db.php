<?php
/**
 * MonoTalk - JSON файловое хранилище
 * Работа с данными через JSON файлы
 */

define('DATA_DIR', __DIR__ . '/../data/');

/**
 * Чтение данных из JSON файла
 */
function readData(string $file): array {
    $path = DATA_DIR . $file;
    if (!file_exists($path)) {
        return [];
    }
    $content = file_get_contents($path);
    $data = json_decode($content, true);
    return is_array($data) ? $data : [];
}

/**
 * Запись данных в JSON файл
 */
function writeData(string $file, array $data): bool {
    if (!is_dir(DATA_DIR) && !mkdir(DATA_DIR, 0755, true) && !is_dir(DATA_DIR)) return false;
    $lock = fopen(DATA_DIR . '.' . basename($file) . '.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) {
        if (is_resource($lock)) fclose($lock);
        return false;
    }
    try {
        return writeDataAtomicUnlocked($file, $data);
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

/** Write a JSON file by replacing it atomically. Caller must hold its data lock. */
function writeDataAtomicUnlocked(string $file, array $data): bool {
    $path = DATA_DIR . $file;
    $dir = dirname($path);
    if (!is_dir($dir)) {
        if (!mkdir($dir, 0755, true) && !is_dir($dir)) return false;
    }
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) return false;
    $tmp = $path . '.' . bin2hex(random_bytes(6)) . '.tmp.json';
    if (file_put_contents($tmp, $json, LOCK_EX) === false) return false;
    if (!rename($tmp, $path)) {
        if (is_file($tmp)) unlink($tmp);
        return false;
    }
    return true;
}

/** Lock a JSON file across its read/modify/write cycle. The callback mutates its array argument. */
function updateDataLocked(string $file, callable $mutator): bool {
    if (!is_dir(DATA_DIR) && !mkdir(DATA_DIR, 0755, true) && !is_dir(DATA_DIR)) return false;
    $lock = fopen(DATA_DIR . '.' . basename($file) . '.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX)) {
        if (is_resource($lock)) fclose($lock);
        return false;
    }
    try {
        $data = readData($file);
        $changed = $mutator($data);
        if ($changed === false) return true;
        return writeDataAtomicUnlocked($file, $data);
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

/**
 * Получить следующий ID для сущности
 */
function getNextId(string $file, string $idKey = 'id'): int {
    $data = readData($file);
    if (empty($data)) return 1;
    $ids = array_column($data, $idKey);
    $ids = array_filter($ids, 'is_numeric');
    return $ids ? (max($ids) + 1) : 1;
}
