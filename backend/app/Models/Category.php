<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
class Category extends Model { use HasUuids, SoftDeletes, \Illuminate\Database\Eloquent\Factories\HasFactory, \App\Support\UniqueSlug; protected $fillable = ['name','description','image','is_active']; protected function casts(): array { return ['is_active'=>'boolean']; } protected static function booted(): void { static::creating(function (self $category): void { $category->slug = self::makeUniqueSlug($category->name, 'categories'); }); static::updating(function (self $category): void { $category->slug = $category->getOriginal('slug'); }); } public function products() { return $this->hasMany(Product::class); } public function imageUrl(): ?string { return $this->image ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->image) : null; } }
