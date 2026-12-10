<?php
namespace Database\Factories;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
class CategoryFactory extends Factory { protected $model=Category::class; public function definition(): array { $name=fake()->unique()->words(2,true); return ['name'=>$name,'slug'=>fake()->unique()->slug(),'description'=>fake()->sentence(),'is_active'=>true]; } }
