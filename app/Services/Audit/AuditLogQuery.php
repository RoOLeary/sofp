<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class AuditLogQuery
{
    public function filtered(array $filters): Builder
    {
        $search = mb_substr(
            trim($filters['search'] ?? ''),
            0,
            100
        );

        $query = AuditLog::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('actor_name', 'like', "%{$search}%")
                        ->orWhere('actor_id', 'like', "%{$search}%")
                        ->orWhere('action', 'like', "%{$search}%")
                        ->orWhere('subject_id', '=', $search);

                    if (Str::isUuid($search)) {
                        $q->orWhere('request_id', '=', $search);
                    }
                });
            });

        foreach (['category', 'action', 'source', 'outcome'] as $field) {
            $value = $filters[$field] ?? '';

            if ($value !== '') {
                $query->where($field, $value);
            }
        }

        if (!empty($filters['dateFrom'])) {
            $query->whereDate('created_at', '>=', $filters['dateFrom']);
        }

        if (!empty($filters['dateTo'])) {
            $query->whereDate('created_at', '<=', $filters['dateTo']);
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }
}
