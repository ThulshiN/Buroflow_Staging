<?php

namespace App\Console\Commands;

use App\Models\MobileService;
use Carbon\Carbon;
use GrahamCampbell\ResultType\Success;
use Illuminate\Console\Command;
use Mail;
use App\Http\Livewire\Reports\ReportGeneration;
use DB;
use Storage;

class SendDailyEmails extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'emails:send-daily {tenant}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send daily emails';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        //Initialize admin tenant
        $tenant = $this->argument('tenant');
        tenancy()->initialize($tenant);

        $mobile_services = MobileService::select(
            'mobile_services.mobile_service_id',
            'mobile_services.mobile_number',
            'mobile_services.cost_centre',
            'simcards.sim_card_code',
            'resellers.reseller_name',
            'resellers.reseller_billing_account_no',
            DB::raw('CASE WHEN mobile_services.wholesale_or_retail = "wh" THEN mobile_services.wholesale_package_id ELSE mobile_services.retail_package_id END AS package_id')
        )
            ->leftJoin('simcards', 'simcards.mobile_number', '=', 'mobile_services.mobile_number')
            ->leftJoin('resellers', 'resellers.reseller_id', '=', 'mobile_services.reseller_id')
            ->where('mobile_services.service_status', '=', 'COMPLETED')
            ->where('mobile_services.created_at', '>=', Carbon::now()->subHours(24))
            ->groupBy('mobile_services.mobile_service_id')->get()->toArray();

        $mobile_updates = MobileService::select(
            'mobile_services.mobile_number',
            'simcards.sim_card_code',

            DB::raw('CASE WHEN mobile_services.wholesale_or_retail = "wh" THEN wholesale_packages.wholesale_package_name ELSE retail_packages.retail_package_name END AS package_name'),

            //site name
            'resellers.reseller_name',
            'resellers.reseller_billing_account_no',
            //price
            //customer name
            //customer acc no
            //retail price
            'reseller_mobile_change_logs.what_change',
            //'mobile_services.anniversary_date AS anniversary_date',
        )
            ->leftJoin('reseller_mobile_change_logs', 'reseller_mobile_change_logs.mobile_service_id', '=', 'mobile_services.mobile_service_id')
            ->leftJoin('wholesale_packages', 'wholesale_packages.id', '=', 'mobile_services.wholesale_package_id')
            ->leftJoin('retail_packages', 'retail_packages.id', '=', 'mobile_services.retail_package_id')
            ->leftJoin('simcards', 'simcards.mobile_number', '=', 'mobile_services.mobile_number')
            ->leftJoin('resellers', 'resellers.reseller_id', '=', 'mobile_services.reseller_id')->get()->toArray();

        $maildata = [
            "email" => 'thulshinavodya@gmail.com',
            "title" => 'Buroserv Daily Reports',
            "body" => 'This email contains Mobile Services Billed Past 24 Hours report and Last 24hr Changes To Mobile Services report.',
        ];
        $csvFile1 = storage_path('app/Last 24hr Changes To Mobile Services .csv');
        $csvFile = fopen($csvFile1, 'w');
        $csvHeader = ['Mobile Number', 'SIM Number', 'Package Name', 'Reseller Name', 'Reselling Billing Account Number', 'What Change'];
        fputcsv($csvFile, $csvHeader);
        foreach ($mobile_updates as $update) {
            fputcsv($csvFile, $update);
        }
        fclose($csvFile);
        $csvFile2 = storage_path('app/Mobile Services Billed Past 24 Hours.csv');
        $csvFile = fopen($csvFile2, 'w');
        $csvHeader = ['Mobile Service ID', 'Mobile Number', 'Cost Centre', 'SIM Card Code', 'Reseller Name ', 'Reseller Billing Account No', 'Package Id'];
        fputcsv($csvFile, $csvHeader);
        foreach ($mobile_services as $mobile) {
            fputcsv($csvFile, $mobile);
        }
        fclose($csvFile);

        Mail::send('reports.mail', $maildata, function ($message) use ($maildata, $csvFile1, $csvFile2) {
            $message->to($maildata["email"])
                ->subject($maildata["title"])
                ->attach($csvFile1, [
                    'as' => 'Last 24hr Changes To Mobile Services.csv',
                    'mime' => 'application/csv',
                ])
                ->attach($csvFile2, [
                    'as' => 'Mobile Services Billed Past 24 Hours.csv',
                    'mime' => 'application/csv',
                ]);
        });

        Storage::delete([
            'app/Last 24hr Changes To Mobile Services .csv',
            'app/Mobile Services Billed Past 24 Hours.csv',
        ]);

        $this->info('Daily emails sent successfully!');

        return Command::SUCCESS;
    }
}
