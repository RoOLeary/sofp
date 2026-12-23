<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\User;
use App\Services\Audit\AuditActor;
use App\Services\Audit\AuditService;
use App\Services\Reporting\ReportingService;
use App\Services\Ticketing\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    public function __invoke(
        Request $request,
        ReportingService $reporting,
        InventoryService $inventory,
        AuditService $audit,
    ): StreamedResponse {
        Gate::authorize('access-ticketing-demo');

        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $data = $request->validate([
            'event_id' => 'nullable|integer|exists:events,id',
        ]);

        $eventId = isset($data['event_id'])
            ? (int) $data['event_id']
            : null;

        $event = $eventId !== null
            ? Event::findOrFail($eventId)
            : null;

        $summary = $reporting->overview($eventId);
        $types = $reporting->ticketTypes($eventId);

        $capacity = $event?->capacity;

        $used = $event
            ? $inventory->eventUsed($event)
            : null;

        $remaining = $capacity !== null
            ? max(0, $capacity - $used)
            : null;

        $exportedAt = now('UTC');

        $audit->recordReportingExport(
            AuditActor::staff($user),
            $eventId,
            1 + $types->count(),
        );

        $filename = 'ple-report-'
            . ($eventId !== null ? 'event-' . $eventId : 'all-events')
            . '-' . $exportedAt->format('Y-m-d-His')
            . '.csv';

        return response()->streamDownload(
            function () use (
                $event,
                $eventId,
                $summary,
                $types,
                $capacity,
                $used,
                $remaining,
                $exportedAt
            ) {
                $output = fopen('php://output', 'wb');

                fwrite($output, "\xEF\xBB\xBF");

                $this->writeRow($output, [
                    'Record type',
                    'Exported at (UTC)',
                    'Event ID',
                    'Event',
                    'Ticket type ID',
                    'Ticket type',
                    'Confirmed orders',
                    'Unique customers',
                    'Issued',
                    'Valid',
                    'Redeemed',
                    'Cancelled',
                    'Check-ins',
                    'Attendance (%)',
                    'Capacity',
                    'Inventory used (all sources)',
                    'Remaining capacity (all sources)',
                ]);

                // Summary row for the selected reporting scope.
                $this->writeRow($output, [
                    'Summary',
                    $exportedAt->format('Y-m-d H:i:s'),
                    $eventId,
                    $event?->title ?? 'All events',
                    null,
                    null,
                    $summary['orders'],
                    $summary['customers'],
                    $summary['issued'],
                    $summary['valid'],
                    $summary['redeemed'],
                    $summary['cancelled'],
                    $summary['check_ins'],
                    $summary['attendance_percent'],
                    $capacity,
                    $used,
                    $remaining,
                ]);

                // One row for each assigned ticket type.
                foreach ($types as $type) {
                    $this->writeRow($output, [
                        'Ticket type',
                        $exportedAt->format('Y-m-d H:i:s'),
                        $type['event_id'],
                        $type['event'],
                        $type['id'],
                        $type['name'],
                        null,
                        null,
                        $type['issued'],
                        null,
                        $type['redeemed'],
                        null,
                        null,
                        null,
                        $type['capacity'],
                        null,
                        $type['remaining'],
                    ]);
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

        if (preg_match(
            '/^[\s\p{Z}\p{Cf}]*[=+\-@＝＋－＠]/u',
            $value
        )) {
            $value = "'" . $value;
        }

        return $value;
    }
}
