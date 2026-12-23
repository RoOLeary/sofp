<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory;
    protected $fillable = ['order_item_id', 'reference', 'qr_token', 'attendee_name', 'status', 'issued_at', 'redeemed_at', 'cancelled_at', 'cancelled_by_supabase_user_id'];
    protected $casts = ['issued_at' => 'datetime', 'redeemed_at' => 'datetime', 'cancelled_at' => 'datetime'];
    protected $hidden = ['qr_token'];

    public function orderItem() { return $this->belongsTo(OrderItem::class); }
}
