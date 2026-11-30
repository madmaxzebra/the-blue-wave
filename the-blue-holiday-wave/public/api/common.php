<?php
declare(strict_types=1);

// Shared helpers for the reviews, claims and owner server files.

/**
 * Only this website (same host) may call the server. Other sites, for example the mobile app,
 * must be listed in config.php under ALLOWED_ORIGINS. No Origin header means a plain
 * address-bar or server call, which is fine for reading.
 */
function origin_allowed(array $config): bool
{
    $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($origin === '') {
        return true;
    }
    $host = (string) parse_url($origin, PHP_URL_HOST);
    $port = parse_url($origin, PHP_URL_PORT);
    $originHost = $host . ($port ? ':' . $port : '');
    if ($originHost !== '' && strcasecmp($originHost, (string) ($_SERVER['HTTP_HOST'] ?? '')) === 0) {
        return true;
    }
    $list = $config['ALLOWED_ORIGINS'] ?? [];
    return is_array($list) && in_array($origin, $list, true);
}

/** Sends the standard JSON headers, loads config.php, and refuses other websites. Returns the config. */
function api_boot(): array
{
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    header('Vary: Origin');

    $config = is_file(__DIR__ . '/config.php') ? (include __DIR__ . '/config.php') : [];
    if (!is_array($config)) {
        $config = [];
    }

    if (!origin_allowed($config)) {
        http_response_code(403);
        echo json_encode(['error' => 'This website is not allowed to use this service.']);
        exit;
    }

    $requestOrigin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($requestOrigin !== '') {
        header('Access-Control-Allow-Origin: ' . $requestOrigin);
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Headers: content-type, x-csrf');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    }

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
    return $config;
}

const MAX_BODY_BYTES = 8000;
const REVIEWS_KEPT = 2000;

function text_length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value) : (int) preg_match_all('/./su', $value);
}

function text_cut(string $value, int $max): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $max);
    }
    preg_match_all('/./su', $value, $m);
    return implode('', array_slice($m[0], 0, $max));
}

function fail(int $status, string $message): never
{
    http_response_code($status);
    echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

/** App root (holidayseason/), one level above api/. */
function app_root(): string
{
    return dirname(__DIR__);
}

/** Full repo checkout with PHP API; not a single-folder static publish. */
function in_tree_storage_allowed(string $holidayRoot): bool
{
    return is_file($holidayRoot . '/package.json') && is_dir($holidayRoot . '/server');
}

/**
 * All folders that may still hold claims from an older upload (api/data, bhw-private, etc.).
 *
 * @return list<string>
 */
function data_dir_legacy_candidates(): array
{
    $holidayRoot = app_root();
    $parent = dirname($holidayRoot);
    $out = [__DIR__ . '/data'];
    if (in_array(basename($parent), ['public_html', 'www', 'httpdocs', 'htdocs'], true)) {
        $out[] = dirname($parent) . '/bhw-private/community';
    }
    if (in_tree_storage_allowed($holidayRoot)) {
        $out[] = $holidayRoot . '/storage/community';
    }
    $out[] = $holidayRoot . '/public/api/data';
    $unique = [];
    foreach ($out as $path) {
        if ($path !== '' && !in_array($path, $unique, true)) {
            $unique[] = $path;
        }
    }
    return $unique;
}

/** @return array<int, array<string, mixed>> */
function read_json_list_file(string $path): array
{
    if (!is_file($path)) {
        return [];
    }
    $list = json_decode((string) @file_get_contents($path), true);
    return is_array($list) ? $list : [];
}

/**
 * Merge list JSON from legacy folders into the canonical dir so admin and claims agree.
 *
 * @param list<string> $legacyDirs
 */
function merge_data_dir_legacy(string $canonical, array $legacyDirs): void
{
    $listNames = ['claims', 'reviews', 'owners'];
    foreach ($listNames as $name) {
        $destPath = $canonical . '/' . $name . '.json';
        $byId = [];
        foreach (read_json_list_file($destPath) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $id = (string) ($row['id'] ?? '');
            if ($id !== '') {
                $byId[$id] = $row;
            }
        }
        foreach ($legacyDirs as $legacy) {
            if ($legacy === $canonical || !is_dir($legacy)) {
                continue;
            }
            foreach (read_json_list_file($legacy . '/' . $name . '.json') as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $id = (string) ($row['id'] ?? '');
                if ($id === '') {
                    continue;
                }
                if (!isset($byId[$id])) {
                    $byId[$id] = $row;
                }
            }
        }
        $out = array_values($byId);
        if ($out !== [] || is_file($destPath)) {
            @file_put_contents(
                $destPath,
                json_encode($out, JSON_UNESCAPED_UNICODE),
                LOCK_EX,
            );
        }
    }

    foreach ($legacyDirs as $legacy) {
        if ($legacy === $canonical || !is_dir($legacy)) {
            continue;
        }
        $salt = $legacy . '/.salt';
        $destSalt = $canonical . '/.salt';
        if (is_file($salt) && !is_file($destSalt)) {
            @copy($salt, $destSalt);
        }
        foreach (glob($legacy . '/*') ?: [] as $file) {
            if (!is_file($file)) {
                continue;
            }
            $base = basename($file);
            if (str_ends_with($base, '.json') || $base === '.salt' || $base === 'mail.log') {
                continue;
            }
            $dest = $canonical . '/' . $base;
            if (!is_file($dest)) {
                @rename($file, $dest);
            }
        }
    }

    $guard = $canonical . '/.htaccess';
    if (!is_file($guard)) {
        @file_put_contents($guard, "Require all denied\nDeny from all\n");
    }
    $apiDataGuard = __DIR__ . '/data/.htaccess';
    if (is_dir(__DIR__ . '/data') && !is_file($apiDataGuard)) {
        @file_put_contents($apiDataGuard, "Require all denied\nDeny from all\n");
    }
}

/**
 * Sensitive JSON (claims, reviews, owner accounts) lives outside the web root when possible,
 * never under a URL path such as /api/data/.
 */
function data_dir(): string
{
    static $resolved = null;
    if ($resolved !== null) {
        return $resolved;
    }

    $configFile = __DIR__ . '/config.php';
    $config = is_file($configFile) ? (include $configFile) : [];
    if (!is_array($config)) {
        $config = [];
    }

    if (!empty($config['DATA_DIR']) && is_string($config['DATA_DIR'])) {
        $dir = $config['DATA_DIR'];
    } else {
        $holidayRoot = app_root();
        $parent = dirname($holidayRoot);
        if (in_array(basename($parent), ['public_html', 'www', 'httpdocs', 'htdocs'], true)) {
            $dir = dirname($parent) . '/bhw-private/community';
        } elseif (in_tree_storage_allowed($holidayRoot)) {
            $dir = $holidayRoot . '/storage/community';
        } else {
            $dir = __DIR__ . '/data';
        }
    }

    if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
        fail(500, 'Storage is not available.');
    }
    @chmod($dir, 0750);

    $legacyDirs = data_dir_legacy_candidates();
    if (!empty($config['DATA_DIR']) && is_string($config['DATA_DIR'])) {
        $legacyDirs[] = $config['DATA_DIR'];
    }
    $legacyDirs = array_values(array_unique(array_filter($legacyDirs)));
    merge_data_dir_legacy($dir, $legacyDirs);

    $resolved = $dir;
    return $resolved;
}

