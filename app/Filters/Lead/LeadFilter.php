<?php

namespace App\Filters\Lead;

use App\Filters\QueryFilter;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Builder;

class LeadFilter extends QueryFilter
{
    public function status(Builder $query, string $value): Builder
    {
        if (!in_array($value, Lead::statuses())) {
            return $query;
        }

        return $query->byStatus($value);
    }

    public function score(Builder $query, string $value): Builder
    {
        if (!in_array($value, Lead::scores())) {
            return $query;
        }

        return $query->byScore($value);
    }

    public function project_type(Builder $query, string $value): Builder
    {
        return $query->where('project_type', $value);
    }

    public function active(Builder $query, string $value): Builder
    {
        if (filter_var($value, FILTER_VALIDATE_BOOLEAN)) {
            $query->active();
        }

        return $query;
    }

    public function search(Builder $query, string $value): Builder
    {
        return $query->where(function (Builder $q) use ($value) {
            $q->where('name', 'like', "%{$value}%")
              ->orWhere('email', 'like', "%{$value}%")
              ->orWhere('description', 'like', "%{$value}%");
        });
    }

    public function budget_min(Builder $query, string $value): Builder
    {
        return $query->where('budget', '>=', (float) $value);
    }

    public function budget_max(Builder $query, string $value): Builder
    {
        return $query->where('budget', '<=', (float) $value);
    }

    public function deadline_before(Builder $query, string $value): Builder
    {
        return $query->whereDate('deadline', '<=', $value);
    }

    public function deadline_after(Builder $query, string $value): Builder
    {
        return $query->whereDate('deadline', '>=', $value);
    }
}
