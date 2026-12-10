<?php
namespace Database\Seeders;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password=env('DESKORA_ADMIN_PASSWORD',app()->environment('testing')?'test-password':'admin123');
        if(!is_string($password)||$password==='')throw new \RuntimeException('Set DESKORA_ADMIN_PASSWORD before running the main seeder.');
        User::updateOrCreate(['email'=>env('DESKORA_ADMIN_EMAIL','admin@deskora.id')], ['name'=>'Deskora Admin','password'=>\Illuminate\Support\Facades\Hash::make($password)]);
        $this->call(DemoCatalogSeeder::class);
    }
}
