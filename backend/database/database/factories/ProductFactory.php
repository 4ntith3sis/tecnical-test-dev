<?php
namespace Database\Factories;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
class ProductFactory extends Factory { protected $model=Product::class; public function definition(): array { $name=fake()->unique()->words(3,true); return ['category_id'=>Category::factory(),'name'=>$name,'slug'=>fake()->unique()->slug(),'sku'=>fake()->unique()->bothify('DSK-####??'),'description'=>fake()->sentence(),'price'=>fake()->randomFloat(2,10000,2500000),'is_active'=>true]; } }
