<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
class Payment extends Model { use HasUuids; protected $fillable=['order_id','transaction_reference','payment_method','amount','payment_status','expires_at','paid_at','idempotency_key']; protected $hidden=['idempotency_key']; protected function casts(): array { return ['amount'=>'decimal:2','expires_at'=>'datetime','paid_at'=>'datetime']; } public function order() { return $this->belongsTo(Order::class); } public function attempts() { return $this->hasMany(PaymentAttempt::class); } }
