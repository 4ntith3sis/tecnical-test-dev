<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
class ProductVariant extends Model { use HasUuids; protected $fillable=['product_id','name','sku','attributes','price','is_active']; protected function casts(): array { return ['attributes'=>'array','price'=>'decimal:2','is_active'=>'boolean']; } public function product() { return $this->belongsTo(Product::class); } public function inventory() { return $this->hasOne(Inventory::class); } }
