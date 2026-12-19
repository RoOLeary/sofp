<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;
    protected $fillable = ['supabase_user_id', 'name', 'email'];


    public function orders() { return $this->hasMany(Order::class); }
}
