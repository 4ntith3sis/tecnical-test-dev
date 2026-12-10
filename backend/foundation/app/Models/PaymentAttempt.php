<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
class PaymentAttempt extends Model { use HasUuids; protected $fillable=['payment_id','transaction_reference','status','metadata','attempted_at']; protected function casts(): array { return ['metadata'=>'array','attempted_at'=>'datetime']; } public function payment() { return $this->belongsTo(Payment::class); } }
