<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
class InventoryMovement extends Model { use HasUuids; public $timestamps=false; protected $fillable=['id','product_id','product_variant_id','quantity_change','reason','reference_type','reference_id','occurred_at']; protected function casts(): array { return ['quantity_change'=>'integer','occurred_at'=>'datetime']; } protected static function booted(): void { static::creating(function (self $movement): void { $movement->occurred_at ??= now(); }); } public function product() { return $this->belongsTo(Product::class)->withTrashed(); } public function variant() { return $this->belongsTo(ProductVariant::class,'product_variant_id'); } }
