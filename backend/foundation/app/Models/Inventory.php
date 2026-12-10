<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
class Inventory extends Model { use HasUuids; protected $table='inventory'; protected $fillable=['product_id','product_variant_id','quantity']; protected function casts(): array { return ['quantity'=>'integer']; } public function product() { return $this->belongsTo(Product::class); } public function variant() { return $this->belongsTo(ProductVariant::class,'product_variant_id'); } }
