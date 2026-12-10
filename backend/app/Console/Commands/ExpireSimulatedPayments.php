<?php

namespace App\Console\Commands;

use App\Http\Controllers\Api\SimulatedPaymentController;
use Illuminate\Console\Command;

class ExpireSimulatedPayments extends Command
{
    protected $signature = 'payments:expire';
    protected $description = 'Expire pending simulated payments whose deadline has passed';

    public function handle(SimulatedPaymentController $payments): int
    {
        $count=$payments->expireDue();
        $this->info("Expired {$count} payment(s).");
        return self::SUCCESS;
    }
}
