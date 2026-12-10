<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
class ProductImage extends Model { use HasUuids; protected $fillable=['product_id','image_path','alt_text','sort_order']; protected $appends=['url']; public function getUrlAttribute(): string { if (filter_var($this->image_path, FILTER_VALIDATE_URL)) return $this->image_path; return \Illuminate\Support\Facades\Storage::disk('public')->url($this->image_path); } public function product() { return $this->belongsTo(Product::class); } }
