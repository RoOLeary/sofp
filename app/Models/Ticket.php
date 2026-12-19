<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory;
    protected $fillable = ['order_item_id', 'reference', 'qr_token', 'attendee_name', 'status', 'issued_at', 'redeemed_at'];
    protected $casts = ['issued_at' => 'datetime', 'redeemed_at' => 'datetime'];
    protected $hidden = ['qr_token'];

    public function orderItem() { return $this->belongsTo(OrderItem::class); }
}
