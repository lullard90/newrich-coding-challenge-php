<?php

declare(strict_types=1);

namespace App;

class ItemCollection
{
    /** @var array<int, array<string, mixed>> */
    private array $items;

    /**
     * @param array<int, array<string, mixed>> $items
     */
    public function __construct(array $items)
    {
        $this->items = $items;
    }

    public function filterByStatus(string $filter): self
    {
        if ($filter === 'active') {
            $filtered = array_values(array_filter($this->items, fn($i) => $i['active'] === true));
        } elseif ($filter === 'inactive') {
            $filtered = array_values(array_filter($this->items, fn($i) => $i['active'] === false));
        } else {
            $filtered = $this->items;
        }

        return new self($filtered);
    }

    public function search(string $term): self
    {
        if ($term === '') {
            return $this;
        }

        $filtered = array_values(array_filter(
            $this->items,
            fn($i) => stripos($i['name'], $term) !== false
        ));

        return new self($filtered);
    }

    public function sortBy(string $field, string $direction = 'asc'): self
    {
        $items = $this->items;
        $dir   = $direction === 'desc' ? -1 : 1;

        usort($items, function (array $a, array $b) use ($field, $dir): int {
            if ($field === 'active') {
                return $dir * ($b['active'] <=> $a['active']);
            }

            return $dir * strcasecmp($a['name'], $b['name']);
        });

        return new self($items);
    }

    /**
     * @return list<string>
     */
    public function activeNames(): array
    {
        return array_values(array_map(
            fn($i) => strtoupper($i['name']),
            array_filter($this->items, fn($i) => $i['active'] === true)
        ));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function toArray(): array
    {
        return $this->items;
    }

    public function count(): int
    {
        return count($this->items);
    }
}
