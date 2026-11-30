<?php
declare(strict_types=1);

const HOLIDAY_SUBSCRIBER_BASELINE_DEFAULT = 12656;

function is_test_subscriber_email(string $email): bool
{
    $email = strtolower(trim($email));
    $tests = [
        'madmax.zebra@gmail.com',
        'madmax@zebra-onlinedesign.com',
        'madmax1@zebra-onlinedesign.com',
        'bluenation@thebluewavefans.com',
        'verify-test@thebluewavefans.com',
        'welcome-diagnostic-test@example.com',
        'welcome-diagnostic-test2@example.com',
    ];
    if (in_array($email, $tests, true)) {
        return true;
    }
    return str_ends_with($email, '@example.com') || str_ends_with($email, '@thebluewavefans.com');
}

/** Launch list size (editable via holiday-subscriber-baseline.txt on the server). */
function holiday_subscriber_baseline(): int
{
    $path = data_dir() . '/holiday-subscriber-baseline.txt';
    if (is_file($path)) {
        $n = (int) trim((string) @file_get_contents($path));
        if ($n >= 1000) {
            return $n;
        }
    }
    return HOLIDAY_SUBSCRIBER_BASELINE_DEFAULT;
}

function holiday_since_launch_path(): string
{
    return data_dir() . '/holiday-subscribers-since-launch.json';
}

/**
 * @return list<string>
 */
function holiday_since_launch_emails(): array
{
    $path = holiday_since_launch_path();
    if (!is_file($path)) {
        return [];
    }
    $data = json_decode((string) @file_get_contents($path), true);
    if (!is_array($data)) {
        return [];
    }
    $raw = $data['emails'] ?? $data;
    if (!is_array($raw)) {
        return [];
    }
    $out = [];
    foreach ($raw as $row) {
        if (is_string($row)) {
            $e = strtolower(trim($row));
        } elseif (is_array($row)) {
            $e = strtolower(trim((string) ($row['email'] ?? '')));
        } else {
            continue;
        }
        if ($e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL) && !is_test_subscriber_email($e)) {
            $out[$e] = true;
        }
    }
    return array_keys($out);
}

function holiday_since_launch_count(): int
{
    return count(holiday_since_launch_emails());
}

/** True when this signup adds exactly +1 to the public counter (unique real email on the holiday page). */
function record_holiday_subscriber_signup(string $email): bool
{
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || is_test_subscriber_email($email)) {
        return false;
    }
    $path = holiday_since_launch_path();
    $dir = data_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
        return false;
    }
    $handle = @fopen($path, 'c+');
    if ($handle === false || !flock($handle, LOCK_EX)) {
        return false;
    }
    $raw = stream_get_contents($handle);
    $data = $raw ? json_decode($raw, true) : [];
    if (!is_array($data)) {
        $data = [];
    }
    $emails = [];
    foreach (($data['emails'] ?? []) as $row) {
        if (is_string($row)) {
            $e = strtolower(trim($row));
        } elseif (is_array($row)) {
            $e = strtolower(trim((string) ($row['email'] ?? '')));
        } else {
            continue;
        }
        if ($e !== '' && !is_test_subscriber_email($e)) {
            $emails[$e] = gmdate('c');
        }
    }
    if (isset($emails[$email])) {
        flock($handle, LOCK_UN);
        fclose($handle);
        return false;
    }
    $emails[$email] = gmdate('c');
    $list = [];
    foreach ($emails as $addr => $at) {
        $list[] = ['email' => $addr, 'createdAt' => $at];
    }
    $payload = json_encode(['emails' => $list], JSON_UNESCAPED_UNICODE);
    if ($payload === false) {
        flock($handle, LOCK_UN);
        fclose($handle);
        return false;
    }
    ftruncate($handle, 0);
    rewind($handle);
    fwrite($handle, $payload);
    fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);
    return true;
}

/** Number shown on the home page: baseline + unique real signups since launch (not tied to Render max). */
function public_subscriber_count_display(): int
{
    return holiday_subscriber_baseline() + holiday_since_launch_count();
}