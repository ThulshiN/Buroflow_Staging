<?php

namespace App\Console;

use App\Http\Controllers\Api\Auth\QntrlController;
use App\Http\Controllers\Api\Auth\SuperloopQntrlController;
use App\Jobs\FetchNewQntrlRecords;
use App\Models\QntrlCard;
use App\Models\SuperloopOrder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

// use App\Jobs\CompleteOrders;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
	{
    
    	$schedule->command('zoauth:refresh')->everyThirtyMinutes();
    	$schedule->command('zoauth:prune')->daily();
    	$schedule->command('model:prune')->weekly();

//     	//To Be Activated After Go Live
//     	$schedule->call(function () {
//         $scheduled_tasks = QntrlCard::where('scheduled_time', '<=', now())->whereNotIn('status_updated', ['updated'])->get();
//         // dd($scheduled_tasks);
//         foreach ($scheduled_tasks as $task) {

//             // Update Qntrl Card
//             $qntrlId = $task->qntrl_id;
//             $updateStatus = new QntrlController();
//             $orderStatus = $updateStatus->QntrlScheduler($qntrlId);
//         }

//     	})->everyMinute();
   	
//     	$schedule->call(function () {
//         $scheduled_tasks = SuperloopOrder::on('mysql')->where('scheduled_time', '<=', now())->whereNotIn('status_updated', ['updated'])->get();
//         foreach ($scheduled_tasks as $task) {

//             $qntrlId = $task->card_id;
//             $updateStatus = new SuperloopQntrlController();
//             $orderStatus = $updateStatus->QntrlScheduler($qntrlId);
//         }

//     	})->everyMinute();


    // $schedule->job(new FetchNewQntrlRecords)->everyFiveMinutes(); // daily limit is 1000 calls per 24hours
    
    	$schedule->command('sim:activation admin2')
        ->everyTenMinutes();
    	
    	$schedule->command('superloop:createOrders')
        ->everyMinute();
    
    	$schedule->command('aapt:create-orders')
        ->everyMinute();
    
    	$schedule->command('aapt:get-service')
        ->everyFifteenMinutes();
    
    	$schedule->command('nbn:process-billing')
    	->everyFifteenMinutes();

        $schedule->command('orders:complete admin2')
        ->everyTenMinutes();
        $schedule->command('orders:complete aussiecom')
        ->everyTenMinutes();
        $schedule->command('orders:complete utelecom')
        ->everyTenMinutes();
    	$schedule->command('orders:complete tridigital')
        ->everyTenMinutes();
        $schedule->command('orders:complete bigtel')
        ->everyTenMinutes();
     	$schedule->command('orders:complete nacdigital')
        ->everyTenMinutes();
    	$schedule->command('orders:complete soundwave')
        ->everyTenMinutes();
    	$schedule->command('orders:complete vosip')
        ->everyTenMinutes();
    	$schedule->command('orders:complete muletech')
        ->everyTenMinutes();
    	$schedule->command('orders:complete coveragesolutionsaustralia')
        ->everyTenMinutes();
        $schedule->command('orders:complete plexuscomputing')
        ->everyTenMinutes();
    	$schedule->command('orders:complete socloudy')
        ->everyTenMinutes();
    	$schedule->command('orders:complete digitalconsulting')
        ->everyTenMinutes();
    	$schedule->command('orders:complete ormond')
        ->everyTenMinutes();
    	$schedule->command('orders:complete inspired')
        ->everyTenMinutes();
    	$schedule->command('orders:complete simply5')
        ->everyTenMinutes();
    	$schedule->command('orders:complete lpsolutions')
        ->everyTenMinutes();
    	$schedule->command('orders:complete testreseller')
        ->everyTenMinutes();
    	$schedule->command('orders:complete rbwifi')
        ->everyTenMinutes();
    	$schedule->command('orders:complete bunnji')
        ->everyTenMinutes();
    	$schedule->command('orders:complete ehwtech')
        ->everyTenMinutes();
    	$schedule->command('orders:complete voicetelecom')
        ->everyTenMinutes();
    	$schedule->command('orders:complete pritech')
        ->everyTenMinutes();
    	$schedule->command('orders:complete itsoft')
        ->everyTenMinutes();
    	$schedule->command('orders:complete telelinkbiz')
        ->everyTenMinutes();
    	$schedule->command('orders:complete keyintegration')
        ->everyTenMinutes();
    	$schedule->command('orders:complete d-ma')
        ->everyTenMinutes();
    	$schedule->command('orders:complete divinetel')
        ->everyTenMinutes();
    	$schedule->command('orders:complete intechmackay')
        ->everyTenMinutes();
    	$schedule->command('orders:complete qbit')
        ->everyTenMinutes();
    	$schedule->command('orders:complete mcit')
        ->everyTenMinutes();
    	$schedule->command('orders:complete sqsolutions')
        ->everyTenMinutes();
    	$schedule->command('orders:complete byteway')
        ->everyTenMinutes();
    	$schedule->command('orders:complete smartel')
        ->everyTenMinutes();
    	$schedule->command('orders:complete vmvault')
        ->everyTenMinutes();
    	$schedule->command('orders:complete voicecoms')
        ->everyTenMinutes();
    	$schedule->command('orders:complete bellmax')
        ->everyTenMinutes();
    	$schedule->command('orders:complete linktel')
        ->everyTenMinutes();
    	$schedule->command('orders:complete o2')
        ->everyTenMinutes();
    	$schedule->command('orders:complete quatrix')
        ->everyTenMinutes();
    	$schedule->command('orders:complete en-linc')
        ->everyTenMinutes();
    	$schedule->command('orders:complete remotenetworks')
        ->everyTenMinutes();
    	$schedule->command('orders:complete pibxcommunications')
        ->everyTenMinutes();
    	$schedule->command('orders:complete 365itconsulting')
        ->everyTenMinutes();
    	$schedule->command('orders:complete cbg')
        ->everyTenMinutes();
    	$schedule->command('orders:complete citadel')
        ->everyTenMinutes();
    	$schedule->command('orders:complete digitalworld')
        ->everyTenMinutes();
    	$schedule->command('orders:complete eltel')
        ->everyTenMinutes();
    	$schedule->command('orders:complete ultimatebroadband')
        ->everyTenMinutes();
    	$schedule->command('orders:complete asv')
        ->everyTenMinutes();
    	$schedule->command('orders:complete kentechnologies')
        ->everyTenMinutes();
    	$schedule->command('orders:complete zahezone')
        ->everyTenMinutes();
    	$schedule->command('orders:complete r-techit')
        ->everyTenMinutes();
    	$schedule->command('orders:complete goldlineit')
        ->everyTenMinutes();
    	$schedule->command('orders:complete venttech')
        ->everyTenMinutes();
    	$schedule->command('orders:complete hubify')
        ->everyTenMinutes();
    	$schedule->command('orders:complete ippartners')
        ->everyTenMinutes();
    	$schedule->command('orders:complete digione')
        ->everyTenMinutes();
    	$schedule->command('orders:complete globalip')
        ->everyTenMinutes();
    	$schedule->command('orders:complete mqdigital')
        ->everyTenMinutes();
    	$schedule->command('orders:complete onestop')
        ->everyTenMinutes();
    	$schedule->command('orders:complete tdpcomms')
        ->everyTenMinutes();
    	$schedule->command('orders:complete sss-tech')
        ->everyTenMinutes();
    	$schedule->command('orders:complete vire')
        ->everyTenMinutes();
    	$schedule->command('orders:complete xtremeonline')
        ->everyTenMinutes();
    	$schedule->command('orders:complete uc8')
        ->everyTenMinutes();
    	$schedule->command('orders:complete eztel')
        ->everyTenMinutes();
    	$schedule->command('orders:complete telex')
        ->everyTenMinutes();
    	$schedule->command('orders:complete nuvatel')
        ->everyTenMinutes();
    	$schedule->command('orders:complete chasetelco')
        ->everyTenMinutes();
    	$schedule->command('orders:complete frenchtech')
        ->everyTenMinutes();
    	$schedule->command('orders:complete quantumblox')
        ->everyTenMinutes();
    	$schedule->command('orders:complete sbitsolutions')
        ->everyTenMinutes();
    	$schedule->command('orders:complete 1nexus')
        ->everyTenMinutes();
    	$schedule->command('orders:complete smartcombusiness')
        ->everyTenMinutes();    
    	$schedule->command('orders:complete asaptg')
        ->everyTenMinutes();    
    	$schedule->command('orders:complete pbit')
        ->everyTenMinutes();    
    	$schedule->command('orders:complete robust')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete resolvergroup')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete cnmtechnologysolutions')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete purecomm')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete estyla')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete siptel')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete amdinnovations')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete ozitc')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete enabla')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete digibean')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete essentialtech')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete cybernova')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete buroservaustralia')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete commstogo')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete futuretechnologies')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete coastcomtech')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete nbnservices')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete aussielocalservices')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete tektris')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete datrys-tech')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete icthub')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete weconnectyou')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete atstelecoms')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete austphone-services')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete madovergroup')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete pvccabling')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete soundwave-retail')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete telequip')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete itlinks')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete quadnet')
        ->everyTenMinutes();   
    	$schedule->command('orders:complete nationalphone')
        ->everyTenMinutes();
    
    
    
    
        // $schedule->command('services:accessupdate')
        //     ->everyMinute();
        // $schedule->command('service:updatedatausage')
        //     ->daily();
        $schedule->command('services:completeactions admin2')
            ->everyFifteenMinutes();
        $schedule->command('services:completeactions aussiecom')
            ->everyFifteenMinutes();
        $schedule->command('services:completeactions utelecom')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions tridigital')
            ->everyFifteenMinutes();
        $schedule->command('services:completeactions bigtel')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions nacdigital')
            ->everyFifteenMinutes();
        $schedule->command('services:completeactions soundwave')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions vosip')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions muletech')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions coveragesolutionsaustralia')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions plexuscomputing')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions socloudy')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions digitalconsulting')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions ormond')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions inspired')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions simply5')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions lpsolutions')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions testreseller')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions rbwifi')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions bunnji')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions ehwtech')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions voicetelecom')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions pritech')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions itsoft')
            ->everyFifteenMinutes();
        $schedule->command('services:completeactions telelinkbiz')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions keyintegration')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions d-ma')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions divinetel')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions intechmackay')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions qbit')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions mcit')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions sqsolutions')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions byteway')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions smartel')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions vmvault')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions voicecoms')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions bellmax')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions linktel')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions o2')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions quatrix')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions en-linc')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions remotenetworks')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions pibxcommunications')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions 365itconsulting')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions cbg')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions citadel')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions digitalworld')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions eltel')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions ultimatebroadband')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions asv')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions kentechnologies')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions zahezone')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions r-techit')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions goldlineit')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions venttech')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions hubify')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions ippartners')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions digione')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions globalip')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions mqdigital')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions onestop')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions tdpcomms')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions sss-tech')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions vire')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions xtremeonline')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions uc8')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions eztel')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions telex')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions nuvatel')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions chasetelco')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions frenchtech')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions quantumblox')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions sbitsolutions')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions 1nexus')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions smartcombusiness')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions asaptg')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions pbit')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions robust')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions resolvergroup')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions cnmtechnologysolutions')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions purecomm')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions estyla')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions siptel')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions amdinnovations')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions ozitc')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions enabla')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions digibean')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions essentialtech')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions cybernova')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions buroservaustralia')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions commstogo')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions futuretechnologies')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions coastcomtech')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions nbnservices')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions aussielocalservices')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions tektris')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions datrys-tech')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions icthub')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions weconnectyou')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions atstelecoms')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions austphone-services')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions madovergroup')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions pvccabling')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions soundwave-retail')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions telequip')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions itlinks')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions quadnet')
            ->everyFifteenMinutes();
    	$schedule->command('services:completeactions nationalphone')
            ->everyFifteenMinutes();
    
		//update 27th
		$schedule->command('services:completeactions_month_end admin2')
            ->monthlyOn(27, '23:45');
        $schedule->command('services:completeactions_month_end aussiecom')
            ->monthlyOn(27, '23:45');
        $schedule->command('services:completeactions_month_end utelecom')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end tridigital')
            ->monthlyOn(27, '23:45');
        $schedule->command('services:completeactions_month_end bigtel')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end nacdigital')
            ->monthlyOn(27, '23:45');
        $schedule->command('services:completeactions_month_end soundwave')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end vosip')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end muletech')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end coveragesolutionsaustralia')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end plexuscomputing')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end socloudy')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end digitalconsulting')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end ormond')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end inspired')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end simply5')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end lpsolutions')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end testreseller')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end rbwifi')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end bunnji')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end ehwtech')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end voicetelecom')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end pritech')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end itsoft')
            ->monthlyOn(27, '23:45');
        $schedule->command('services:completeactions_month_end telelinkbiz')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end keyintegration')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end d-ma')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end divinetel')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end intechmackay')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end qbit')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end mcit')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end sqsolutions')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end byteway')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end smartel')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end vmvault')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end voicecoms')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end bellmax')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end linktel')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end o2')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end quatrix')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end en-linc')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end remotenetworks')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end pibxcommunications')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end 365itconsulting')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end cbg')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end citadel')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end digitalworld')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end eltel')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end ultimatebroadband')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end asv')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end kentechnologies')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end zahezone')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end r-techit')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end goldlineit')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end venttech')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end hubify')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end ippartners')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end digione')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end globalip')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end mqdigital')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end onestop')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end tdpcomms')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end sss-tech')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end vire')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end xtremeonline')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end uc8')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end eztel')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end telex')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end nuvatel')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end chasetelco')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end frenchtech')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end quantumblox')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end sbitsolutions')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end 1nexus')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end smartcombusiness')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end asaptg')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end pbit')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end robust')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end resolvergroup')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end cnmtechnologysolutions')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end purecomm')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end estyla')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end siptel')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end amdinnovations')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end ozitc')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end enabla')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end digibean')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end essentialtech')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end cybernova')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end buroservaustralia')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end commstogo')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end futuretechnologies')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end coastcomtech')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end nbnservices')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end aussielocalservices')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end tektris')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end datrys-tech')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end icthub')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end weconnectyou')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end atstelecoms')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end austphone-services')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end madovergroup')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end pvccabling')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end soundwave-retail')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end telequip')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end itlinks')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end quadnet')
            ->monthlyOn(27, '23:45');
    	$schedule->command('services:completeactions_month_end nationalphone')
            ->monthlyOn(27, '23:45');
    
    
       $schedule->command('assign:selcommservices admin2')
         ->everyFiveMinutes();
    
       $schedule->command('email:sendlodgeorders admin2')
         ->dailyAt('23:50');
    
       $schedule->command('selcomm:ordersstatusemail admin2')
         ->dailyAt('23:50');
    
       $schedule->command('octane:ordersstatusemail admin2')
         ->dailyAt('23:50');
    
       $schedule->command('octane:pendingordersstatusemail admin2')
         ->dailyAt('17:00');
    
	   $schedule->command('service:refreshpoolserviceusage')
            ->dailyAt('21:00');
       
       $schedule->command('complete:appointment')->everyTenMinutes();
    
       $schedule->command('aapt:process-terminations')->everyTenMinutes();
       
       $schedule->command('radius:ip_exhausted')->dailyAt('23:59');
    
       $schedule->command('nbn:daily-notifications')->dailyAt('23:50');
