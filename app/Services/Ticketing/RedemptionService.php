<?php
namespace App\Services\Ticketing;

use App\Models\CheckIn;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Audit\AuditActor;
use App\Services\Audit\AuditService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RedemptionService
{
    /** Redeems eligible tickets without exposing the credential. */
    public function redeem(int $eventId, string $credential, int $operatorId, string $method = 'manual'): array
    {
        return $this->redeemForOperator(
            $eventId, $credential, $operatorId, null, $method
        );
    }

    public function redeemForMobile(
        int $eventId,
        string $credential,
        string $supabaseOperatorId,
        string $method = 'camera'
    ): array {
        if (!\Illuminate\Support\Str::isUuid($supabaseOperatorId)) {
            throw new InvalidArgumentException('Invalid operator identity.');
        }

        return $this->redeemForOperator(
            $eventId, $credential, null, $supabaseOperatorId, $method
        );
    }

    private function redeemForOperator(
        int $eventId,
        string $credential,
        ?int $operatorId,
        ?string $supabaseOperatorId,
        string $method
    ): array {

        if (!in_array($method, ['camera','manual'], true)) {
            throw new InvalidArgumentException('Invalid redemption method.');
        }
        $credential = trim($credential);
        $isToken = preg_match('/^[a-f0-9]{64}$/D', $credential) === 1;
        $isReference = $method === 'manual' && preg_match('/^TKT-[0-9A-HJKMNP-TV-Z]{26}$/D', $credential) === 1;
        if (!$isToken && !$isReference) {
            return ['ok' => false, 'code' => 'invalid', 'message' => 'Invalid ticket credential.'];
        }

        return DB::transaction(function () use ($eventId, $credential, $operatorId, $supabaseOperatorId, $method, $isToken) {
            // Same event-first lock convention as OrderService.
            $event = Event::query()->lockForUpdate()->findOrFail($eventId);
            if (!in_array($event->status, ['draft', 'published'], true)
                || ($supabaseOperatorId !== null && $event->status !== 'published')) {
                return ['ok' => false, 'code' => 'event_closed', 'message' => 'This event is not open for check-in.'];
            }
            $ticket = Ticket::query()->where($isToken ? 'qr_token' : 'reference', $credential)
                ->whereHas('orderItem.order', fn ($query) => $query->where('event_id', $eventId))
                ->with('orderItem.order')->lockForUpdate()->first();

            if (!$ticket) {
                return ['ok' => false, 'code' => 'not_found', 'message' => 'Ticket not found for the selected event.'];
            }
            if ($ticket->status === 'redeemed' || $ticket->redeemed_at !== null) {
                return ['ok' => false, 'code' => 'already_redeemed', 'message' => 'Ticket has already been checked in.'];
            }
            $order = $ticket->orderItem->order;
            // Genuine free orders created through the mobile API.
            $isLiveOrder =
                $order->source === 'mobile'
                && $order->payment_status === 'not_required'
                && (int) $order->total === 0
                && $event->status === 'published';

            // Demo orders remain restricted to local/test environments.
            $isDemoOrder =
                $supabaseOperatorId === null
                && app()->environment('local', 'testing')
                && $order->source === 'manual_demo'
                && in_array(
                    $order->payment_status,
                    ['not_required', 'simulated'],
                    true
                );

            if ($ticket->status !== 'valid'
                || $order->status !== 'confirmed'
                || (!$isLiveOrder && !$isDemoOrder)) {
                return ['ok' => false, 'code' => 'invalid', 'message' => 'Ticket is not eligible for admission.'];
            }

            $time = now();
            // The conditional update plus unique check_ins.ticket_id prevents repeat admission.
            $changed = Ticket::whereKey($ticket->id)->where('status','valid')->whereNull('redeemed_at')
                ->update(['status'=>'redeemed','redeemed_at'=>$time]);
            if ($changed !== 1) {
                return ['ok' => false, 'code' => 'already_redeemed', 'message' => 'Ticket is no longer available for check-in.'];
            }
            CheckIn::create([
                'ticket_id'=>$ticket->id, 'event_id'=>$eventId, 'user_id'=>$operatorId,
                'supabase_operator_id'=>$supabaseOperatorId,
                'method'=>$method, 'checked_in_at'=>$time,
            ]);

            // Record genuine admission within the same transaction.

            $actor = $supabaseOperatorId !== null
                ? AuditActor::supabase($supabaseOperatorId)
                : AuditActor::staff(
                    User::query()->findOrFail($operatorId)
                );

            app(AuditService::class)->recordTicket(
                $actor,
                'ticket.redeemed',
                (int) $ticket->id,
                $eventId,
                $method,
            );

            return ['ok'=>true, 'code'=>'accepted', 'message'=>'Admission accepted.',
                'attendee'=>$ticket->attendee_name, 'reference'=>$ticket->reference,
                'ticket_type'=>$ticket->orderItem->ticket_name];
        }, 3);
    }
}