/** Read-modify-write a JSON list under an exclusive lock. */
function mutate(string $name, callable $change): mixed
{
    $path = data_dir() . '/' . $name . '.json';
    $handle = @fopen($path, 'c+');
    if ($handle === false || !flock($handle, LOCK_EX)) {
        fail(500, 'Storage is busy, please try again.');
    }
    $raw = stream_get_contents($handle);
    $list = $raw ? json_decode($raw, true) : [];
    if (!is_array($list)) {
        $list = [];
    }
    $result = $change($list);
    ftruncate($handle, 0);
    rewind($handle);
    fwrite($handle, json_encode($list, JSON_UNESCAPED_UNICODE));
    fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);
    return $result;
}

function read_list(string $name): array
{
    $path = data_dir() . '/' . $name . '.json';
    if (!is_file($path)) {
        return [];
    }
    $list = json_decode((string) @file_get_contents($path), true);
    return is_array($list) ? $list : [];
}

/** Append-only server mail log (api/data/mail.log). Not in git. */
function mail_log(string $line): void
{
    $path = data_dir() . '/mail.log';
    $row = gmdate('c') . ' ' . preg_replace('/\s+/u', ' ', trim($line)) . "\n";
    @file_put_contents($path, $row, FILE_APPEND | LOCK_EX);
}

function mail_log_tail(int $lines = 12): array
{
    $path = data_dir() . '/mail.log';
    if (!is_file($path)) {
        return [];
    }
    $all = @file($path, FILE_IGNORE_NEW_LINES);
    if (!is_array($all)) {
        return [];
    }
    return array_slice($all, -$lines);
}

function claim_status(mixed $status): string
{
    $s = is_string($status) ? strtolower(trim($status)) : 'pending';
    return in_array($s, ['pending', 'approved', 'denied'], true) ? $s : 'pending';
}

/** A unique, easy-to-read claim number such as BHW-26-7F3A9C. Checked against every claim so far. */
function new_claim_number(): string
{
    $taken = array_column(read_list('claims'), 'number');
    do {
        $number = 'BHW-' . gmdate('y') . '-' . strtoupper(bin2hex(random_bytes(3)));
    } while (in_array($number, $taken, true));
    return $number;
}

