<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\RadiusIP;

class FreeUnreservedIps extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'radius:freeips';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Free Unreserved IPs';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {

        try {
            $reserved_radiusIps_rows_without_bref = RadiusIP::on('mysql')->where('buroflow_reference','')
                                                    ->where('status','Reserved')
                                                    ->get();

            if($reserved_radiusIps_rows_without_bref != null)
            {
                foreach($reserved_radiusIps_rows_without_bref as $reserved_radiusIps_row )
                {
                    if ($reserved_radiusIps_row) {
                        $reserved_radiusIps_row->status = null;
                        $reserved_radiusIps_row->save();
                    

                        $this->info('Successfully clear reserve status of ip address : '.$reserved_radiusIps_row->ip_address);
                    }
                }
            }
        }
        catch(\Exception $e)
        {
            $this->info($e->getMessage());
        }
    }
}
