<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
class Order extends Model { use HasUuids; protected $fillable=['order_number','tracking_token_hash','customer_name','customer_email','customer_phone','shipping_address','shipping_subdistrict','shipping_city','shipping_province','shipping_postal_code','order_status','subtotal','shipping_cost','grand_total','expires_at','paid_at','cancelled_at']; protected $hidden=['tracking_token_hash','customer_email','customer_phone','shipping_address']; protected function casts(): array { return ['subtotal'=>'decimal:2','shipping_cost'=>'decimal:2','grand_total'=>'decimal:2','expires_at'=>'datetime','paid_at'=>'datetime','cancelled_at'=>'datetime']; } public function items() { return $this->hasMany(OrderItem::class); } public function statusHistories() { return $this->hasMany(OrderStatusHistory::class); } public function payments() { return $this->hasMany(Payment::class); } }
