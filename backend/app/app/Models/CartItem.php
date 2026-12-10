<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
class CartItem extends Model { use HasUuids; protected $fillable=['cart_id','product_id','product_variant_id','quantity']; protected function casts(): array { return ['quantity'=>'integer']; } public function cart() { return $this->belongsTo(Cart::class); } public function product() { return $this->belongsTo(Product::class); } public function variant() { return $this->belongsTo(ProductVariant::class,'product_variant_id'); } }
