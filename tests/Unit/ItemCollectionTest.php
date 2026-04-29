<?php

declare(strict_types=1);

use App\ItemCollection;

$fixtures = [
    ['name' => 'Alice',   'active' => true],
    ['name' => 'Bob',     'active' => false],
    ['name' => 'Charlie', 'active' => true],
    ['name' => 'Diana',   'active' => true],
    ['name' => 'Eve',     'active' => false],
];

test('returns all items when filter is all', function () use ($fixtures) {
    $collection = new ItemCollection($fixtures);

    expect($collection->filterByStatus('all')->count())->toBe(5);
});

test('filters to only active items', function () use ($fixtures) {
    $collection = new ItemCollection($fixtures);
    $result     = $collection->filterByStatus('active')->toArray();

    expect($result)->toHaveCount(3)
        ->and(array_column($result, 'name'))->toBe(['Alice', 'Charlie', 'Diana']);
});

test('filters to only inactive items', function () use ($fixtures) {
    $collection = new ItemCollection($fixtures);
    $result     = $collection->filterByStatus('inactive')->toArray();

    expect($result)->toHaveCount(2)
        ->and(array_column($result, 'name'))->toBe(['Bob', 'Eve']);
});

test('search is case-insensitive', function () use ($fixtures) {
    $collection = new ItemCollection($fixtures);
    $result     = $collection->search('ali')->toArray();

    expect($result)->toHaveCount(1)
        ->and($result[0]['name'])->toBe('Alice');
});

test('search returns empty when no match', function () use ($fixtures) {
    $collection = new ItemCollection($fixtures);

    expect($collection->search('zzz')->count())->toBe(0);
});

test('empty search string returns all items', function () use ($fixtures) {
    $collection = new ItemCollection($fixtures);

    expect($collection->search('')->count())->toBe(5);
});

test('sorts by name ascending', function () use ($fixtures) {
    $collection = new ItemCollection($fixtures);
    $names      = array_column($collection->sortBy('name', 'asc')->toArray(), 'name');

    expect($names)->toBe(['Alice', 'Bob', 'Charlie', 'Diana', 'Eve']);
});

test('sorts by name descending', function () use ($fixtures) {
    $collection = new ItemCollection($fixtures);
    $names      = array_column($collection->sortBy('name', 'desc')->toArray(), 'name');

    expect($names)->toBe(['Eve', 'Diana', 'Charlie', 'Bob', 'Alice']);
});

test('sorts by active status with active items first', function () use ($fixtures) {
    $collection = new ItemCollection($fixtures);
    $result     = $collection->sortBy('active', 'asc')->toArray();

    // active=true sorts first (desc of bool value)
    expect($result[0]['active'])->toBeTrue()
        ->and($result[4]['active'])->toBeFalse();
});

test('activeNames returns uppercased names of active items', function () use ($fixtures) {
    $collection = new ItemCollection($fixtures);

    expect($collection->activeNames())->toBe(['ALICE', 'CHARLIE', 'DIANA']);
});

test('chaining filter and sort works correctly', function () use ($fixtures) {
    $collection = new ItemCollection($fixtures);
    $result     = $collection
        ->filterByStatus('active')
        ->sortBy('name', 'desc')
        ->toArray();

    expect(array_column($result, 'name'))->toBe(['Diana', 'Charlie', 'Alice']);
});

test('handles empty collection gracefully', function () {
    $collection = new ItemCollection([]);

    expect($collection->filterByStatus('active')->count())->toBe(0)
        ->and($collection->search('Alice')->count())->toBe(0)
        ->and($collection->sortBy('name')->count())->toBe(0)
        ->and($collection->activeNames())->toBe([]);
});
