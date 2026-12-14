<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Http\Livewire\Superloop\NbnServicesList;
use App\Http\Livewire\Superloop\ServiceHealthChecks;
use App\Http\Livewire\Superloop\OrderDetail;
use App\Http\Livewire\Superloop\ServiceDetail;
use App\Http\Livewire\Superloop\OrdersList;
use App\Http\Controllers\CarrierController;
use App\Http\Controllers\SimCardController;
use App\Http\Controllers\LoginController;
use App\Http\Middleware\TeamSubdomainMiddleware;
use App\Http\Controllers\ServiceQualificationController;
use App\Http\Controllers\ServiceQualificationControllerTest;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use App\Http\Controllers\Api\Auth\QntrlController;
use App\Http\Controllers\Api\Auth\QntrlControllerTest;
use App\Http\Controllers\Api\Auth\SuperloopQntrlController;
use App\Http\Controllers\Api\Auth\NBNServicesController;
use App\Http\Controllers\Api\Auth\SimcardQntrlController;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;
use Stancl\Tenancy\Features\UserImpersonation;
use App\Http\Controllers\DataPoolController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ResellerController;
use App\Http\Controllers\MobileplanController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\EmailController;
use App\Http\Controllers\ReportViewController;
use App\Http\Controllers\ServicesController;
use App\Http\Controllers\QntrlNewController;
use App\Http\Controllers\QntrlNewControllerTest;
use App\Http\Controllers\AaptServicesController;
use App\Http\Livewire\Superloop\ListOrders;
use App\Http\Livewire\Superloop\ListNbnServices;
use App\Http\Livewire\Superloop\AddService;
use App\Http\Livewire\Superloop\UpdateService;
use App\Http\Livewire\Superloop\ServiceDetails;
use App\Http\Livewire\Superloop\OrderDetails;
use App\Http\Livewire\Superloop\RadiusIPList;
use App\Http\Controllers\Api\Auth\NBNController;
use App\Http\Livewire\Superloop\AddServices;
use App\Http\Livewire\Superloop\UpdateServices;
use App\Http\Livewire\MfaEnrollment;
use App\Http\Livewire\MfaChallenge;
// use App\Http\Controllers\TraceLogsController;

/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
|
| Here you can register the tenant routes for your application.
| These routes are loaded by the TenantRouteServiceProvider.
|
| Feel free to customize them however you want. Good luck!
|
*/
// Route::group(['middleware' => 'tenancy.enforce'], function () {
//     Auth::routes();
// });

Route::middleware([
    'web',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
])->group(function () {

    Route::post('/user-login', [LoginController::class, 'loginUser'])
        ->name('user.login');

    Route::get('/mfa/enroll', MfaEnrollment::class)
        ->name('mfa.enroll');
	Route::get('/mfa/challenge', MfaChallenge::class)
    	->name('mfa.challenge');

});

