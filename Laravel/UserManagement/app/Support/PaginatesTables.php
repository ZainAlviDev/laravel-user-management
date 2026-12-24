<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

trait PaginatesTables
{
    private function page(Builder $query, array $filters, array $columns, callable $format): array
    {
        $column = $columns[$filters['sort'] ?? 'id'] ?? $columns['id'];
        $query->orderBy($column, $filters['dir'] ?? 'desc');
        foreach (array_unique($columns) as $key) {
            if ($key !== $column) {
                $query->orderBy($key);
            }
        }

        $page = $query->paginate((int) ($filters['per_page'] ?? 10));

        return ['rows' => $page->getCollection()->map($format), 'filtered' => $page->total()];
    }
}
