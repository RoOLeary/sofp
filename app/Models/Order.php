<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;
    protected $fillable = ['customer_id', 'event_id', 'reference', 'request_key', 'buyer_name', 'buyer_email', 'status', 'payment_status', 'source', 'total', 'currency', 'confirmed_at', 'expires_at', 'cancelled_at'];
    protected $casts = ['total' => 'integer', 'confirmed_at' => 'datetime', 'expires_at' => 'datetime', 'cancelled_at' => 'datetime'];

    public function customer() { return $this->belongsTo(Customer::class); }
    public function event() { return $this->belongsTo(Event::class); }
    public function items() { return $this->hasMany(OrderItem::class); }
    public function tickets() { return $this->hasManyThrough(Ticket::class, OrderItem::class); }
}
