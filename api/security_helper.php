<?php
/**
 * Shared lightweight security helpers (rate limiting + audit logging)
 * Safe to include from both api/ and admin/ without starting a session.
 */

function hayatt_site_root(): string {
    return dirname(__DIR__);
}

function hayatt_client_ip(): string {
    return (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function hayatt_ensure_storage(): string {
    $dir = hayatt_site_root() . '/storage';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $ht = $dir . '/.htaccess';
    if (!file_exists($ht)) file_put_contents($ht, "Require all denied\n");
    return $dir;
}

function hayatt_log_security(string $event, string $detail = '', string $level = 'info', ?string $actor = null): void {
    $dir = hayatt_ensure_storage();
    $file = $dir . '/security.jsonl';
    // Auto-rotate if log exceeds 1 MB so disk cannot be flooded by bot traffic
    if (is_file($file) && filesize($file) > 1024 * 1024) {
        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (is_array($lines) && count($lines) > 1000) {
            file_put_contents($file, implode(PHP_EOL, array_slice($lines, -1000)) . PHP_EOL, LOCK_EX);
        }
    }
    $row = [
        'timestamp' => date('c'),
        'level'     => $level,
        'event'     => $event,
        'actor'     => $actor ?? ($_SESSION['hayatt_admin_user'] ?? 'guest'),
        'ip'        => hayatt_client_ip(),
        'detail'    => mb_substr($detail, 0, 500),
    ];
    file_put_contents($file, json_encode($row, JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);
}

function hayatt_rate_load(): array {
    $file = hayatt_ensure_storage() . '/rate_limits.json';
    if (!file_exists($file)) return [];
    $data = json_decode(file_get_contents($file), true);
    return is_array($data) ? $data : [];
}

function hayatt_rate_save(array $data): void {
    // Prune stale buckets if file grows large
    if (count($data) > 500) {
        $now = time();
        foreach ($data as $k => $hits) {
            $fresh = array_values(array_filter((array)$hits, fn($ts) => is_int($ts) && ($now - $ts) < 3600));
            if ($fresh) $data[$k] = $fresh;
            else unset($data[$k]);
        }
    }
    $file = hayatt_ensure_storage() . '/rate_limits.json';
    file_put_contents($file, json_encode($data, JSON_UNESCAPED_SLASHES), LOCK_EX);
}

/**
 * Returns ['allowed' => bool, 'retry_after' => int, 'count' => int]
 */
function hayatt_rate_check(string $bucket, string $key, int $maxHits, int $windowSec): array {
    $now = time();
    $data = hayatt_rate_load();
    $id = $bucket . ':' . hash('sha256', $key);
    $hits = array_values(array_filter($data[$id] ?? [], fn($ts) => is_int($ts) && ($now - $ts) < $windowSec));
    if (count($hits) >= $maxHits) {
        $oldest = min($hits);
        $retry = max(1, $windowSec - ($now - $oldest));
        return ['allowed' => false, 'retry_after' => $retry, 'count' => count($hits)];
    }
    return ['allowed' => true, 'retry_after' => 0, 'count' => count($hits)];
}

function hayatt_rate_hit(string $bucket, string $key, int $windowSec): int {
    $now = time();
    $data = hayatt_rate_load();
    $id = $bucket . ':' . hash('sha256', $key);
    $hits = array_values(array_filter($data[$id] ?? [], fn($ts) => is_int($ts) && ($now - $ts) < $windowSec));
    $hits[] = $now;
    $data[$id] = $hits;
    hayatt_rate_save($data);
    return count($hits);
}

function hayatt_rate_clear(string $bucket, string $key): void {
    $data = hayatt_rate_load();
    $id = $bucket . ':' . hash('sha256', $key);
    if (isset($data[$id])) {
        unset($data[$id]);
        hayatt_rate_save($data);
    }
}

function hayatt_csv_safe($val): string {
    $s = (string)$val;
    if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $s;
    }
    return $s;
}
