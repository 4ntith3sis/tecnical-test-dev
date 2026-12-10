<?php
namespace Database\Seeders;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email'=>env('DESKORA_ADMIN_EMAIL','admin@deskora.local')], ['name'=>'Deskora Admin','password'=>Hash::make(env('DESKORA_ADMIN_PASSWORD','DeskoraLocal!2026'))]);
        $names=['Desk Mats','Desk Organizers','Monitor Stands','Laptop Stands','Cable Management','Desk Lighting','Keyboard & Mouse','Desk Accessories'];
        $categories=[];
        foreach ($names as $name) { $slug=str($name)->slug()->toString(); $categories[$name]=Category::withTrashed()->updateOrCreate(['slug'=>$slug],['name'=>$name,'is_active'=>true,'deleted_at'=>null]); }
        $items=[['Orbit Desk Mat','DSK-MAT-001','Desk Mats',349000],['Walnut Monitor Riser','DSK-MON-001','Monitor Stands',799000],['Alto Laptop Stand','DSK-LAP-001','Laptop Stands',529000],['Cable Dock Set','DSK-CAB-001','Cable Management',189000],['Arc Desk Lamp','DSK-LMP-001','Desk Lighting',649000],['Modular Desk Tray','DSK-ORG-001','Desk Organizers',279000],['Studio Keyboard Wrist Rest','DSK-ACC-001','Desk Accessories',229000],['Precision Mouse Pad','DSK-MOU-001','Keyboard & Mouse',159000]];
        foreach ($items as [$name,$sku,$category,$price]) {
            $product=Product::withTrashed()->updateOrCreate(['sku'=>$sku],['category_id'=>$categories[$category]->id,'name'=>$name,'slug'=>str($name)->slug()->toString(),'description'=>'Thoughtfully designed for a better workspace.','price'=>$price,'is_active'=>true,'deleted_at'=>null]);
            Inventory::updateOrCreate(['product_id'=>$product->id],['product_variant_id'=>null,'quantity'=>20]);
        }
    }
}
