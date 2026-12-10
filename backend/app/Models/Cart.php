<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
class Cart extends Model { use HasUuids; protected $fillable=['guest_token_hash','expires_at']; protected $hidden=['guest_token_hash']; protected function casts(): array { return ['expires_at'=>'datetime']; } public function items() { return $this->hasMany(CartItem::class); } }
