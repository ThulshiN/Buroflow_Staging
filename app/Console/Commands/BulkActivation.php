<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Http\Livewire\Port\Bulkporting;
use Throwable;

class BulkActivation extends Command
{
    protected $signature = 'sim:activation {tenant}';

    protected $description = 'Execute bulk SIM activation';

    public function handle()
    {
        $tenant = $this->argument('tenant');

        try {
            tenancy()->initialize($tenant);

            $bulkPorting = new Bulkporting();

            $bulkPorting->bulkactivation();

            $this->info("SIM activation executed successfully for {$tenant}.");

            return Command::SUCCESS;

        } catch (Throwable $e) {

            $this->error("SIM activation failed for {$tenant}: " . $e->getMessage());

            report($e);

            return Command::FAILURE;

        } finally {
            tenancy()->end();
        }
    }
}