<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/common.php';
require_once __DIR__ . '/subscriber-public-count.php';

api_boot();

$count = public_subscriber_count_display();
echo json_encode(
    ['ok' => true, 'count' => $count, 'subscriberCount' => $count],
    JSON_UNESCAPED_UNICODE,
);