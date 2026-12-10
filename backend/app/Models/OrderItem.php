<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
class OrderItem extends Model { use HasUuids; protected $fillable=['order_id','product_id','product_variant_id','product_name','sku','product_slug','product_image','unit_price','quantity','subtotal']; protected function casts(): array { return ['unit_price'=>'decimal:2','subtotal'=>'decimal:2','quantity'=>'integer']; } public function order() { return $this->belongsTo(Order::class); } public function product() { return $this->belongsTo(Product::class); } public function variant() { return $this->belongsTo(ProductVariant::class,'product_variant_id'); } }