Route::middleware([
    // 'auth',
    'auth:sanctum',
    'verified',
    'universal',
    // 'auth:tenant',
    'web',
    InitializeTenancyByDomain::class,
    // TeamSubdomainMiddleware::class,
    PreventAccessFromCentralDomains::class,
])->group(function () {
    Route::get('/', function () {
        return view('auth.login');
    });

    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    // Route::get('/superloop/orders/create', function () {
    //     return view('superloop.orders.create');
    // })->name('nbn.order.create');

    // Route::get('/superloop/location/search', function () {
    //     return view('superloop.location.search');
    // })->name('sq.search');
    // Route::get('/superloop/location/qualification', function () {
    //     return view('superloop.location.qualification');
    // })->name('sq.qualify');

    //Test qualification Superloop Start
	Route::prefix('qntrlsuperloop')->as('qntrlsuperloop.')->controller(SuperloopQntrlController::class)->group(function() {
        Route::get('index', 'index')->name('index');
        Route::get('create', 'create')->name('create');
        Route::post('store', 'store')->name('store');
        // Route::get('show/{id}', 'show')->name('show');
        Route::get('{id}/edit', 'edit')->name('edit');
        Route::post('{update', 'update')->name('update');
        Route::delete('delete/{id}', 'delete')->name('delete');
    });

    Route::prefix('qntrlservices')->as('qntrlservices.')->controller(NBNServicesController::class)->group(function() {
        // Route::get('index', 'index')->name('index');
        // Route::get('create', 'create')->name('create');
        // Route::post('store', 'store')->name('store');
        // Route::get('show/{id}', 'show')->name('show');
        // Route::get('{id}/edit', 'edit')->name('edit');
        // Route::post('{id}/update', 'update')->name('update');
    	Route::get('auth/{username}', 'showAuth')->name('authentications');
    	Route::get('status/{username}', 'showStatus')->name('status');
        Route::post('delete-appointment', 'deleteAppointment')->name('deleteAppointment');
    	// Route::post('cancel', 'cancel')->name('cancel');
		// Route::post('suspend', 'suspend')->name('suspend');
		// Route::post('reactivate', 'reactivate')->name('reactivate');
    	// Route::post('aaptcancel', 'aaptCancel')->name('aaptcancel');
    });

    Route::prefix('transferorders')->as('qntrltest.')->controller(QntrlControllerTest::class)->group(function() {
        Route::get('index', 'index')->name('index');
        Route::get('create', 'create')->name('create');
        Route::post('store', 'store')->name('store');
        // Route::get('show/{id}', 'show')->name('show');
        Route::get('{id}/edit', 'edit')->name('edit');
        Route::post('{update', 'update')->name('update');
        Route::delete('delete/{id}', 'delete')->name('delete');
    });

    Route::get('/nbn/location/search', function () {
        return view('superloop.location.searchtest');
    })->name('sq.searchtest');

    Route::get('/nbn/location/qualification', function () {
        return view('superloop.location.qualificationtest');
    })->name('sq.qualifytest');

	Route::get('/nbn/orders/create', function () { 
        return view('superloop.orders.createtest');
    })->name('nbn.order.createtest');

	Route::get('resellerconfig', function () {
        return view('superloop.resellerconfig');
    })->name('resellerconfig');

    Route::get('speedconfig', function () {
        return view('superloop.speedconfig');
    })->name('speedconfig');
    //End

    Route::resource('sq', ServiceQualificationController::class);
    Route::resource('carriers', CarrierController::class);
    Route::resource('simcards', SimCardController::class);
    Route::get('/teams', function () {
        return view('teams.list');
    })->name('teams.index');

    Route::get('/users', function () {
        return view('users');
    })->name('users');

    Route::get('/users/create', function () {
        return view('users.create');
    })->name('users.create');


    Route::get('email/emailPdf', [EmailController::class, 'emailPdf'])->name("email.emailPdf");
    Route::resource('email', EmailController::class);

    // Route::get('/send-mail',[EmailController::class,'sendMailWithPdf']);
    Route::get('reporttests/download', [ReportController::class, 'generatePDF'])->name("reporttests.download");
    Route::get('report/stream', [ReportController::class, 'streamPDF'])->name("report.stream");
    Route::resource('reporttests', ReportController::class);

    Route::get('reports/reportcustomisation', function () {
        return view('reports.reportcustomization');
    })->name('reportcustomization');


    Route::get('reports/reportgeneration', function () {
        return view('reports.reportgeneration');
    })->name('reportgeneration');

	Route::get('port/bulkporting', function () {
        return view('port.bulkporting');
    })->name('bulkporting');

	Route::get('bulkresellerchange', function () {
        return view('bulkactions.bulkresellerchange');
    })->name('bulkresellerchange');

    Route::prefix('qntrl')->as('qntrl.')->controller(QntrlController::class)->group(function() {
        Route::get('index', 'index')->name('index');
        Route::get('create', 'create')->name('create');
        Route::post('store', 'store')->name('store');
        Route::get('show/{id}', 'show')->name('show');
        Route::get('{id}/edit', 'edit')->name('edit');
        Route::post('{update', 'update')->name('update');
        Route::delete('delete/{id}', 'delete')->name('delete');
    });

    Route::prefix('simcard-qntrl')->as('simcard-qntrl.')->controller(SimcardQntrlController::class)->group(function() {
        Route::get('index', 'index')->name('index');
        Route::get('create', 'create')->name('create');
        Route::post('store', 'store')->name('store');
        Route::get('show/{id}', 'show')->name('show');
        Route::get('{id}/edit', 'edit')->name('edit');
        Route::post('{update', 'update')->name('update');
        Route::get('redirectToZoho', 'redirectToZoho')->name('redirectToZoho');
        Route::get('handleCallback', 'handleCallback')->name('handleCallback');

        Route::get('handleCallbackTwo', 'handleCallbackTwo')->name('handleCallbackTwo');


        Route::delete('delete/{id}', 'delete')->name('delete');
    });


    Route::get('datapools/manage/{id}', [DataPoolController::class, 'manage'])->name('datapools.manage');
    Route::get('datapools/{id}/add-bolton', [DataPoolController::class, 'addBolton'])->name('datapools.add-bolton');
    Route::get('datapools/{id}/delete', [DataPoolController::class, 'delete'])->name('datapools.delete');
    //Route::get('datapools/{id}/add_data_topup', [DataPoolController::class, 'addDataTopUp'])->name('datapools.addDataTopup');
    Route::get('datapools/manage/{id}/add_services', [DataPoolController::class, 'addService'])->name('datapools.manage.add');
    Route::get('datapools/manage/{id}/add_services_bulk', [DataPoolController::class, 'addServicesBulk'])->name('datapools.manage.add.fromFile');
    Route::get('datapools/manage/{id}/transfer_services_bulk', [DataPoolController::class, 'transferServicesBulk'])->name('datapools.manage.transfer.fromFile');
    //Route::get('datapools/{id}/data_limit_config', [DataPoolController::class, 'dataLimitConfig'])->name('datapools.dataLimitConfig');
    Route::get('datapools/{id}/data_consumption', [DataPoolController::class, 'dataConsumption'])->name('datapools.dataConsumption');
    Route::resource('datapools', DataPoolController::class);

    Route::get('customers/search', [CustomerController::class, 'searchCustomer'])->name("customers.search");
    Route::resource('customers', CustomerController::class);
    Route::get('mobileplans/assign', [MobileplanController::class, 'assignMobilePlan'])->name("mobileplans.assign");
    Route::resource('mobileplans', MobileplanController::class);
    Route::get('orders/view-new-order/{id}',[OrderController::class, 'viewNewOrder'])->name('orders.view.new.order');
    Route::get('orders/view-complete-order/{id}',[OrderController::class, 'viewCompleteOrder'])->name('orders.view.complete.order');
    Route::get('orders/view-data-chart/{id}',[OrderController::class, 'viewDataChart'])->name('orders.view.complete.datachart');
    Route::get('orders/update-product-access/{id}',[OrderController::class, 'updateProductAccess'])->name('orders.view.complete.updateprodcutaccess');
    Route::get('orders/view-order-details/{id}',[OrderController::class, 'viewOrderDetails'])->name('orders.view.complete.vieworderdetails');
    Route::get('orders/view-address-details/{id}',[OrderController::class, 'viewAddressDetails'])->name('orders.view.complete.viewaddressdetails');
    Route::get('orders/redirectToZoho',[OrderController::class, 'redirectToZoho'])->name('orders.redirectToZoho');
    Route::get('orders/handleCallback',[OrderController::class, 'handleCallback'])->name('orders.handleCallback');
    Route::get('orders/traceLogs',[OrderController::class, 'traceLogs'])->name('orders.traceLogs');
    Route::get('orders/selcomm-traceLogs',[OrderController::class, 'selcommTraceLogs'])->name('orders.selcommTraceLogs');
    Route::resource('orders', OrderController::class);

    Route::resource('services', ServicesController::class);
    Route::resource('supporttickets', SupportTicketController::class);
    // Route::get('trace-logs', TraceLogsController::class,'index')->name('tracelogs.index');
    
    // Start -Commented after AAPT Diagnostic Tools Implementation 2026-08-05 
    // Route::get('/aapt', [AaptServicesController::class, 'index'])->name('reset');
    // Route::post('/aapt', [AaptServicesController::class, 'handleFirstApiCall']);
    // Route::post('/aapt/portreset', [AaptServicesController::class, 'handleSecondApiCall']);
    // Route::post('/aapt/device-reset', [AaptServicesController::class,'handleDeviceReset']);
    // Route::post('/aapt/poll', [AaptServicesController::class, 'pollLastEndpoint']);	
    // End -Commented after AAPT Diagnostic Tools Implementation 2026-08-05  
																   
    // Route::get('neworders', [QntrlNewController::class, 'index'])->name('neworders') ;
    Route::get('neworders', [QntrlNewControllerTest::class, 'index'])->name('neworderstest') ;
    // Route::get('neworders-details/{id}', [QntrlNewController::class, 'orderDetails'])->name('orderdetails');
	// Route::get('neworders-details/{id}', [QntrlNewControllerTest::class, 'orderDetails'])->name('orderdetailstest');

	Route::get('/nbn/orders/{type}', ListOrders::class)
    	->name('orders.nbn')
    	->whereIn('type', ['new', 'transfer']);

	Route::get('/nbn/nbn-services', ListNbnServices::class)
    ->name('superloop.nbn-services');

	Route::get('/nbn/nbn-service/create', AddService::class)
    ->name('superloop.create-nbn-service');

	Route::get('/nbn/nbn-service/update/{card}', UpdateService::class)
	->name('superloop.update-nbn-service');

	Route::get('/nbn/nbn-service/show/{card}', ServiceDetails::class)
	->name('superloop.show-nbn-service');
	
	Route::get('/nbn/orders/show/{card}', OrderDetails::class)
    	->name('superloop.show-nbn-order');
	
	Route::get('/nbn/radius-ip-list', RadiusIPList::class)
    	->name('radius.ip');

   Route::get('/unit-types', function () {
        return view('mobileplans.unit_types');
    })->name('unit.types');

    // Test NBN Routes - Start
	Route::resource('sqlist', ServiceQualificationControllerTest::class);

    Route::get('/nbn/locationsearch', function () { // Location Search
        return view('superloop.location.search');
    })->name('sq.search');
    Route::get('/superloop/qualifylocation', function () { // Qualify Location
        return view('superloop.location.qualification');
    })->name('sq.qualify');

    Route::get('/nbn/order/create', function () { //Create Order
        return view('superloop.orders.create');
    })->name('nbn.order.create');

	Route::get('/nbn-orders/{type}', OrdersList::class)->name('nbn.orders')
    ->whereIn('type', ['new', 'transfer']);

	Route::get('/nbn-services', NbnServicesList::class)->name('nbn.services');

    Route::get('services/show/{id}', ServiceDetail::class)
	->name('show.nbn-service');
	
	Route::get('orders/show/{id}', OrderDetail::class)
    	->name('show.nbn-order');

	Route::get('/add/nbn-service', AddServices::class)
    ->name('add.nbn-service');

	Route::get('/update/nbn-service/{id}', UpdateServices::class)
	->name('update.nbn-service');
//     Route::post('qntrl/store', [QntrlController::class, 'store'])->name('qntrl.store'); //Save Order

    Route::get('/service/status/{username}', [NBNController::class, 'showStatus'])->name('status');
    Route::get('/service/auth/{username}', [NBNController::class, 'showAuth'])->name('authentications');
    Route::post('/delete-appointment', [NBNController::class, 'deleteAppointment'])->name('deleteAppointment');
	// Service Health Check
    Route::get('/service/{id}/service-health', ServiceHealthChecks::class)->name('service-health-check');
    // Test NBN Routes - End
});
