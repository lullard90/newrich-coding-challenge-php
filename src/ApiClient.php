<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

class ApiClient
{
    public function __construct(private readonly string $baseUrl)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchItems(
        string $filter = 'all',
        string $sort = 'name',
        string $direction = 'asc',
        string $search = ''
    ): array {
        $query = http_build_query(array_filter([
            'filter'    => $filter,
            'sort'      => $sort,
            'direction' => $direction,
            'search'    => $search,
        ], fn($v) => $v !== ''));

        $url = $this->baseUrl . ($query !== '' ? '?' . $query : '');

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);

        $response = curl_exec($ch);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new RuntimeException('API request failed: ' . $error);
        }

        $decoded = json_decode((string) $response, true);

        if (! is_array($decoded)) {
            throw new RuntimeException('Invalid JSON response from API');
        }

        return $decoded;
    }
}
