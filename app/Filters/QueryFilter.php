<?php

namespace App\Filters;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

abstract class QueryFilter
{
    public function __construct(protected Request $request) {}

    public function apply(Builder $query): Builder
    {
        foreach ($this->filters() as $filter => $value) {
            if (method_exists($this, $filter) && $value !== null && $value !== '') {
                $this->{$filter}($query, $value);
            }
        }

        return $query;
    }

    protected function filters(): array
    {
        return $this->request->all();
    }
}