//        $schedule->command('qntrl:update')->everyTenMinutes();
    
       $schedule->command('radius:freeips')
            ->dailyAt('23:50');
    	
       // $schedule->command('sync:nbn-orders')
       //      ->everyFiveMinutes();
       // $schedule->command('assign:selcommservices aussiecom')
       //   ->everyMinute();
            // ->everyFiveSeconds(;
        // $schedule->command('zoauth:refresh')->everyThirtyMinutes();
        // $schedule->command('zoauth:prune')->daily();
        // $schedule->command('model:prune')->weekly();

        // $schedule->call(function () {
        //     $scheduled_tasks = QntrlCard::where('scheduled_time', '<=', now())->whereNotIn('status_updated', ['updated'])->get();
        //     // dd($scheduled_tasks);
        //     foreach ($scheduled_tasks as $task) {

        //         // Update Qntrl Card
        //         $qntrlId = $task->qntrl_id;
        //         $updateStatus = new QntrlController();
        //         $orderStatus = $updateStatus->QntrlScheduler($qntrlId);
        //     }

        // })->everyMinute();

        // $schedule->command('emails:send-daily admin2')->daily();
        // $schedule->command('emails:send-daily aussiecom')->daily();

		 $schedule->command('service:terminate admin2')->dailyAt('23:30');
         $schedule->command('service:terminate aussiecom')->dailyAt('23:30');
    	 $schedule->command('service:terminate utelecom')->dailyAt('23:30');
         $schedule->command('service:terminate tridigital')->dailyAt('23:30');
     	 $schedule->command('service:terminate bigtel')->dailyAt('23:30');
    	 $schedule->command('service:terminate nacdigital')->dailyAt('23:30');
		 $schedule->command('service:terminate soundwave')->dailyAt('23:30');
    	 $schedule->command('service:terminate vosip')->dailyAt('23:30');
    	 $schedule->command('service:terminate muletech')->dailyAt('23:30');
    	 $schedule->command('service:terminate coveragesolutionsaustralia')->dailyAt('23:30');
    	 $schedule->command('service:terminate plexuscomputing')->dailyAt('23:30');
    	 $schedule->command('service:terminate socloudy')->dailyAt('23:30');
    	 $schedule->command('service:terminate digitalconsulting')->dailyAt('23:30');
    	 $schedule->command('service:terminate ormond')->dailyAt('23:30');
    	 $schedule->command('service:terminate inspired')->dailyAt('23:30');
    	 $schedule->command('service:terminate simply5')->dailyAt('23:30');
    	 $schedule->command('service:terminate lpsolutions')->dailyAt('23:30');
    	 $schedule->command('service:terminate testreseller')->dailyAt('23:30');
    	 $schedule->command('service:terminate rbwifi')->dailyAt('23:30');
    	 $schedule->command('service:terminate bunnji')->dailyAt('23:30');
    	 $schedule->command('service:terminate ehwtech')->dailyAt('23:30');
    	 $schedule->command('service:terminate voicetelecom')->dailyAt('23:30');
    	 $schedule->command('service:terminate pritech')->dailyAt('23:30');
    	 $schedule->command('service:terminate itsoft')->dailyAt('23:30');
    	 $schedule->command('service:terminate telelinkbiz')->dailyAt('23:30');
    	 $schedule->command('service:terminate keyintegration')->dailyAt('23:30');
    	 $schedule->command('service:terminate d-ma')->dailyAt('23:30');
    	 $schedule->command('service:terminate divinetel')->dailyAt('23:30');
    	 $schedule->command('service:terminate intechmackay')->dailyAt('23:30');
    	 $schedule->command('service:terminate qbit')->dailyAt('23:30');
    	 $schedule->command('service:terminate mcit')->dailyAt('23:30');
    	 $schedule->command('service:terminate sqsolutions')->dailyAt('23:30');
    	 $schedule->command('service:terminate byteway')->dailyAt('23:30');
    	 $schedule->command('service:terminate smartel')->dailyAt('23:30');
    	 $schedule->command('service:terminate vmvault')->dailyAt('23:30');
    	 $schedule->command('service:terminate voicecoms')->dailyAt('23:30');
    	 $schedule->command('service:terminate bellmax')->dailyAt('23:30');
    	 $schedule->command('service:terminate linktel')->dailyAt('23:30');
    	 $schedule->command('service:terminate o2')->dailyAt('23:30');    	
    	 $schedule->command('service:terminate quatrix')->dailyAt('23:30');
    	 $schedule->command('service:terminate en-linc')->dailyAt('23:30');
    	 $schedule->command('service:terminate remotenetworks')->dailyAt('23:30');
    	 $schedule->command('service:terminate pibxcommunications')->dailyAt('23:30');
    	 $schedule->command('service:terminate 365itconsulting')->dailyAt('23:30');
    	 $schedule->command('service:terminate cbg')->dailyAt('23:30');
    	 $schedule->command('service:terminate citadel')->dailyAt('23:30');
    	 $schedule->command('service:terminate digitalworld')->dailyAt('23:30');
    	 $schedule->command('service:terminate eltel')->dailyAt('23:30');
    	 $schedule->command('service:terminate ultimatebroadband')->dailyAt('23:30');
    	 $schedule->command('service:terminate asv')->dailyAt('23:30');
    	 $schedule->command('service:terminate kentechnologies')->dailyAt('23:30');
    	 $schedule->command('service:terminate zahezone')->dailyAt('23:30');
    	 $schedule->command('service:terminate r-techit')->dailyAt('23:30');
    	 $schedule->command('service:terminate goldlineit')->dailyAt('23:30');
    	 $schedule->command('service:terminate venttech')->dailyAt('23:30');
    	 $schedule->command('service:terminate hubify')->dailyAt('23:30');
    	 $schedule->command('service:terminate ippartners')->dailyAt('23:30');
    	 $schedule->command('service:terminate digione')->dailyAt('23:30');
    	 $schedule->command('service:terminate globalip')->dailyAt('23:30');
    	 $schedule->command('service:terminate mqdigital')->dailyAt('23:30');
    	 $schedule->command('service:terminate onestop')->dailyAt('23:30');
    	 $schedule->command('service:terminate tdpcomms')->dailyAt('23:30');
    	 $schedule->command('service:terminate sss-tech')->dailyAt('23:30');
    	 $schedule->command('service:terminate vire')->dailyAt('23:30');
    	 $schedule->command('service:terminate xtremeonline')->dailyAt('23:30');
    	 $schedule->command('service:terminate uc8')->dailyAt('23:30');
    	 $schedule->command('service:terminate eztel')->dailyAt('23:30');
    	 $schedule->command('service:terminate telex')->dailyAt('23:30');
    	 $schedule->command('service:terminate nuvatel')->dailyAt('23:30');
    	 $schedule->command('service:terminate chasetelco')->dailyAt('23:30');
    	 $schedule->command('service:terminate frenchtech')->dailyAt('23:30');
    	 $schedule->command('service:terminate quantumblox')->dailyAt('23:30');
    	 $schedule->command('service:terminate sbitsolutions')->dailyAt('23:30');
    	 $schedule->command('service:terminate 1nexus')->dailyAt('23:30');
    	 $schedule->command('service:terminate smartcombusiness')->dailyAt('23:30');
    	 $schedule->command('service:terminate asaptg')->dailyAt('23:30');
    	 $schedule->command('service:terminate pbit')->dailyAt('23:30');
    	 $schedule->command('service:terminate robust')->dailyAt('23:30');
    	 $schedule->command('service:terminate resolvergroup')->dailyAt('23:30');
    	 $schedule->command('service:terminate cnmtechnologysolutions')->dailyAt('23:30');
    	 $schedule->command('service:terminate purecomm')->dailyAt('23:30');
    	 $schedule->command('service:terminate estyla')->dailyAt('23:30');
    	 $schedule->command('service:terminate siptel')->dailyAt('23:30');
    	 $schedule->command('service:terminate amdinnovations')->dailyAt('23:30');
    	 $schedule->command('service:terminate ozitc')->dailyAt('23:30');
    	 $schedule->command('service:terminate enabla')->dailyAt('23:30');
    	 $schedule->command('service:terminate digibean')->dailyAt('23:30');
    	 $schedule->command('service:terminate essentialtech')->dailyAt('23:30');
    	 $schedule->command('service:terminate cybernova')->dailyAt('23:30');
    	 $schedule->command('service:terminate buroservaustralia')->dailyAt('23:30');
    	 $schedule->command('service:terminate commstogo')->dailyAt('23:30');
    	 $schedule->command('service:terminate futuretechnologies')->dailyAt('23:30');
    	 $schedule->command('service:terminate coastcomtech')->dailyAt('23:30');
    	 $schedule->command('service:terminate nbnservices')->dailyAt('23:30');
    	 $schedule->command('service:terminate aussielocalservices')->dailyAt('23:30');
    	 $schedule->command('service:terminate tektris')->dailyAt('23:30');
    	 $schedule->command('service:terminate datrys-tech')->dailyAt('23:30');
    	 $schedule->command('service:terminate icthub')->dailyAt('23:30');
    	 $schedule->command('service:terminate weconnectyou')->dailyAt('23:30');
    	 $schedule->command('service:terminate atstelecoms')->dailyAt('23:30');
    	 $schedule->command('service:terminate austphone-services')->dailyAt('23:30');
    	 $schedule->command('service:terminate madovergroup')->dailyAt('23:30');
    	 $schedule->command('service:terminate pvccabling')->dailyAt('23:30');
    	 $schedule->command('service:terminate soundwave-retail')->dailyAt('23:30');
    	 $schedule->command('service:terminate telequip')->dailyAt('23:30');
    	 $schedule->command('service:terminate itlinks')->dailyAt('23:30');
    	 $schedule->command('service:terminate quadnet')->dailyAt('23:30');
    	 $schedule->command('service:terminate nationalphone')->dailyAt('23:30');
    
         $schedule->command('mobileService:completePendingMobileServiceJobs admin2')
                  ->everyFiveMinutes();
         // $schedule->command('mobileService:completePendingMobileServiceJobs aussiecom')
         //          ->everyFiveMinutes();
                  //->appendOutputTo('scheduler.log');

        $schedule->command('datapool:completePendingDatapoolJobs admin2')
                 ->everyFifteenMinutes();
        $schedule->command('datapool:completePendingDatapoolJobs aussiecom')
                 ->everyFifteenMinutes();
        $schedule->command('datapool:completePendingDatapoolJobs utelecom')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs tridigital')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs bigtel')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs nacdigital')
                 ->everyFifteenMinutes();
        $schedule->command('datapool:completePendingDatapoolJobs soundwave')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs vosip')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs muletech')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs coveragesolutionsaustralia')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs plexuscomputing')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs socloudy')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs digitalconsulting')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs ormond')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs inspired')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs simply5')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs lpsolutions')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs testreseller')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs rbwifi')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs bunnji')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs ehwtech')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs voicetelecom')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs pritech')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs itsoft')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs telelinkbiz')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs keyintegration')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs d-ma')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs divinetel')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs intechmackay')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs qbit')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs mcit')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs sqsolutions')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs byteway')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs smartel')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs vmvault')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs voicecoms')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs bellmax')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs linktel')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs o2')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs quatrix')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs en-linc')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs remotenetworks')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs pibxcommunications')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs 365itconsulting')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs cbg')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs citadel')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs digitalworld')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs eltel')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs ultimatebroadband')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs asv')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs kentechnologies')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs r-techit')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs zahezone')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs goldlineit')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs venttech')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs hubify')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs ippartners')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs digione')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs globalip')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs mqdigital')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs onestop')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs tdpcomms')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs sss-tech')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs vire')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs xtremeonline')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs uc8')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs eztel')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs telex')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs nuvatel')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs chasetelco')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs frenchtech')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs quantumblox')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs sbitsolutions')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs 1nexus')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs smartcombusiness')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs asaptg')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs pbit')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs robust')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs resolvergroup')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs cnmtechnologysolutions')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs purecomm')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs estyla')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs siptel')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs amdinnovations')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs ozitc')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs enabla')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs digibean')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs essentialtech')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs cybernova')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs buroservaustralia')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs commstogo')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs futuretechnologies')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs coastcomtech')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs nbnservices')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs aussielocalservices')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs tektris')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs datrys-tech')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs icthub')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs weconnectyou')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs atstelecoms')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs austphone-services')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs madovergroup')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs pvccabling')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs soundwave-retail')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs telequip')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs itlinks')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs quadnet')
                 ->everyFifteenMinutes();
    	$schedule->command('datapool:completePendingDatapoolJobs nationalphone')
                 ->everyFifteenMinutes();
    
    	
    
        $schedule->command('send:esim-emails admin2')->everyMinute();
        $schedule->command('send:esim-emails aussiecom')->everyMinute();
        $schedule->command('send:esim-emails utelecom')->everyMinute();
    	$schedule->command('send:esim-emails tridigital')->everyMinute();
        $schedule->command('send:esim-emails bigtel')->everyMinute();
    	$schedule->command('send:esim-emails nacdigital')->everyMinute();
    	$schedule->command('send:esim-emails soundwave')->everyMinute();
    	$schedule->command('send:esim-emails vosip')->everyMinute();
    	$schedule->command('send:esim-emails muletech')->everyMinute();
    	$schedule->command('send:esim-emails coveragesolutionsaustralia')->everyMinute();
    	$schedule->command('send:esim-emails plexuscomputing')->everyMinute();
    	$schedule->command('send:esim-emails socloudy')->everyMinute();
    	$schedule->command('send:esim-emails digitalconsulting')->everyMinute();
    	$schedule->command('send:esim-emails ormond')->everyMinute();
    	$schedule->command('send:esim-emails inspired')->everyMinute();
    	$schedule->command('send:esim-emails simply5')->everyMinute();
    	$schedule->command('send:esim-emails lpsolutions')->everyMinute();
    	$schedule->command('send:esim-emails testreseller')->everyMinute();
    	$schedule->command('send:esim-emails rbwifi')->everyMinute();
    	$schedule->command('send:esim-emails bunnji')->everyMinute();
    	$schedule->command('send:esim-emails ehwtech')->everyMinute();
    	$schedule->command('send:esim-emails voicetelecom')->everyMinute();
    	$schedule->command('send:esim-emails pritech')->everyMinute();
    	$schedule->command('send:esim-emails itsoft')->everyMinute();
    	$schedule->command('send:esim-emails telelinkbiz')->everyMinute();
    	$schedule->command('send:esim-emails keyintegration')->everyMinute();
    	$schedule->command('send:esim-emails d-ma')->everyMinute();
    	$schedule->command('send:esim-emails divinetel')->everyMinute();
    	$schedule->command('send:esim-emails intechmackay')->everyMinute();
    	$schedule->command('send:esim-emails qbit')->everyMinute();
    	$schedule->command('send:esim-emails mcit')->everyMinute();
    	$schedule->command('send:esim-emails sqsolutions')->everyMinute();
    	$schedule->command('send:esim-emails byteway')->everyMinute();
    	$schedule->command('send:esim-emails smartel')->everyMinute();
    	$schedule->command('send:esim-emails vmvault')->everyMinute();
		$schedule->command('send:esim-emails voicecoms')->everyMinute();
    	$schedule->command('send:esim-emails bellmax')->everyMinute();
    	$schedule->command('send:esim-emails linktel')->everyMinute();
    	$schedule->command('send:esim-emails o2')->everyMinute();
    	$schedule->command('send:esim-emails quatrix')->everyMinute();
    	$schedule->command('send:esim-emails en-linc')->everyMinute();
    	$schedule->command('send:esim-emails remotenetworks')->everyMinute();
    	$schedule->command('send:esim-emails pibxcommunications')->everyMinute();
    	$schedule->command('send:esim-emails 365itconsulting')->everyMinute();
    	$schedule->command('send:esim-emails cbg')->everyMinute();
    	$schedule->command('send:esim-emails citadel')->everyMinute();
        $schedule->command('send:esim-emails digitalworld')->everyMinute();
        $schedule->command('send:esim-emails eltel')->everyMinute();
    	$schedule->command('send:esim-emails ultimatebroadband')->everyMinute();
    	$schedule->command('send:esim-emails asv')->everyMinute();
    	$schedule->command('send:esim-emails kentechnologies')->everyMinute();
    	$schedule->command('send:esim-emails zahezone')->everyMinute();
    	$schedule->command('send:esim-emails r-techit')->everyMinute();
    	$schedule->command('send:esim-emails goldlineit')->everyMinute();
    	$schedule->command('send:esim-emails venttech')->everyMinute();
    	$schedule->command('send:esim-emails hubify')->everyMinute();
    	$schedule->command('send:esim-emails ippartners')->everyMinute();
    	$schedule->command('send:esim-emails digione')->everyMinute();
    	$schedule->command('send:esim-emails globalip')->everyMinute();
    	$schedule->command('send:esim-emails mqdigital')->everyMinute();
    	$schedule->command('send:esim-emails onestop')->everyMinute();
    	$schedule->command('send:esim-emails tdpcomms')->everyMinute();
    	$schedule->command('send:esim-emails sss-tech')->everyMinute();
    	$schedule->command('send:esim-emails vire')->everyMinute();
    	$schedule->command('send:esim-emails xtremeonline')->everyMinute();
    	$schedule->command('send:esim-emails uc8')->everyMinute();
    	$schedule->command('send:esim-emails eztel')->everyMinute();
    	$schedule->command('send:esim-emails telex')->everyMinute();
    	$schedule->command('send:esim-emails nuvatel')->everyMinute();
    	$schedule->command('send:esim-emails chasetelco')->everyMinute();
    	$schedule->command('send:esim-emails frenchtech')->everyMinute();
    	$schedule->command('send:esim-emails quantumblox')->everyMinute();
    	$schedule->command('send:esim-emails sbitsolutions')->everyMinute();
    	$schedule->command('send:esim-emails 1nexus')->everyMinute();
    	$schedule->command('send:esim-emails smartcombusiness')->everyMinute();
    	$schedule->command('send:esim-emails asaptg')->everyMinute();
    	$schedule->command('send:esim-emails pbit')->everyMinute();
    	$schedule->command('send:esim-emails robust')->everyMinute();
    	$schedule->command('send:esim-emails resolvergroup')->everyMinute();
    	$schedule->command('send:esim-emails cnmtechnologysolutions')->everyMinute();
    	$schedule->command('send:esim-emails purecomm')->everyMinute();
    	$schedule->command('send:esim-emails estyla')->everyMinute();
    	$schedule->command('send:esim-emails siptel')->everyMinute();
    	$schedule->command('send:esim-emails amdinnovations')->everyMinute();
    	$schedule->command('send:esim-emails ozitc')->everyMinute();
    	$schedule->command('send:esim-emails enabla')->everyMinute();
    	$schedule->command('send:esim-emails digibean')->everyMinute();
    	$schedule->command('send:esim-emails essentialtech')->everyMinute();
    	$schedule->command('send:esim-emails cybernova')->everyMinute();
    	$schedule->command('send:esim-emails buroservaustralia')->everyMinute();
    	$schedule->command('send:esim-emails commstogo')->everyMinute();
    	$schedule->command('send:esim-emails futuretechnologies')->everyMinute();
    	$schedule->command('send:esim-emails coastcomtech')->everyMinute();
    	$schedule->command('send:esim-emails nbnservices')->everyMinute();
    	$schedule->command('send:esim-emails aussielocalservices')->everyMinute();
    	$schedule->command('send:esim-emails tektris')->everyMinute();
    	$schedule->command('send:esim-emails datrys-tech')->everyMinute();
    	$schedule->command('send:esim-emails icthub')->everyMinute();
    	$schedule->command('send:esim-emails weconnectyou')->everyMinute();
    	$schedule->command('send:esim-emails atstelecoms')->everyMinute();
    	$schedule->command('send:esim-emails austphone-services')->everyMinute();
    	$schedule->command('send:esim-emails madovergroup')->everyMinute();
    	$schedule->command('send:esim-emails pvccabling')->everyMinute();
    	$schedule->command('send:esim-emails soundwave-retail')->everyMinute();
    	$schedule->command('send:esim-emails telequip')->everyMinute();
    	$schedule->command('send:esim-emails itlinks')->everyMinute();
    	$schedule->command('send:esim-emails quadnet')->everyMinute();
    	$schedule->command('send:esim-emails nationalphone')->everyMinute();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
