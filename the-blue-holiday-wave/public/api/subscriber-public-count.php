<?php
declare(strict_types=1);

/** Same total the home-page counter uses (max of Render + Bluehost list). */
function fetch_json_count(string $url): ?int
{
    $ctx = stream_context_create([
        'http' => [
            'timeout' => 10,
            'header' => "Accept: application/json\r\n",
        ],
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
        ],
    ]);
    $raw = @file_get_contents($url, false, $ctx);
    if ($raw === false || $raw === '' || $raw[0] === '<') {
        return null;
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return null;
    }
    $value = $data['count'] ?? $data['subscriberCount'] ?? $data['subscribers'] ?? null;
    if (is_numeric($value)) {
        $n = (int) $value;
        return $n >= 0 ? $n : null;
    }
    return null;
}

function public_subscriber_count(): ?int
{
    $sources = [
        'https://the-blue-wave.onrender.com/api/subscriber-count',
        'https://www.thebluewavefans.com/thebluewave-subscribers/count.php',
    ];
    $counts = [];
    foreach ($sources as $source) {
        $n = fetch_json_count($source);
        if ($n !== null && $n >= 1000) {
            $counts[] = $n;
        }
    }
    if ($counts === []) {
        return null;
    }
    return max($counts);
}