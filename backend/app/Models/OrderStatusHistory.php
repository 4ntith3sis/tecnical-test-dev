<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
class OrderStatusHistory extends Model { use HasUuids; public $timestamps=false; protected $fillable=['id','order_id','status','note','changed_by','created_at']; protected function casts(): array { return ['created_at'=>'datetime']; } public function order() { return $this->belongsTo(Order::class); } }
