<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class CheckIn extends Model
{
    use HasFactory;
    protected $fillable = ['ticket_id','event_id','user_id','supabase_operator_id','method','checked_in_at'];
    protected $casts = ['checked_in_at' => 'datetime'];
    public function ticket() { return $this->belongsTo(Ticket::class); }
    public function event() { return $this->belongsTo(Event::class); }
    public function operator() { return $this->belongsTo(User::class, 'user_id'); }
}
