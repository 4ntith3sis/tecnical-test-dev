<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
class Product extends Model { use HasUuids, SoftDeletes, \Illuminate\Database\Eloquent\Factories\HasFactory; protected $fillable = ['category_id','name','slug','sku','description','price','compare_at_price','is_active']; protected function casts(): array { return ['price'=>'decimal:2','compare_at_price'=>'decimal:2','is_active'=>'boolean']; } public function category() { return $this->belongsTo(Category::class); } public function images() { return $this->hasMany(ProductImage::class)->orderBy('sort_order'); } public function variants() { return $this->hasMany(ProductVariant::class); } public function inventory() { return $this->hasOne(Inventory::class); } }
