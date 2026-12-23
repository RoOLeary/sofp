<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\Audit\AuditActor;
use App\Services\Audit\AuditLogQuery;
use App\Services\Audit\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogExportController extends Controller
{
    private const MAX_ROWS = 10000;

    public function __invoke(
        Request $request,
        AuditLogQuery $query,
        AuditService $audit,
    ): StreamedResponse {
        $user = $request->user();

        abort_unless(
            $user instanceof User
            && $user->hasVerifiedEmail()
            && $user->hasRole('super-admin')
            && Gate::forUser($user)->allows('access-audit-log'),
            403
        );

        $filters = $request->validate([
            'search' => 'nullable|string|max:1000',
            'category' => 'nullable|string|max:100',
            'action' => 'nullable|string|max:100',
            'source' => 'nullable|in:back_office,mobile_api,system',
            'outcome' => 'nullable|in:success,failure,denied',
            'dateFrom' => 'nullable|date_format:Y-m-d',
            'dateTo' => 'nullable|date_format:Y-m-d',
        ]);

        // Freeze the export membership before auditing the request.
        $ids = $query->filtered($filters)
            ->limit(self::MAX_ROWS + 1)
            ->pluck('id');

        abort_if(
            $ids->count() > self::MAX_ROWS,
            422,
            'Too many matching entries. Please narrow your filters.'
        );

        $audit->recordExportRequested(
            AuditActor::staff($user),
            $filters,
            $ids->count(),
        );

        $filename = 'ple-audit-log-'
            . now('UTC')->format('Y-m-d-His')
            . '.csv';

        return response()->streamDownload(
            function () use ($ids) {
                $output = fopen('php://output', 'wb');

                // UTF-8 BOM for spreadsheet compatibility.
                fwrite($output, "\xEF\xBB\xBF");

                $this->writeRow($output, [
                    'ID',
                    'Time (UTC)',
                    'Category',
                    'Action',
                    'Actor type',
                    'Actor ID',
                    'Actor name',
                    'Subject type',
                    'Subject ID',
                    'Event ID',
                    'Source',
                    'Outcome',
                    'Before',
                    'After',
                    'Metadata',
                    'Request ID',
                ]);

                foreach ($ids->chunk(500) as $chunk) {
                    $entries = AuditLog::query()
                        ->whereIn('id', $chunk->all())
                        ->orderByDesc('created_at')
                        ->orderByDesc('id')
                        ->get();

                    foreach ($entries as $entry) {
                        $this->writeRow($output, [
                            $entry->id,
                            $entry->created_at
                                ?->utc()
                                ->format('Y-m-d H:i:s'),
                            $entry->category,
                            $entry->action,
                            $entry->actor_type,
                            $entry->actor_id,
                            $entry->actor_name,
                            $entry->subject_type,
                            $entry->subject_id,
                            $entry->event_id,
                            $entry->source,
                            $entry->outcome,
                            $this->details($entry->old_values),
                            $this->details($entry->new_values),
                            $this->details($entry->metadata),
                            $entry->request_id,
                        ]);
                    }
                }

                fclose($output);
            },
            $filename,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    private function details(?array $values): string
    {
        if ($values === null) {
            return '';
        }

        // Export only explicitly approved audit fields.
        $allowed = [
            'status',
            'payment_status',
            'total',
            'currency',
            'method',
            'order_source',
            'customer_id',
            'order_id',
            'order_item_id',
            'reference',
            'deleted',
            'deleted_items',
            'deleted_tickets',
            'deleted_check_ins',
            'linked_app_account',
            'email_verified',
            'roles',
            'changed_fields',
            'filter_names',
            'matched_rows',
        ];

        $safe = [];

        foreach ($allowed as $key) {
            $value = $values[$key] ?? null;

            if (is_scalar($value)) {
                $safe[$key] = $value;
            } elseif (
                in_array($key, [
                    'roles',
                    'changed_fields',
                    'filter_names',
                ], true)
                && is_array($value)
            ) {
                $safe[$key] = array_values(
                    array_filter($value, 'is_string')
                );
            }
        }

        return json_encode(
            (object) $safe,
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }

    private function writeRow($output, array $values): void
    {
        fputcsv(
            $output,
            array_map(
                fn ($value) => $this->safeCell($value),
                $values
            ),
            ',',
            '"',
            '',
            "\r\n"
        );
    }

    private function safeCell(mixed $value): string
    {
        $value = (string) ($value ?? '');

        $value = preg_replace(
            '/[\x00-\x1F\x7F]/u',
            ' ',
            $value
        ) ?? '';

        // Mitigate spreadsheet formula injection.
        if (preg_match(
            '/^[\s\p{Z}\p{Cf}]*[=+\-@＝＋－＠]/u',
            $value
        )) {
            $value = "'" . $value;
        }

        return $value;
    }
}
