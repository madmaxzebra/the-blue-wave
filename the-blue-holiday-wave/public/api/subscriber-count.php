<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/common.php';
require_once __DIR__ . '/subscriber-public-count.php';

// data_dir() so holiday-subscriber-bump.txt resolves on Bluehost.
api_boot();

$best = public_subscriber_count_display();
if ($best === null) {
    http_response_code(503);
    echo json_encode(['ok' => false, 'error' => 'count_unavailable'], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode(
    ['ok' => true, 'count' => $best, 'subscriberCount' => $best],
    JSON_UNESCAPED_UNICODE,
);