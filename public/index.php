<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\ApiClient;
use App\ItemCollection;

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

$upstreamUrl = getenv('UPSTREAM_API_URL') ?: 'http://localhost:8001';

$client = new ApiClient($upstreamUrl);

try {
    $raw = $client->fetchItems();
} catch (RuntimeException $e) {
    http_response_code(502);
    echo json_encode(['error' => $e->getMessage()]);
    exit;
}

$allowedSortFields = ['name', 'active'];

$filter    = $_GET['filter']    ?? 'all';
$sort      = in_array($_GET['sort'] ?? 'name', $allowedSortFields, true) ? ($_GET['sort'] ?? 'name') : 'name';
$direction = ($_GET['direction'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
$search    = $_GET['search']    ?? '';

$results = (new ItemCollection($raw))
    ->filterByStatus($filter)
    ->search($search)
    ->sortBy($sort, $direction)
    ->toArray();

echo json_encode(array_values($results));