function body(int $max = MAX_BODY_BYTES): array
{
    $raw = file_get_contents('php://input', false, null, 0, $max + 1);
    if ($raw === false || strlen($raw) > $max) {
        fail(413, 'That message is too long.');
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function clean(mixed $value, int $max): string
{
    if (!is_string($value)) {
        return '';
    }
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    $value = trim(preg_replace('/[ \t]+/u', ' ', $value) ?? '');
    return text_cut($value, $max);
}

function one_line(string $value): string
{
    return trim(preg_replace('/\s+/u', ' ', $value) ?? '');
}

function partner_id(mixed $value): string
{
    $id = is_string($value) ? strtolower(trim($value)) : '';
    if (!preg_match('/^[a-z0-9][a-z0-9-]{0,59}$/', $id)) {
        fail(400, 'Unknown page.');
    }
    return $id;
}

function visitor_hash(): string
{
    $saltFile = data_dir() . '/.salt';
    if (!is_file($saltFile)) {
        @file_put_contents($saltFile, bin2hex(random_bytes(16)));
    }
    $salt = (string) @file_get_contents($saltFile);
    return hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . $salt);
}

/** A short-lived signed code the page asks for when the form opens. A script that posts blindly has none. */
function form_token(): string
{
    $issued = (string) time();
    $saltFile = data_dir() . '/.salt';
    visitor_hash();
    $secret = (string) @file_get_contents($saltFile);
    return $issued . '.' . hash_hmac('sha256', $issued, $secret);
}

function form_token_ok(mixed $token): bool
{
    if (!is_string($token) || !preg_match('/^(\d{9,12})\.([a-f0-9]{64})$/', $token, $m)) {
        return false;
    }
    visitor_hash();
    $secret = (string) @file_get_contents(data_dir() . '/.salt');
    if (!hash_equals(hash_hmac('sha256', $m[1], $secret), $m[2])) {
        return false;
    }
    $age = time() - (int) $m[1];
    return $age >= 2 && $age <= 43200;
}

function too_many(string $bucket, int $limit, int $windowSeconds, string $who): bool
{
    return (bool) mutate('ratelimit', function (array &$list) use ($bucket, $limit, $windowSeconds, $who) {
        $now = time();
        foreach ($list as $key => $times) {
            $list[$key] = array_values(array_filter($times, fn ($t) => $t > $now - 86400));
            if (!$list[$key]) {
                unset($list[$key]);
            }
        }
        $key = $bucket . ':' . $who;
        $recent = array_filter($list[$key] ?? [], fn ($t) => $t > $now - $windowSeconds);
        if (count($recent) >= $limit) {
            return true;
        }
        $list[$key][] = $now;
        return false;
    });
}

/**
 * Every folder that may hold claims, owners, or content (canonical + legacy copies).
 *
 * @return list<string>
 */
function all_community_storage_dirs(): array
{
    $canonical = data_dir();
    $dirs = [$canonical];
    foreach (data_dir_legacy_candidates() as $legacy) {
        if ($legacy !== '' && $legacy !== $canonical && !in_array($legacy, $dirs, true)) {
            $dirs[] = $legacy;
        }
    }
    return $dirs;
}

/** @param callable(array<string, mixed>|array<int, mixed>&): void $change */
function rewrite_json_store(string $dir, string $name, callable $change): void
{
    if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
        return;
    }
    $path = $dir . '/' . $name . '.json';
    $raw = is_file($path) ? (string) @file_get_contents($path) : '';
    $data = $raw !== '' ? json_decode($raw, true) : [];
    if (!is_array($data)) {
        $data = [];
    }
    $change($data);
    @file_put_contents($path, json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX);
}

function delete_dir_recursive(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $items = scandir($dir);
    if (!is_array($items)) {
        return;
    }
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $path = $dir . '/' . $item;
        if (is_dir($path)) {
            delete_dir_recursive($path);
        } else {
            @unlink($path);
        }
    }
    @rmdir($dir);
}

/**
 * Full reset for one partner page: all claims, owner login, content overrides, uploads — every storage folder.
 *
 * @return array{partner:string,claimsRemoved:int,dirs:int}
 */
function reset_partner_for_new_claim(string $partner): array
{
    $partner = partner_id($partner);
    if ($partner === '') {
        fail(400, 'Unknown page.');
    }
    $claimsRemoved = 0;
    foreach (all_community_storage_dirs() as $dir) {
        rewrite_json_store($dir, 'claims', function (array &$list) use ($partner, &$claimsRemoved): void {
            if (!array_is_list($list)) {
                return;
            }
            $before = count($list);
            $list = array_values(array_filter($list, static function ($row) use ($partner) {
                return is_array($row) && ($row['partner'] ?? '') !== $partner;
            }));
            $claimsRemoved += $before - count($list);
        });
        rewrite_json_store($dir, 'owners', function (array &$list) use ($partner): void {
            if (!array_is_list($list)) {
                return;
            }
            $list = array_values(array_filter($list, static function ($row) use ($partner) {
                return is_array($row) && ($row['partner'] ?? '') !== $partner;
            }));
        });
        rewrite_json_store($dir, 'content', function (array &$map) use ($partner): void {
            unset($map[$partner]);
        });
    }
    $uploadDir = __DIR__ . '/uploads/' . $partner;
    delete_dir_recursive($uploadDir);
    return ['partner' => $partner, 'claimsRemoved' => $claimsRemoved, 'dirs' => count(all_community_storage_dirs())];
}

