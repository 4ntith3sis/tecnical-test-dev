<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
class Category extends Model { use HasUuids, SoftDeletes, \Illuminate\Database\Eloquent\Factories\HasFactory; protected $fillable = ['name','slug','description','image','is_active']; protected function casts(): array { return ['is_active'=>'boolean']; } public function products() { return $this->hasMany(Product::class); } }
