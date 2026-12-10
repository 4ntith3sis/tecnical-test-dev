<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class EnsureDemoCatalog extends Command
{
    protected $signature = 'deskora:ensure-demo-catalog';
    protected $description = 'Seed the demo catalog only when the product catalog is empty.';

    public function handle(): int
    {
        $connection = DB::connection();
        $connection->transaction(function () use ($connection): void {
            if (!$connection->getSchemaBuilder()->hasTable('products')) {
                $this->warn('Catalog tables are not available; no demo data was seeded.');
                return;
            }

            // Serialize concurrent startup invocations and take the emptiness
            // check under a table lock until the seed transaction commits.
            if ($connection->getDriverName() === 'pgsql') {
                $connection->statement('LOCK TABLE products IN SHARE ROW EXCLUSIVE MODE');
            } else {
                $connection->table('products')->lockForUpdate()->first();
            }

            if ($connection->table('products')->exists()) {
                $this->info('Catalog already contains products; existing data was left unchanged.');
                return;
            }

            app(\Database\Seeders\DemoCatalogSeeder::class)->run();
            $productCount = $connection->table('products')->count();
            $categoryCount = $connection->table('categories')->count();
            $this->info("Demo catalog seeded: {$productCount} products, {$categoryCount} categories.");
        });

        return self::SUCCESS;
    }
}
