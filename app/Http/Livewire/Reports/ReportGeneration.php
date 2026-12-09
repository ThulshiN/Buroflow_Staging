<?php
namespace App\Http\Livewire\Reports;

use App\Http\Controllers\ReportController;
use App\Imports\ImportPortOutReport;
use App\Models\Order;
use App\Models\Reseller;
use App\Models\SelcommServiceOrder;
use Closure;
use Doctrine\DBAL\Driver\Mysqli\Initializer\Options;
use Filament\Forms\Components\DatePicker;
use Livewire\Component;
use Filament\Forms\Components;
use Filament\Forms;
use Filament\Forms\Components\Grid;
use App\Models\ServiceQualification;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use App\Http\Integrations\APIHub\Requests\SuperloopLocationQualificationRequest;
use App\Models\Tenant;
use App\Models\User;
use PhpOption\Option;
use Redirect;
use Illuminate\Support\Facades\Hash;
use App\Actions\ResetStars;
use Filament\Forms\Components\Button;
use Filament\Forms\Components\Actions\Action;
use Illuminate\Support\Facades\Mail;
use APP;
use App\Mail\ReportMail;
use App\Models\MobileService;
use App\Models\Customer;
use App\Models\ResellerMobileChangeLog;
use App\Models\ResellerMobileChangeLogs;
use App\Models\SimCard;
use Artisaninweb\SoapWrapper\SoapWrapper;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Reports;
use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\File;
use App\Mail\SendPdf;
use Filament\Notifications\Notification;
use Livewire\TemporaryUploadedFile;
use Filament\Forms\Components\Wizard;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\Blade;
//use League\Csv\Reader;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\reader;
use PhpOffice\PhpSpreadsheet\IOFactory;
use App\Imports\PortOutImport;
use App\Models\OrderDetails;
use App\Models\ReportFile;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use Illuminate\Support\Facades\Http;
use App\Models\ServiceDetail;
use App\Models\NBNServiceActionLog;
use App\Models\NbnSelcommServiceOrder;
use App\Models\NbnSelcommTraceLog;
use App\Models\NbnRetailPackageOption;
use App\Models\NbnWholesalePackageOption;

class reportgeneration extends Component implements HasForms
{
    use InteractsWithForms;
    public $send_email;
    public $date_from;
    public $date_to;
    public $report_type;
    public $format = "csv";
    public $reseller_name;
    public $emails;
    public $action;
    public $csv_file;
    public $hide_dates = true;
    public $hide_upload = true;
    public $hide_field = true;
    public $hide_action = true;
    const PORT_OUT_REPORT = 1;
    const SELCOMM_REPORT = 2;
    const REPORT_SIM_CARDS = 3;
    const REPORT_ALLOCATED_SIM = 4;
    const REPORT_UNALLOCATED_SIM = 5;
    const REPORT_SERVICE_DETAIL = 6;
    const REPORT_MOBILE_SERVICES = 7;
    const UPDATE_REPORT = 8;
    const ORDER_REPORT = 9;
    const NBN_BILLING = 10;	
    const BUROFLOW_NBN_BILLING = 11;	
    const NBN_SERVICE_LIST_REPORT = 12;	
    const FORMAT_PDF = 'pdf';
    const FORMAT_CSV = 'csv';

    public function mount(): void
    {
        if (tenant()) {
            $this->tenant_id = tenant()->id;
        }
    }


    public function hideDateField($state)
    {
        if ($state != null) {
            $this->report_type = $state;
            if ($state == "7" || $state == "8" || $state == "9" || $state == "10") {
                $this->hide_dates = true;
            } else {
                $this->hide_dates = false;
            }
        } else {
            $this->hide_dates = false;
        }
    }

    public function hideFields($state)
    {
        if ($state != null) {
            $this->report_type = $state;
            if ($state == "1") {
                $this->hide_field = true;
            } else {
                $this->hide_field = false;
            }
        } else {
            $this->hide_field = false;
        }
       

    }

	public function hideEmail($state)
    {
        if ($state != null) {
            $this->report_type = $state;
            if ($state == "10" || $state == "11" || $state == "12") {
                $this->hide_email = true;
            } else {
                $this->hide_email = false;
            }
        } else {
            $this->hide_email = false;
        }
       

    }
    public function hideUploadField($state)
    {
        if ($state != null) {
            $this->report_type = $state;
            if ($state == "1") {
                $this->hide_upload = false;
            } else {
                $this->hide_upload = true;
            }
        } else {
            $this->hide_dates = true;
        }
    }

    public function hideAction($state)
    {
        if ($state != null) {
            $this->report_type = $state;
            if ($state == null) {
                $this->hide_action = true;
            } else {
                $this->hide_action = false;
            }
        } else {
            $this->hide_action = false;
        }
    }

    public function resellerOption($state)
    {

        if ($state != null) {
            $this->report_type = $state;
            if ($this->tenant_id == 'admin2') {
                if ($state == "6") {
                    $resellerOption = ['all' => "All Resellers"] + Reseller::pluck('reseller_name', 'id')->toArray();
                } else {

                    $resellerOption = ['all' => "All Resellers"] + Reseller::pluck('reseller_name', 'id')->toArray();
                }
            	asort($resellerOption);
                return $resellerOption;
            }
        }
    }

    public function formatOption($state)
    {

        if ($state != null) {
            $this->report_type = $state;
            if ($state == "9" || $state == "2" || $state == "10" || $state == "11" || $state == "12") {
                $formatOption = ['csv' => 'CSV'];
            } else {

                $formatOption = [
                    'pdf' => 'PDF',
                    'csv' => 'CSV'
                ];
            }
            return $formatOption;
        }
    }
    public function actionTypes($state)
    {

        if ($state != null) {
            $this->report_type = $state;
            if ($state == "1") {
                $actionTypes = ['upload_report' => 'Upload Port Out Report'];
            }elseif ($state == "10" || $state == "11" || $state == "12") {
                $actionTypes = ['generate' => 'Generate Report',];
            }else {

                $actionTypes = [
                    'email' => 'Email',
                    'generate' => 'Generate Report',
                    // 'upload_report' => 'Upload Port Out Report',
                ];
            }
            return $actionTypes;
        }
    }


    protected function getFormSchema(): array
    {

        $reportTypeOptions = [
            '1' => 'MOBILE PORT OUT REPORT',
            '2' => 'SELCOMM ORDERS STATUS REPORT',
            '3' => 'SIM CARD INVENTORY',
            '4' => 'ALLOCATED SIM BY RESELLER',
            '5' => 'UNALLOCATED SIM BY RESELLER',
            '6' => 'MOBILE SERVICE LISTING REPORT BY RESELLER',
            '7' => 'MOBILE SERVICES TO GET BILLED IN THE LAST 24HRS ',
            '8' => 'LAST 24HR CHANGES TO MOBILE SERVICES',
            '9' => 'MOBILE NEW ORDERS',
            // '10' => 'NBN BILLING',
            '11' => 'BUROFLOW NBN BILLING',
        	'12' => 'NBN SERVICE LIST REPORT',
        ];

        if ($this->tenant_id != 'admin2') {
            $reportTypeOptions = [
                '9' => 'NEW ORDERS',
            ];
        }

        return [
            Wizard::make([
                Wizard\Step::make('Report Generation')
                    ->icon('gmdi-insert-chart')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('report_type')
                            ->label('Report Type')
                            ->options($reportTypeOptions)
                            ->required()
                            ->autofocus()
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                $this->hideDateField($state);
                                $this->resellerOption($state);
                                $this->hideUploadField($state);
                                $this->hideFields($state);
                                $this->hideAction($state);
                            	$this->hideEmail($state);
                            
                            	$actionTypes = $this->actionTypes($state);
        						if (!empty($actionTypes) && count($actionTypes) === 1) {
            						$set('action', array_key_first($actionTypes));
        						}
                            })
                            ->columnSpan(1),

                        Forms\Components\FileUpload::make('csv_file')
                            ->label('Upload CSV/Excel File')
                            ->acceptedFileTypes([
        						'application/vnd.ms-excel', 
        						'application/ms-excel', 
        						'application/msexcel', 
       							'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 
        						'text/csv',  // Added MIME type for CSV
        						'text/plain',  // Added MIME type for plain text, commonly used for CSV
        						'application/csv',  // Added another MIME type for CSV
        						'excel/*'
    						])
                            ->required()
                            ->columnSpan(1)
                            ->hidden(fn(Closure $get): bool => $get('hide_upload')),

                        Forms\Components\Select::make('format')
                            ->label('Report Format')
                            ->reactive()
                            ->options($this->formatOption($this->report_type))
                            ->required()
                            ->autofocus()
                            ->columnSpan(1)
                            ->hidden(fn(Closure $get): bool => $get('hide_field')),

                        Forms\Components\DatePicker::make('date_from')
                            ->label("From")
                            ->required()
                    		->default(now()->subDays(30))
                            ->displayFormat('d-m-Y')
                            ->autofocus()
                            ->columnSpan(1)
                            ->maxDate(now())
                            ->hidden(fn($get) => $get('hide_field') || $get('hide_dates')),

                        Forms\Components\DatePicker::make('date_to')
                            ->label('To')
                            ->required()
                    		->default(now())
                            ->displayFormat('d-m-Y')
                            ->autofocus()
                            ->columnSpan(1)
                            ->maxDate(now())
                            ->hidden(fn($get) => $get('hide_field') || $get('hide_dates')),

                        Forms\Components\Select::make('reseller_name')
                            ->label('Reseller')
                            ->reactive()
                            ->options($this->resellerOption($this->report_type))
                            ->autofocus()
                            ->columnSpan(1)
                            ->hidden(fn($get) => $get('hide_field') || $this->tenant_id != 'admin2' || $this->report_type =='2'),

                        Forms\Components\Select::make('emails')
                            ->label('Email Address')
                            ->multiple()
                            ->options(User::pluck('email', 'email')->toArray())
                            ->hidden(fn(Closure $get): bool => $get('hide_field') || $get('hide_email')),

                        Forms\Components\Radio::make('action')
                            ->options($this->actionTypes($this->report_type))
                            ->required()
                            ->hidden(fn(Closure $get): bool => $get('hide_action')),
                    ])
            ])
                ->submitAction(new HtmlString(Blade::render(<<<'BLADE'
    <x-filament::button
        type="submit"
        size="sm"
        wire:loading.attr="disabled"
        wire:target="submit"
    >
        <span wire:loading.remove wire:target="submit">
            Submit
        </span>
        <span wire:loading wire:target="submit">
            Submitting...
        </span>
    </x-filament::button>
BLADE
)))

        ];


    }

    public function submit()
    {

        $state = $this->form->getState();
        $data = [
            "report_type" => isset($state['report_type']) ? $state['report_type'] : null,
            "csv_file" => isset($state['csv_file']) ? $state['csv_file'] : null,
            "format" => isset($state['format']) ? $state['format'] : null,
            "date_from" => isset($state['date_from']) ? $state['date_from'] : null,
            "date_to" => isset($state['date_to']) ? $state['date_to'] : null,
            "reseller_name" => isset($state['reseller_name']) ? $state['reseller_name'] : null,
            "emails" => isset($state['emails']) ? $state['emails'] : null,
            "action" => isset($state['action']) ? $state['action'] : null,


        ];
        if ($state['action'] == "email") {
            if ($state['emails'] != null) {
                $maildata = [
                    "email" => $data["emails"],
                	"title" => "Reports",
                    "body" => "Please find attached the latest reports for your review.",
                ];

                if ($data['report_type'] == self::REPORT_SIM_CARDS) {
                    $simCards = $this->getUserData($data);

                    if (empty($simCards['simCards'])) {
                        Notification::make()
                            ->title('Error')
                            ->body('Error: No data available.')
                            ->status('danger') // This sets the notification to be an error notification
                            ->send();
                    } else {
                        if ($data['format'] == self::FORMAT_PDF) {
                            $view = 'pdf.simcardinventory';
                            $repoData = ['simCards' => $simCards['simCards']];
                            $repoName = 'Sim Cards.pdf';

                            $pdf = \App::make('dompdf.wrapper');
                            $pdf = PDF::loadView($view, $repoData);

                            Mail::send('reports.mail', $maildata, function ($message) use ($maildata, $pdf) {
                                $message->to($maildata["email"])
                                    ->subject($maildata["title"])
                                    ->attachData($pdf->output(), "Sim Cards.pdf");

                            });
                            $this->redirectRoute('report.stream', ['view' => $view, 'repoData' => $repoData, 'repoName' => $repoName,]);
                        } else if ($data['format'] == self::FORMAT_CSV) {
                            $csvFileName = storage_path('app/Sim Cards.csv');
                            $csvFile = fopen($csvFileName, 'w');
                            $csvHeader = ['SIM Card Number', 'Created At', 'Status', 'Mobile Number', 'Reseller Name', 'Carrier'];
                            fputcsv($csvFile, $csvHeader);
                            foreach ($simCards['simCards'] as $simCard) {
                                fputcsv($csvFile, $simCard);
                            }
                            fclose($csvFile);

                            Mail::send('reports.mail', $maildata, function ($message) use ($maildata, $csvFileName) {
                                $message->to($maildata["email"])
                                    ->subject($maildata["title"])
                                    ->attach($csvFileName, [
                                        'as' => 'Sim Cards.csv',
                                        'mime' => 'application/csv',
                                    ]);
                            });

                            $response = response()->download($csvFileName, 'Sim Cards.csv');
                            $response->deleteFileAfterSend(true);

                            return $response;
                        }
                    }
                }

                if ($data['report_type'] == self::REPORT_ALLOCATED_SIM) {
                    $allocated_sim_by_reseller = $this->getUserData($data);

                    if (empty($allocated_sim_by_reseller['allocated_sim_by_reseller'])) {
                        Notification::make()
                            ->title('Error')
                            ->body('Error: No data available.')
                            ->status('danger') // This sets the notification to be an error notification
                            ->send();
                    } else {
                        if ($data['format'] == self::FORMAT_PDF) {

                            $view = 'pdf.allocatedsim';
                            $repoData = ['allocated_sim_by_reseller' => $allocated_sim_by_reseller['allocated_sim_by_reseller']];
                            $repoName = 'Allocated Sim By Reseller.pdf';

                            $pdf = \App::make('dompdf.wrapper');
                            $pdf = PDF::loadView($view, $repoData);

                            Mail::send('reports.mail', $maildata, function ($message) use ($maildata, $pdf) {
                                $message->to($maildata["email"])
                                    ->subject($maildata["title"])
                                    ->attachData($pdf->output(), "Allocated Sim By Reseller.pdf");

                            });
                            $this->redirectRoute('report.stream', ['view' => $view, 'repoData' => $repoData, 'repoName' => $repoName,]);

                        } else if ($data['format'] == self::FORMAT_CSV) {
                            $csvFileName = storage_path('app/Allocated Sim By Reseller.csv');
                            $csvFile = fopen($csvFileName, 'w');
                            $csvHeader = ['SIM Card Number', 'Created At', 'Status', 'Mobile Number', 'Reseller Name', 'Carrier'];
                            fputcsv($csvFile, $csvHeader);
                            foreach ($allocated_sim_by_reseller['allocated_sim_by_reseller'] as $allocated_sim) {
                                fputcsv($csvFile, $allocated_sim);
                            }
                            fclose($csvFile);

                            Mail::send('reports.mail', $maildata, function ($message) use ($maildata, $csvFileName) {
                                $message->to($maildata["email"])
                                    ->subject($maildata["title"])
                                    ->attach($csvFileName, [
                                        'as' => 'Allocated Sim By Reseller.csv',
                                        'mime' => 'application/csv',
                                    ]);
                            });

                            $response = response()->download($csvFileName, 'Allocated Sim By Reseller.csv');
                            $response->deleteFileAfterSend(true);

                            return $response;
                        }
                    }
                }

                if ($data['report_type'] == self::REPORT_UNALLOCATED_SIM) {
                    $unallocated_sim_by_reseller = $this->getUserData($data);

                    if (empty($unallocated_sim_by_reseller['unallocated_sim_by_reseller'])) {
                        Notification::make()
                            ->title('Error')
                            ->body('Error: No data available.')
                            ->status('danger') // This sets the notification to be an error notification
                            ->send();
                    } else {
                        if ($data['format'] == self::FORMAT_PDF) {
                            $view = 'pdf.unallocatedsim';
                            $repoData = ['unallocated_sim_by_reseller' => $unallocated_sim_by_reseller['unallocated_sim_by_reseller']];
                            $repoName = 'Unallocated Sim By Reseller.pdf';

                            $pdf = \App::make('dompdf.wrapper');
                            $pdf = PDF::loadView($view, $repoData);

                            Mail::send('reports.mail', $maildata, function ($message) use ($maildata, $pdf) {
                                $message->to($maildata["email"])
                                    ->subject($maildata["title"])
                                    ->attachData($pdf->output(), "Unallocated Sim By Reseller.pdf");

                            });
                            $this->redirectRoute('report.stream', ['view' => $view, 'repoData' => $repoData, 'repoName' => $repoName,]);
                        } else if ($data['format'] == self::FORMAT_CSV) {
                            $csvFileName = storage_path('app/Unallocated Sim By Reseller.csv');
                            $csvFile = fopen($csvFileName, 'w');
                            $csvHeader = ['SIM Card Number', 'Created At', 'Status', 'Mobile Number', 'Reseller Name', 'Carrier'];
                            fputcsv($csvFile, $csvHeader);
                            foreach ($unallocated_sim_by_reseller['unallocated_sim_by_reseller'] as $unallocated_sim) {
                                fputcsv($csvFile, $unallocated_sim);
                            }
                            fclose($csvFile);

                            Mail::send('reports.mail', $maildata, function ($message) use ($maildata, $csvFileName) {
                                $message->to($maildata["email"])
                                    ->subject($maildata["title"])
                                    ->attach($csvFileName, [
                                        'as' => 'Unallocated Sim By Reseller.csv',
                                        'mime' => 'application/csv',
                                    ]);
                            });

                            $response = response()->download($csvFileName, 'Unallocated Sim By Reseller.csv');
                            $response->deleteFileAfterSend(true);

                            return $response;
                        }
                    }
                }

                if ($data['report_type'] == self::REPORT_SERVICE_DETAIL) {
                    $service_listing_repo_by_reseller = $this->getUserData($data);

                    if (empty($service_listing_repo_by_reseller['service_listing_repo_by_reseller'])) {
                        Notification::make()
                            ->title('Error')
                            ->body('Error: No data available.')
                            ->status('danger') // This sets the notification to be an error notification
                            ->send();
                    } else {
                        if ($data['format'] == self::FORMAT_PDF) {

                            $view = 'pdf.servicelistingrepobyreseller';
                            $repoData = ['service_listing_repo_by_reseller' => $service_listing_repo_by_reseller['service_listing_repo_by_reseller']];
                            $repoName = 'Service Listing.pdf';

                            $pdf = \App::make('dompdf.wrapper');
                            $pdf = PDF::loadView($view, $repoData);

                            Mail::send('reports.mail', $maildata, function ($message) use ($maildata, $pdf) {
                                $message->to($maildata["email"])
                                    ->subject($maildata["title"])
                                    ->attachData($pdf->output(), "Service Listing.pdf");

                            });
                            $this->redirectRoute('report.stream', ['view' => $view, 'repoData' => $repoData, 'repoName' => $repoName,]);
                        } else if ($data['format'] == self::FORMAT_CSV) {

                            $csvFileName = storage_path('app/Service Listing.csv');
                            $csvFile = fopen($csvFileName, 'w');
                            $csvHeader = ['Status', 'Order ID', 'Order Date', 'Sim Card', 'Mobile Number', 'Plan', 'End User'];
                            fputcsv($csvFile, $csvHeader);
                            foreach ($service_listing_repo_by_reseller['service_listing_repo_by_reseller'] as $service_listing) {
                                fputcsv($csvFile, $service_listing);
                            }
                            fclose($csvFile);

                            Mail::send('reports.mail', $maildata, function ($message) use ($maildata, $csvFileName) {
                                $message->to($maildata["email"])
                                    ->subject($maildata["title"])
                                    ->attach($csvFileName, [
                                        'as' => 'Service Listing.csv',
                                        'mime' => 'application/csv',
                                    ]);
                            });

                            $response = response()->download($csvFileName, 'Service Listing.csv');
                            $response->deleteFileAfterSend(true);

                            return $response;
                        }
                    }
                }

                if ($data['report_type'] == self::REPORT_MOBILE_SERVICES) {
                    $mobile_service = $this->getUserData($data);
			
                    if (empty($mobile_service['mobile_service'])) {
                        Notification::make()
                            ->title('Error')
                            ->body('Error: No data available.')
                            ->status('danger') // This sets the notification to be an error notification
                            ->send();
                    } else {
                        if ($data['format'] == self::FORMAT_PDF) {
                            $view = 'pdf.mobileservicesbilledlast24hours';
                            $repoData = ['mobile_service' => $mobile_service['mobile_service']];
                            $repoName = 'Mobile Services Billed Past 24 Hours.pdf';

                            $pdf = \App::make('dompdf.wrapper');
                            $pdf = PDF::loadView($view, $repoData);

                            Mail::send('reports.mail', $maildata, function ($message) use ($maildata, $pdf) {
                                $message->to($maildata["email"])
                                    ->subject($maildata["title"])
                                    ->attachData($pdf->output(), "Mobile Services Billed Past 24 Hours.pdf");

                            });
                            $this->redirectRoute('report.stream', ['view' => $view, 'repoData' => $repoData, 'repoName' => $repoName,]);
                        } else if ($data['format'] == self::FORMAT_CSV) {
                            $csvFileName = storage_path('app/Mobile Services Billed Past 24 Hours.csv');
                            $csvFile = fopen($csvFileName, 'w');
                            $csvHeader = ['Mobile Service ID', 'Mobile Number', 'Cost Centre', 'SIM Card Code', 'Reseller Name ', 'Reseller Billing Account No', 'Wholesale Package Id', 'Retail Account ID', 'Retail Price'];
                            fputcsv($csvFile, $csvHeader);
                            foreach ($mobile_service['mobile_service'] as $mobile) {
                                fputcsv($csvFile, $mobile);
                            }
                            fclose($csvFile);

                            Mail::send('reports.mail', $maildata, function ($message) use ($maildata, $csvFileName) {
                                $message->to($maildata["email"])
                                    ->subject($maildata["title"])
                                    ->attach($csvFileName, [
                                        'as' => 'Mobile Services Billed Past 24 Hours.csv',
                                        'mime' => 'application/csv',
                                    ]);
                            });

                            $response = response()->download($csvFileName, 'Mobile Services Billed Past 24 Hours.csv');
                            $response->deleteFileAfterSend(true);

                            return $response;
                        }
                    }
                }


                if ($data['report_type'] == self::UPDATE_REPORT) {
                    $mobile_update = $this->getUserData($data);
                    if (empty($mobile_update['mobile_update'])) {
                        Notification::make()
                            ->title('Error')
                            ->body('Error: No data available.')
                            ->status('danger') // This sets the notification to be an error notification
                            ->send();
                    } else {
                        if ($data['format'] == self::FORMAT_PDF) {
                            $view = 'pdf.updatespast24hours';
                            $repoData = ['mobile_update' => $mobile_update['mobile_update']];
                            $repoName = 'Last 24hr Changes To Mobile Services.pdf';

                            $pdf = \App::make('dompdf.wrapper');
                            $pdf = PDF::loadView($view, $repoData);

                            Mail::send('reports.mail', $maildata, function ($message) use ($maildata, $pdf) {
                                $message->to($maildata["email"])
                                    ->subject($maildata["title"])
                                    ->attachData($pdf->output(), "Last 24hr Changes To Mobile Services.pdf");

                            });
                            $this->redirectRoute('report.stream', ['view' => $view, 'repoData' => $repoData, 'repoName' => $repoName,]);
                        } else if ($data['format'] == self::FORMAT_CSV) {
                            $csvFileName = storage_path('app/Last 24hr Changes To Mobile Services.csv');
                            $csvFile = fopen($csvFileName, 'w');
                            $csvHeader = ['Mobile Number', 'SIM Number', 'Package Name', 'Reseller Name', 'Reselling Billing Account Number', 'What Change' , 'Description'];
                            fputcsv($csvFile, $csvHeader);
                            foreach ($mobile_update['mobile_update'] as $update) {
                                fputcsv($csvFile, $update);
                            }
                            fclose($csvFile);

                            Mail::send('reports.mail', $maildata, function ($message) use ($maildata, $csvFileName) {
                                $message->to($maildata["email"])
                                    ->subject($maildata["title"])
                                    ->attach($csvFileName, [
                                        'as' => 'Last 24hr Changes To Mobile Services.csv',
                                        'mime' => 'application/csv',
                                    ]);
                            });

                            $response = response()->download($csvFileName, 'Last 24hr Changes To Mobile Services.csv');
                       
                            $response->deleteFileAfterSend(true);

                            return $response;
                        }
                    }
                }

                if ($data['report_type'] == self::ORDER_REPORT) {
                    $new_order = $this->getUserData($data);
                    if (empty($new_order['new_order'])) {
                        Notification::make()
                            ->title('Error')
                            ->body('Error: No data available.')
                            ->status('danger') // This sets the notification to be an error notification
                            ->send();
                    } else {
                        if ($data['format'] == self::FORMAT_CSV) {
                            $csvFileName = storage_path('app/New Orders.csv');
                            $csvFile = fopen($csvFileName, 'w');
                            $csvHeader = [
                                'Order ID',
                                'Mobile Number',
                                'Date Created',
                                'Porting (Y/N)',
                                'Reseller Name',
                                'Reseller Reference',
                                'Retail Account Name',
                                'Wholesale Package Name',
                                'Wholesale Package Option Name',
                                'Retail Discount Dollar',
                                'Retail Discount Precentage',
                                'Data Pool Name',
                                'Cost Centre',
                                'End User Title',
                                'Initial',
                                'End User First Name',
                                'End User Last Name',
                                'Address 1st Line',
                                'Address 2nd Line',
                                'Suburb',
                                'State',
                                'Postcode',
                                'Country'
                            ];
                            fputcsv($csvFile, $csvHeader);
                            foreach ($new_order['new_order'] as $order) {
                                fputcsv($csvFile, $order);
                            }
                            fclose($csvFile);

                            Mail::send('reports.mail', $maildata, function ($message) use ($maildata, $csvFileName) {
                                $message->to($maildata["email"])
                                    ->subject($maildata["title"])
                                    ->attach($csvFileName, [
                                        'as' => 'New Orders.csv',
                                        'mime' => 'application/csv',
                                    ]);
                            });

                            $response = response()->download($csvFileName, 'New Orders.csv');
                            $response->deleteFileAfterSend(true);

                            return $response;
                        }
                    }
                }
                if ($data['report_type'] == self::SELCOMM_REPORT) {
                    $selcomm_report = $this->getUserData($data);

                    if (empty($selcomm_report['selcomm_report'])) {
                        Notification::make()
                            ->title('Error')
                            ->body('Error: No data available.')
                            ->status('danger') // This sets the notification to be an error notification
                            ->send();
                    } else {
                        if ($data['format'] == self::FORMAT_PDF) {
                            $view = 'pdf.selcommreport';
                            $repoData = ['selcomm_report' => $selcomm_report['selcomm_report']];
                            $repoName = 'Selcomm Status Report.pdf';

                            $pdf = \App::make('dompdf.wrapper');
                            $pdf = PDF::loadView($view, $repoData);

                            Mail::send('reports.mail', $maildata, function ($message) use ($maildata, $pdf) {
                                $message->to($maildata["email"])
                                    ->subject($maildata["title"])
                                    ->attachData($pdf->output(), "Selcomm Status Report.pdf");

                            });
                            $this->redirectRoute('report.stream', ['view' => $view, 'repoData' => $repoData, 'repoName' => $repoName,]);
                        } else if ($data['format'] == self::FORMAT_CSV) {
                            $csvFileName = storage_path('app/Selcomm Status Report.csv');
                            $csvFile = fopen($csvFileName, 'w');
                            $csvHeader = ['order_id', 'action_type', 'status', 'response', 'created at '];
                            fputcsv($csvFile, $csvHeader);
                            foreach ($selcomm_report['selcomm_report'] as $selcomm_report) {
                                fputcsv($csvFile, $selcomm_report);
                            }
                            fclose($csvFile);

                            Mail::send('reports.mail', $maildata, function ($message) use ($maildata, $csvFileName) {
                                $message->to($maildata["email"])
                                    ->subject($maildata["title"])
                                    ->attach($csvFileName, [
                                        'as' => 'Selcomm Status Report.csv',
                                        'mime' => 'application/csv',
                                    ]);
                            });

                            $response = response()->download($csvFileName, 'Selcomm Status Report.csv');
                            $response->deleteFileAfterSend(true);

                            return $response;
                        }
                    }
                }
            } else {
                $this->addError('emails', 'Emails field is required.');
            }
        } else if ($state['action'] == "generate") {
            if ($data['report_type'] == self::REPORT_SIM_CARDS) {
                $simCards = $this->getUserData($data);
                if (empty($simCards['simCards'])) {
                    Notification::make()
                        ->title('Error')
                        ->body('Error: No data available.')
                        ->status('danger') // This sets the notification to be an error notification
                        ->send();
                } else {
                    if ($data['format'] == self::FORMAT_PDF) {
                        $this->redirectRoute('report.stream', [
                            'view' => 'pdf.simcardinventory',
                            'repoData' => ['simCards' => $simCards['simCards']],
                            'repoName' => 'Sim Cards.pdf',
                        ]);
                    } else if ($data['format'] == self::FORMAT_CSV) {

                        $csvFileName = storage_path('app/Sim Cards.csv');
                        $csvFile = fopen($csvFileName, 'w');
                        $csvHeader = ['SIM Card Number', 'Created At', 'Status', 'Mobile Number', 'Reseller Name', 'Carrier'];
                        fputcsv($csvFile, $csvHeader);
                        foreach ($simCards['simCards'] as $simCard) {
                            fputcsv($csvFile, $simCard);
                        }
                        fclose($csvFile);
                        return response()->download($csvFileName, 'Sim Cards.csv');
                    }
                }

            }

            if ($data['report_type'] == self::REPORT_ALLOCATED_SIM) {
                $allocated_sim_by_reseller = $this->getUserData($data);

                if (empty($allocated_sim_by_reseller['allocated_sim_by_reseller'])) {
                    Notification::make()
                        ->title('Error')
                        ->body('Error: No data available.')
                        ->status('danger') // This sets the notification to be an error notification
                        ->send();
                } else {
                    if ($data['format'] == self::FORMAT_PDF) {
                        $this->redirectRoute('report.stream', [
                            'view' => 'pdf.allocatedsim',
                            'repoData' => ['allocated_sim_by_reseller' => $allocated_sim_by_reseller['allocated_sim_by_reseller']],
                            'repoName' => 'Allocated Sim By Reseller.pdf',
                        ]);
                    } else if ($data['format'] == self::FORMAT_CSV) {
                        $csvFileName = storage_path('app/Allocated Sim By Reseller.csv');
                        $csvFile = fopen($csvFileName, 'w');
                        $csvHeader = ['SIM Card Number', 'Created At', 'Status', 'Mobile Number', 'Reseller Name', 'Carrier'];
                        fputcsv($csvFile, $csvHeader);
                        foreach ($allocated_sim_by_reseller['allocated_sim_by_reseller'] as $allocated_sim) {
                            fputcsv($csvFile, $allocated_sim);
                        }
                        fclose($csvFile);
                        return response()->download($csvFileName, 'Allocated Sim By Reseller.csv');
                    }

                }

            }

            if ($data['report_type'] == self::REPORT_UNALLOCATED_SIM) {
                $unallocated_sim_by_reseller = $this->getUserData($data);
                if (empty($unallocated_sim_by_reseller['unallocated_sim_by_reseller'])) {
                    Notification::make()
                        ->title('Error')
                        ->body('Error: No data available.')
                        ->status('danger') // This sets the notification to be an error notification
                        ->send();
                } else {
                    if ($data['format'] == self::FORMAT_PDF) {
                        $this->redirectRoute('report.stream', [
                            'view' => 'pdf.unallocatedsim',
                            'repoData' => ['unallocated_sim_by_reseller' => $unallocated_sim_by_reseller['unallocated_sim_by_reseller']],
                            'repoName' => 'Unallocated Sim By Reseller.pdf',
                        ]);
                    } else if ($data['format'] == self::FORMAT_CSV) {
                        $csvFileName = storage_path('app/Unallocated Sim By Reseller.csv');
                        $csvFile = fopen($csvFileName, 'w');
                        $csvHeader = ['SIM Card Number', 'Created At', 'Status', 'Mobile Number', 'Reseller Name', 'Carrier'];
                        fputcsv($csvFile, $csvHeader);
                        foreach ($unallocated_sim_by_reseller['unallocated_sim_by_reseller'] as $unallocated_sim) {
                            fputcsv($csvFile, $unallocated_sim);
                        }
                        fclose($csvFile);
                        return response()->download($csvFileName, 'Unallocated Sim By Reseller.csv');
                    }
                }


            }

            if ($data['report_type'] == self::REPORT_SERVICE_DETAIL) {
                $service_listing_repo_by_reseller = $this->getUserData($data);
                if (empty($service_listing_repo_by_reseller['service_listing_repo_by_reseller'])) {
                    Notification::make()
                        ->title('Error')
                        ->body('Error: No data available.')
                        ->status('danger') // This sets the notification to be an error notification
                        ->send();
                } else {
                    if ($data['format'] == self::FORMAT_PDF) {
                        $this->redirectRoute('report.stream', [
                            'view' => 'pdf.servicelistingrepobyreseller',
                            'repoData' => ['service_listing_repo_by_reseller' => $service_listing_repo_by_reseller['service_listing_repo_by_reseller']],
                            'repoName' => 'Service Listing.pdf',
                        ]);
                    } else if ($data['format'] == self::FORMAT_CSV) {
                        $csvFileName = storage_path('app/Service Listing.csv');
                        $csvFile = fopen($csvFileName, 'w');
                        $csvHeader = ['Status', 'Order ID', 'Order Date', 'Sim Card', 'Mobile Number', 'Plan', 'End User'];
                        fputcsv($csvFile, $csvHeader);
                        foreach ($service_listing_repo_by_reseller['service_listing_repo_by_reseller'] as $service_listing) {
                            fputcsv($csvFile, $service_listing);
                        }
                        fclose($csvFile);
                        return response()->download($csvFileName, 'Service Listing.csv');
                    }
                }
            }

            if ($data['report_type'] == self::REPORT_MOBILE_SERVICES) {
                $mobile_service = $this->getUserData($data);
                if (empty($mobile_service['mobile_service'])) {
                    Notification::make()
                        ->title('Error')
                        ->body('Error: No data available.')
                        ->status('danger') // This sets the notification to be an error notification
                        ->send();
                } else {
                    if ($data['format'] == self::FORMAT_PDF) {
                        $this->redirectRoute('report.stream', [
                            'view' => 'pdf.mobileservicesbilledlast24hours',
                            'repoData' => ['mobile_service' => $mobile_service['mobile_service']],
                            'repoName' => 'Mobile Services Billed Past 24 Hours.pdf',
                        ]);
                    } else if ($data['format'] == self::FORMAT_CSV) {
                        $timestamp = date('Ymd_His');
                        $file_name = 'MOBILE SERVICES BILLED PAST 24 HOURS_'.$timestamp;
                        $csvFileName = storage_path('app/public/'.utf8_encode($file_name));
                        $csvFile = fopen($csvFileName, 'w');
                        $csvHeader = ['Mobile Service ID', 'Mobile Number', 'Cost Centre', 'SIM Card Code', 'Reseller Name ', 'Reseller Billing Account No', 'Wholesale Package Id', 'Retail Account ID', 'Retail Price', 'Created Date'];                        
                    	fputcsv($csvFile, $csvHeader);
                        foreach ($mobile_service['mobile_service'] as $mobile) {
                                fputcsv($csvFile, $mobile);
                            }
                        ReportFile::create([
                            'file_unique_id' => utf8_encode($file_name),
                            'file_name' => $file_name,
                            'file_path' => $csvFileName,
                            'added_date' => now(),
                        ]);
                        
                        return response()->download($csvFileName, 'Mobile Services Billed Past 24 Hours.csv');
                    }
                }

            }

            if ($data['report_type'] == self::UPDATE_REPORT) {

                $mobile_update = $this->getUserData($data);
                 // dd($mobile_update);
                if (empty($mobile_update['mobile_update'])) {
                    Notification::make()
                        ->title('Error')
                        ->body('Error: No data available.')
                        ->status('danger') // This sets the notification to be an error notification
                        ->send();
                } else {
                    if ($data['format'] == self::FORMAT_PDF) {
                        $this->redirectRoute('report.stream', [
                            'view' => 'pdf.updatespast24hours',
                            'repoData' => ['mobile_update' => $mobile_update['mobile_update']],
                            'repoName' => 'Last 24hr Changes To Mobile Services.pdf',
                        ]);
                    } else if ($data['format'] == self::FORMAT_CSV) {
                        $timestamp = date('Ymd_His');
                        $file_name = 'LAST 24HR CHANGES TO MOBILE SERVICES_'.$timestamp;
                        $csvFileName = storage_path('app/public/'.utf8_encode($file_name));
                        $csvFile = fopen($csvFileName, 'w');
                        $csvHeader = ['Order ID','Mobile Number', 'SIM Number', 'Package Name', 'Reseller Name', 'Reselling Billing Account Number', 'What Change', 'Description'];
                        fputcsv($csvFile, $csvHeader);
                        foreach ($mobile_update['mobile_update'] as $update) {
                            fputcsv($csvFile, $update);
                        }
                        

                        ReportFile::create([
                            'file_unique_id' => utf8_encode($file_name),
                            'file_name' => $file_name,
                            'file_path' => $csvFileName,
                            'added_date' => now(),
                        ]);
                        // fclose($csvFile);
                        return response()->download($csvFileName, 'Last 24hr Changes To Mobile Services.csv');
                    }
                }

            }
            if ($data['report_type'] == self::ORDER_REPORT) {

                $new_order = $this->getUserData($data);
                if (empty($new_order['new_order'])) {

                    Notification::make()
                        ->title('Error')
                        ->body('Error: No data available.')
                        ->status('danger') // This sets the notification to be an error notification
                        ->send();
                } else {
                    if ($data['format'] == self::FORMAT_PDF) {
                        $this->redirectRoute('report.stream', [
                            'view' => 'pdf.neworders',
                            'repoData' => ['new_order' => $new_order['new_order']],
                            'repoName' => 'New Orders.pdf',
                        ]);
                    } else if ($data['format'] == self::FORMAT_CSV) {
                        $csvFileName = storage_path('app/New Orders.csv');
                        $csvFile = fopen($csvFileName, 'w');
                        $csvHeader = [
                            'Order ID',
                            'Mobile Number',
                            'Date Created',
                            'Porting (Y/N)',
                            'Reseller Name',
                            'Reseller Reference',
                            'Retail Account Name',
                            'Wholesale Package Name',
                            'Wholesale Package Option Name',
                            'Retail Discount Dollar',
                            'Retail Discount Precentage',
                            'Data Pool Name',
                            'Cost Centre',
                            'End User Title',
                            'Initial',
                            'End User First Name',
                            'End User Last Name',
                            'Address 1st Line',
                            'Address 2nd Line',
                            'Suburb',
                            'State',
                            'Postcode',
                            'Country'
                        ];
                        fputcsv($csvFile, $csvHeader);
                        foreach ($new_order['new_order'] as $order) {
                            fputcsv($csvFile, $order);
                        }
                        fclose($csvFile);
                        return response()->download($csvFileName, 'New Order.csv');
                    }
                }

            }
            if ($data['report_type'] == self::SELCOMM_REPORT) {
                $selcomm_report = $this->getUserData($data);
                if (empty($selcomm_report['selcomm_report'])) {

                    Notification::make()
                        ->title('Error')
                        ->body('Error: No data available.')
                        ->status('danger') // This sets the notification to be an error notification
                        ->send();
                } else {
                    if ($data['format'] == self::FORMAT_PDF) {
                        $this->redirectRoute('report.stream', [
                            'view' => 'pdf.selcommreport',
                            'repoData' => ['selcomm_report' => $selcomm_report['selcomm_report']],
                            'repoName' => 'Selcomm Status Report.pdf',
                        ]);
                    } else if ($data['format'] == self::FORMAT_CSV) {
                        $csvFileName = storage_path('app/Selcomm Status Report.csv');
                        $csvFile = fopen($csvFileName, 'w');
                        $csvHeader = [
                            'Order ID',
                            'Action',
                            'Status',
                            'Response',
                            'Date Created'
                        ];
                        fputcsv($csvFile, $csvHeader);
                        foreach ($selcomm_report['selcomm_report'] as $selcomm_data) {
                            fputcsv($csvFile, $selcomm_data);
                        }
                        fclose($csvFile);
                        return response()->download($csvFileName, 'Selcomm Status Report.csv');
                    }
                }
            }
            if ($data['report_type'] == self::NBN_BILLING) {
                $nbnBilling_report = $this->getBillingData($data);
            
                if (empty($nbnBilling_report['nbnBilling_report'])) {
                    // Show error notification
                    Notification::make()
                        ->title('Error')
                        ->body('Error: No data available.')
                        ->status('danger')
                        ->send();
                } else {
                    if ($data['format'] == self::FORMAT_CSV) {
                        // Generate CSV
                        $csvFileName = storage_path('app/NBN Billing Report.csv');
                        $csvFile = fopen($csvFileName, 'w');
            
                        // Use the actual keys from the first row as headers
                        $csvHeader = array_keys($nbnBilling_report['nbnBilling_report'][0]);
                        fputcsv($csvFile, $csvHeader);
            
                        foreach ($nbnBilling_report['nbnBilling_report'] as $billing_data) {
                            fputcsv($csvFile, $billing_data);
                        }
            
                        fclose($csvFile);
            
                        return response()->download($csvFileName, 'NBN Billing Report.csv')
                            ->deleteFileAfterSend(true);
                    }
                }
            }
            if ($data['report_type'] == self::BUROFLOW_NBN_BILLING) {
                $nbnBilling = $this->getBillingDataBuroflow($data);
            
                if (empty($nbnBilling['nbnBilling'])) {
                    // Show error notification
                    Notification::make()
                        ->title('Error')
                        ->body('Error: No data available.')
                        ->status('danger')
                        ->send();
                } else {
                    if ($data['format'] == self::FORMAT_CSV) {
                        // Generate CSV
                        $csvFileName = storage_path('app/NBN Billing.csv');
                        $csvFile = fopen($csvFileName, 'w');
            
                        // Use the actual keys from the first row as headers
                        $csvHeader = array_keys($nbnBilling['nbnBilling'][0]);
                        fputcsv($csvFile, $csvHeader);
            
                        foreach ($nbnBilling['nbnBilling'] as $billing_data) {
                            fputcsv($csvFile, $billing_data);
                        }
            
                        fclose($csvFile);
            
                        return response()->download($csvFileName, 'NBN Billing.csv')
                            ->deleteFileAfterSend(true);
                    }
                }
            }
        
            if ($data['report_type'] == self::NBN_SERVICE_LIST_REPORT) {
                $nbnServiceList = $this->getNbnServiceListData($data);
            
                if (empty($nbnServiceList['nbnServiceList'])) {
                    // Show error notification
                    Notification::make()
                        ->title('Error')
                        ->body('Error: No data available.')
                        ->status('danger')
                        ->send();
                } else {
                    if ($data['format'] == self::FORMAT_CSV) {
                        // Generate CSV
                        $csvFileName = storage_path('app/NBN Service List.csv');
                        $csvFile = fopen($csvFileName, 'w');
            
                        // Use the actual keys from the first row as headers
                        $csvHeader = array_keys($nbnServiceList['nbnServiceList'][0]);
                        fputcsv($csvFile, $csvHeader);
            
                        foreach ($nbnServiceList['nbnServiceList'] as $service_data) {
                            fputcsv($csvFile, $service_data);
                        }
            
                        fclose($csvFile);
            
                        return response()->download($csvFileName, 'NBN Service List.csv')
                            ->deleteFileAfterSend(true);
                    }
                }
            }
            
        } else if ($state['action'] == "upload_report") {
            if ($data['report_type'] == self::PORT_OUT_REPORT) {
                $file = $data['csv_file'];
               
                $timestamp = date('Ymd_His');
                $file_name = 'PORT OUT REPORT_'.$timestamp;
                $file_path = storage_path('app/public/' . $data['csv_file']);
                $this->processPortOutReport($file_path);
        
                ReportFile::create([
                    'file_unique_id' => $file,
                    'file_name' => $file_name,
                    'file_path' => $file_path,
                    'added_date' => now(),
                ]);
        
                return redirect()->route('reportgeneration')->with(
                    'notification', Notification::make()
                    ->title('Success')
                    ->body('Success: Port Out Report Submitted.')
                    ->status('success')
                    ->send()
                );
            }
        }

    }

    function getUserData(array $data)
    {
        switch ($data['report_type']) {
            case self::REPORT_SIM_CARDS:
                return $this->getSimCardData($data);
            case self::REPORT_ALLOCATED_SIM:
                return $this->getAllocatedSimByResellerData($data);
            case self::REPORT_UNALLOCATED_SIM:
                return $this->getUnallocatedSimByResellerData($data);
            case self::REPORT_SERVICE_DETAIL:
                return $this->getServiceListingRepoByResellerData($data);
            case self::REPORT_MOBILE_SERVICES:
                return $this->getMobileServiceData($data);
            case self::UPDATE_REPORT:
                return $this->getMobileServiceUpdates($data);
            case self::ORDER_REPORT:
                return $this->getNewOrders($data);
            case self::SELCOMM_REPORT:
                return $this->getSelcommReport($data);
            default:
                return [];
        }
    }

    public function getSimCardData(array $data)
    {
        $sim_cards = SimCard::select(
            'simcards.sim_card_code',
            'simcards.created_at',
            'simcards.status',
            'simcards.mobile_number',
            'resellers.reseller_name',
            'shipvias.shipvia_agent_name',
        )
        ->leftJoin('resellers', 'resellers.id', '=', 'simcards.reseller_id')
        ->leftJoin('orders', 'orders.mobile_number', '=', 'simcards.mobile_number')
        ->leftJoin('shipvias', 'shipvias.id', '=', 'orders.shipvia_id')
        ->whereBetween('simcards.created_at', [$data['date_from'], date('Y-m-d', strtotime($data['date_to'] . ' + 1 day'))]);

        if (tenant()->id === 'admin2') {
            if (empty($data['reseller_name']) || $data['reseller_name'] == 'all') {
                $simCards = $sim_cards->get()->toArray();
            } else {
                $resellerId = $data['reseller_name'];
                $simCards = $sim_cards->where('simcards.reseller_id', '=', $resellerId)->get()->toArray();
            }
        } else {
        
            $tenantId = tenant()->id;
    		$reseller = Reseller::where('reseller_status', 'active')
                        ->where('tenant_id', $tenantId)
                        ->first();

        	$resellerId = $reseller->id;
            $simCards = $sim_cards->where('simcards.reseller_id', '=',  $resellerId)->get()->toArray();
        }

        $simCards = $this->unique_multidim_array($simCards, 'sim_card_code'); 

        $result = ['simCards' => $simCards];

        return $result;
    }

    public function getAllocatedSimByResellerData(array $data)
    {
        $allocated_sim_by_resellers = SimCard::select(
            'simcards.sim_card_code',
            'simcards.created_at',
            'simcards.status',
            'simcards.mobile_number',
            'resellers.reseller_name',
            'shipvias.shipvia_agent_name',
        )
        ->leftJoin('resellers', 'resellers.id', '=', 'simcards.reseller_id')
        ->leftJoin('orders', 'orders.mobile_number', '=', 'simcards.mobile_number')
        ->leftJoin('shipvias', 'shipvias.id', '=', 'orders.shipvia_id')
        ->where('simcards.status', 'ALLOCATED')
        ->whereBetween('simcards.created_at', [
            $data['date_from'], 
            date('Y-m-d', strtotime($data['date_to'] . ' + 1 day'))
        ]);

        if (tenant()->id === 'admin2') {

            if (empty($data['reseller_name']) || $data['reseller_name'] == 'all') {
                $allocated_sim_by_reseller = $allocated_sim_by_resellers->get()->toArray();
            } else {
                $allocated_sim_by_reseller = $allocated_sim_by_resellers
                    ->where('simcards.reseller_id', $data['reseller_name'])
                    ->get()
                    ->toArray();
            }

        } else {

            $tenantId = tenant()->id;

            $reseller = Reseller::where('reseller_status', 'active')
                ->where('tenant_id', $tenantId)
                ->first();

            $allocated_sim_by_reseller = $allocated_sim_by_resellers
                ->where('simcards.reseller_id', $reseller->id)
                ->get()
                ->toArray();
        }

        $allocated_sim_by_reseller = $this->unique_multidim_array(
            $allocated_sim_by_reseller,
            'sim_card_code'
        );

        return [
            'allocated_sim_by_reseller' => $allocated_sim_by_reseller
        ];
    }

    public function getUnallocatedSimByResellerData(array $data)
    {
        $unallocated_sim_by_resellers = SimCard::select(
            'simcards.sim_card_code',
            'simcards.created_at',
            'simcards.status',
            'simcards.mobile_number',
            'resellers.reseller_name',
            'shipvias.shipvia_agent_name',
        )
            ->leftJoin('resellers', 'resellers.id', '=', 'simcards.reseller_id')
            ->leftJoin('orders', 'orders.mobile_number', '=', 'simcards.mobile_number')
            ->leftJoin('shipvias', 'shipvias.id', '=', 'orders.shipvia_id') // Left join with shipvia table
            ->where('simcards.status', '=', 'AVAILABLE')
            ->whereBetween('simcards.created_at', [$data['date_from'], date('Y-m-d', strtotime($data['date_to'] . ' + 1 day'))]);

        if(tenant()->id === 'admin2') {
            if (empty($data['reseller_name']) || $data['reseller_name'] == 'all') {
                $unallocated_sim_by_reseller = $unallocated_sim_by_resellers->get()->toArray();
            } else {
                $resellerId = $data['reseller_name'];
                $unallocated_sim_by_reseller = $unallocated_sim_by_resellers->where('simcards.reseller_id', '=', $resellerId)->get()->toArray();
            }
        } else {
        
            $tenantId = tenant()->id;
    		$reseller = Reseller::where('reseller_status', 'active')
                        ->where('tenant_id', $tenantId)
                        ->first();
            $resellerId = $reseller->id;
            $unallocated_sim_by_reseller = $unallocated_sim_by_resellers->where('simcards.reseller_id', '=', $resellerId)->get()->toArray();
        }
        
        $unallocated_sim_by_reseller = $this->unique_multidim_array($unallocated_sim_by_reseller, 'sim_card_code'); 

        $result = ['unallocated_sim_by_reseller' => $unallocated_sim_by_reseller];

        return $result;
    }

    public function getserviceListingRepoByResellerData(array $data)
    {
        $service_listing = MobileService::select(
            'mobile_services.service_status',
            'mobile_services.order_id',
            'mobile_services.created_at',
            'simcards.sim_card_code',
            'mobile_services.mobile_number',
            'wholesale_package_options.wholesale_package_option_name',
            'mobile_services.end_user_name',

        )
            ->leftJoin('simcards', 'simcards.mobile_number', '=', 'mobile_services.mobile_number')
            ->leftJoin('wholesale_package_options', 'wholesale_package_options.id', '=', 'mobile_services.wholesale_package_option_id')
            ->leftJoin('resellers', 'resellers.id', '=', 'mobile_services.reseller_id')
            // ->where('resellers.retail_billing', '=', 'Yes')
            ->whereBetween('mobile_services.created_at', [$data['date_from'], date('Y-m-d', strtotime($data['date_to'] . ' + 1 day'))]);

        if(tenant()->id === 'admin2') {
            if (empty($data['reseller_name']) || $data['reseller_name'] == 'all') {
                $service_listing_repo_by_reseller = $service_listing->get()->toArray();
            } else {
                $resellerId = $data['reseller_name'];
                $service_listing_repo_by_reseller = $service_listing->where('mobile_services.reseller_id', '=', $resellerId)->get()->toArray();
            }
        } else {
        
            $tenantId = tenant()->id;
    		$reseller = Reseller::where('reseller_status', 'active')
                        ->where('tenant_id', $tenantId)
                        ->first();
            $resellerId = $reseller->id;
            $service_listing_repo_by_reseller = $service_listing->where('mobile_services.reseller_id', '=', $resellerId)->get()->toArray();
        }

        $result = ['service_listing_repo_by_reseller' => $service_listing_repo_by_reseller];

        return $result;
    }

    public function getMobileServiceData(array $data)
    {
        $mobile_services = MobileService::select(
            'mobile_services.mobile_service_id',
            'mobile_services.mobile_number',
            'mobile_services.cost_centre',
            'simcards.sim_card_code',
            'resellers.reseller_name',
            'resellers.reseller_billing_account_no',
            'wholesale_packages.wholesale_package_code AS package_id',
            'mobile_services.retail_account_id',
            'retail_package_options.price',
        	'mobile_services.created_at'
        )
            ->leftJoin('simcards', 'simcards.mobile_number', '=', 'mobile_services.mobile_number')
            ->leftJoin('resellers', 'resellers.id', '=', 'mobile_services.reseller_id')
            ->where('mobile_services.service_status', '=', 'Active')
            ->leftJoin('retail_package_options', 'retail_package_options.id', '=', 'mobile_services.retail_package_option_id')
            ->leftJoin('wholesale_packages', 'wholesale_packages.id', '=', 'mobile_services.wholesale_package_id')
            ->whereBetween('mobile_services.created_at', [$data['date_from'], date('Y-m-d', strtotime($data['date_to'] . ' + 1 day'))])
            ->groupBy('mobile_services.mobile_service_id');

        if(tenant()->id === 'admin2') {
            if (empty($data['reseller_name']) || $data['reseller_name'] == 'all') {
                $mobile_service = $mobile_services->get()->toArray();
            } else {
                $resellerId = $data['reseller_name'];
                $mobile_service = $mobile_services->where('mobile_services.reseller_id', '=', $resellerId)->get()->toArray();
            }
        } else {
        
            $tenantId = tenant()->id;
    		$reseller = Reseller::where('reseller_status', 'active')
                        ->where('tenant_id', $tenantId)
                        ->first();
            $resellerId = $reseller->id;
            $mobile_service = $mobile_services->where('mobile_services.reseller_id', '=',$resellerId)->get()->toArray();
        }

        $result = ['mobile_service' => $mobile_service];

        return $result;
    }

    public function getMobileServiceUpdates(array $data)
    {
            $mobile_updates = MobileService::select(
                'mobile_services.order_id',
                'mobile_services.mobile_number',
                'simcards.sim_card_code',
                DB::raw('CASE WHEN mobile_services.wholesale_or_retail = "wh" THEN wholesale_packages.wholesale_package_name ELSE retail_packages.retail_package_name END AS package_name'),
                'resellers.reseller_name',
                'resellers.reseller_billing_account_no',
                DB::raw("
                    CONCAT_WS(
                        '\n',
                        GROUP_CONCAT(
                            DISTINCT CONCAT(
                                'selcomm: ', selcomm_service_orders.action_type, ' at ', selcomm_service_orders.updated_at, ' status: ', selcomm_service_orders.status) 
                            ORDER BY selcomm_service_orders.updated_at SEPARATOR '\n'
                        ),
                        GROUP_CONCAT(
                            DISTINCT CONCAT(
                                'octane: ', octane_orders.action_type, ' at ', octane_orders.updated_at, ' status: ', octane_orders.status) 
                            ORDER BY octane_orders.updated_at SEPARATOR '\n'
                        )
                    ) AS what_change
                "),
                DB::raw("
                    CONCAT_WS(
                        '\n',
                        GROUP_CONCAT(
                            DISTINCT CASE 
                                WHEN selcomm_service_orders.action_type = 'assign-datapool-service-bw-user' THEN 'Assign datapool'
                                WHEN selcomm_service_orders.action_type = 'assign-service-bu-user' THEN 'Assign service to Selcom Retail'
                                WHEN selcomm_service_orders.action_type = 'assign-service-bw-user' THEN 'Assign service to Selcom Wholesale'
                                WHEN selcomm_service_orders.action_type = 'update-service-bw-user' THEN 'Update service Selcom Wholesale'
                                WHEN selcomm_service_orders.action_type = 'update-service-bu-user' THEN 'Update service Selcom Retail'
                                WHEN selcomm_service_orders.action_type = 'terminate-service-bu-user' THEN 'Terminate service Selcom Retail'
                                WHEN selcomm_service_orders.action_type = 'terminate-service-bw-user' THEN 'Terminate service Selcom Wholesale'
                                WHEN selcomm_service_orders.action_type = 'terminate-dp-service-bw' THEN 'Terminate datapool from Selcom Wholesale'
                                WHEN selcomm_service_orders.action_type = 'remove-parent-datapool' THEN 'Remove Parent Datapool'
                                WHEN selcomm_service_orders.action_type = 'add-parent-datapool' THEN 'Add Parent Datapool'
                                WHEN selcomm_service_orders.action_type = 'change-parent-datapool' THEN 'Change Parent Datapool'
                                ELSE NULL
                            END
                            ORDER BY selcomm_service_orders.updated_at SEPARATOR '\n'
                        ),
                        GROUP_CONCAT(
                            DISTINCT CASE 
                                WHEN octane_orders.action_type = 'service-plan-change' THEN 'Service Plan Change'
                                WHEN octane_orders.action_type = 'service-sim-change-esim' THEN 'SIM Swap'
                                WHEN octane_orders.action_type = 'service-termination' THEN 'Service Termination'
                                WHEN octane_orders.action_type = 'service-suspend' THEN 'Suspend Service'
                                WHEN octane_orders.action_type = 'service-reactivate' THEN 'Reactive Service'
                                WHEN octane_orders.action_type = 'service-sim-change' THEN 'Sim Swap'
                                WHEN octane_orders.action_type = 'service-outgoing-call-change' THEN 'Change Outgoing Call'
                                WHEN octane_orders.action_type = 'service-international-call-change' THEN 'Change International Call'
                                WHEN octane_orders.action_type = 'service-roaming-change' THEN 'Change Roaming'
                                WHEN octane_orders.action_type = 'service-voice-mail-change' THEN 'Change Voicemail'
                                WHEN octane_orders.action_type = 'dp-service-termination' THEN 'Datapool Service Termination'
                                ELSE NULL
                            END
                            ORDER BY octane_orders.updated_at SEPARATOR '\n'
                        )
                    ) AS description
                ")
            )
            ->leftJoin('resellers', 'resellers.id', '=', 'mobile_services.reseller_id')
            ->leftJoin('reseller_mobile_change_logs', 'reseller_mobile_change_logs.mobile_service_id', '=', 'mobile_services.mobile_service_id')
            ->leftJoin('wholesale_packages', 'wholesale_packages.id', '=', 'mobile_services.wholesale_package_id')
            ->leftJoin('retail_packages', 'retail_packages.id', '=', 'mobile_services.retail_package_id')
            ->leftJoin('simcards', 'simcards.mobile_number', '=', 'mobile_services.mobile_number')
            ->leftJoin('octane_orders', 'mobile_services.order_id', '=', 'octane_orders.service_id')
            ->leftJoin('selcomm_service_orders', 'mobile_services.order_id', '=', 'selcomm_service_orders.service_id')
            ->where(function($query) use ($data) {
                $query->where(function($subQuery) use ($data) {
                    $subQuery->whereBetween('octane_orders.updated_at', [$data['date_from'], date('Y-m-d', strtotime($data['date_to'] . ' + 1 day'))])
                             ->where('octane_orders.status', 'completed');
                })
                ->orWhere(function($subQuery) use ($data) {
                    $subQuery->whereBetween('selcomm_service_orders.updated_at', [$data['date_from'], date('Y-m-d', strtotime($data['date_to'] . ' + 1 day'))])
                             ->where('selcomm_service_orders.status', 'completed');
                });
            })
            ->groupBy(
                'mobile_services.mobile_number', 
                'simcards.sim_card_code', 
                'wholesale_packages.wholesale_package_name', 
                'retail_packages.retail_package_name', 
                'resellers.reseller_name', 
                'resellers.reseller_billing_account_no'
            );

        if(tenant()->id === 'admin2') {
            if (empty($data['reseller_name']) || $data['reseller_name'] == 'all') {
                $mobile_update = $mobile_updates->get()->toArray();
            } else {
                $resellerId = $data['reseller_name'];
                $mobile_update = $mobile_updates->where('mobile_services.reseller_id', '=', $resellerId)->get()->toArray();
            }
        } else {
        
            $tenantId = tenant()->id;
    		$reseller = Reseller::where('reseller_status', 'active')
                        ->where('tenant_id', $tenantId)
                        ->first();
            $resellerId = $reseller->id;
            $mobile_update = $mobile_updates->where('mobile_services.reseller_id', '=',  $resellerId)->get()->toArray();
        }

        $result = ['mobile_update' => $mobile_update];

        return $result;
    }

    public function getNewOrders(array $data)
    {
            $new_orders = Order::select(
            'orders.order_id',
            'orders.mobile_number',
            'orders.created_at',
            DB::raw("
             CASE
                    WHEN porting_details.mobile_number IS NOT NULL THEN 'Yes'
                    ELSE 'No'
                END AS porting_status"),
            'resellers.reseller_name',
            'orders.customer_reference',
            'orders.retail_account_name',
            'wholesale_packages.wholesale_package_name',
            'wholesale_package_options.wholesale_package_option_name',
            'orders.retails_discount_mrc_dollar',
            'orders.retails_discount_mrc_precentage',
            'data_pools.description',
            'orders.cost_centre',
            'orders.end_user_title',
            DB::raw("LEFT(orders.end_user_first_name, 1) as end_user_first_initial"),
            'orders.end_user_first_name',
            'orders.end_user_last_name',
            'orders.end_user_address_line_one',
            'orders.end_user_address_line_two',
            'orders.city',
            'orders.state',
            'orders.postal_code',
            'orders.country',


        )
            ->leftJoin('resellers', 'orders.reseller_id', '=', 'resellers.id')
            ->leftJoin('wholesale_packages', 'orders.wholesale_package_id', '=', 'wholesale_packages.id')
            ->leftJoin('wholesale_package_options', 'orders.wholesale_package_option_id', '=', 'wholesale_package_options.id')
            ->leftJoin('porting_details', 'orders.mobile_number', '=', 'porting_details.mobile_number')
            ->leftJoin('data_pools', 'orders.data_pool_id', '=', 'data_pools.datapool_id')
            ->where('orders.order_status', '=', 'new-order');

        if(tenant()->id === 'admin2') {
            if (empty($data['reseller_name']) || $data['reseller_name'] == 'all') {
                $new_order = $new_orders->get()->toArray();
            } else {
                $resellerId = $data['reseller_name'];
                $new_order = $new_orders->where('orders.reseller_id', '=', $resellerId)->get()->toArray();
            }
        } else {
        
            $tenantId = tenant()->id;
    		$reseller = Reseller::where('reseller_status', 'active')
                        ->where('tenant_id', $tenantId)
                        ->first();
            $resellerId = $reseller->id;
            $new_order = $new_orders->where('orders.reseller_id', '=', $resellerId)->get()->toArray();
        }

        $new_order = $this->unique_multidim_array($new_order, 'order_id'); 
        $result = ['new_order' => $new_order];

        return $result;
    }

    public function getSelcommReport(array $data)
    {
        $selcomm_reports = SelcommServiceOrder::select(
                'selcomm_service_orders.order_id',
                'selcomm_service_orders.action_type',
                'selcomm_service_orders.status',
                DB::raw("CASE 
                            WHEN selcomm_service_orders.status = 'pending' 
                            THEN selcomm_trace_logs.response 
                            ELSE NULL 
                         END as response"),
                DB::raw("DATE_FORMAT(selcomm_service_orders.created_at, '%Y-%m-%d %H:%i:%s') as created_at")
            )
            ->leftJoin('selcomm_trace_logs', function ($join) {
                $join->on('selcomm_service_orders.order_id', '=', 'selcomm_trace_logs.order_id')
                     ->whereRaw('selcomm_trace_logs.id = (
                        SELECT MAX(id) 
                        FROM selcomm_trace_logs 
                        WHERE selcomm_trace_logs.order_id = selcomm_service_orders.order_id
                    )');
            })
            ->whereBetween('selcomm_service_orders.created_at', [$data['date_from'], date('Y-m-d', strtotime($data['date_to'] . ' + 1 day'))]);
        $selcomm_report = [];
        if(tenant()->id === 'admin2') {
            if (empty($data['reseller_name']) || $data['reseller_name'] == 'all') {
                $selcomm_report = $selcomm_reports->get()->toArray();
            }
        }

        $result = ['selcomm_report' => $selcomm_report];

        return $result;
    }

	function unique_multidim_array($array, $key) {
    	$temp_array = [];
    	$i = 0;
    	$key_array = [];

    	foreach ($array as $val) {
        	if (!in_array($val[$key], $key_array)) {
            	$key_array[$i] = $val[$key];
            	$temp_array[$i] = $val;
        	}
        	$i++;
    	}
    	return $temp_array;
	}

    private function processPortOutReport($file_path)
    {
        $portOut_import = new PortOutImport(auth()->user()->name);
        Excel::import($portOut_import, $file_path);
        // if (file_exists($file_path)) {
        //     File::delete($file_path);
        // }
    }

    public function getBillingDataBuroflow(array $data)
    {
        
		$service = ServiceDetail::on('mysql')
    		->join('order_details', 'order_details.service_id', '=', 'service_details.service_id')
    		->where('order_details.order_status', 'Completed')
        	->whereBetween('service_details.service_activation_date', [$data['date_from'], date('Y-m-d', strtotime($data['date_to'] . ' + 1 day'))]);
// dd($service->count());
		if ($data['reseller_name'] !== 'all') {

    		$reseller = Reseller::where('id', $data['reseller_name'])->first();

    		if ($reseller) {
        		$resellerId = ($reseller->reseller_id == 2) ? 249 : $reseller->reseller_id;

        		$service->where('service_details.reseller_id', $resellerId);
    		}
		}

		$records = $service->get();
    
    //dd(count($records));
        $cards =[];
        foreach($records as $service){
        // dd($service['service_id']);
            $order = OrderDetails::on('mysql')->where('service_id',$service->service_id)->first();
            $reseller = Reseller::where('reseller_id',$service->reseller_id)->first();
        	$selcommRecords = NbnSelcommServiceOrder::where('service_id', $service->service_id)
                ->get();
        	$wholesalePackageOption = NbnWholesalePackageOption::on('mysql')->find(
    			$order->wholesale_package_option_id ?? null
			);

			$retailPackageOption = NbnRetailPackageOption::on('mysql')->find(
    			$order->retail_package_option_id ?? null
			);       
        

            $bwBilling = 'No';
            $buBilling = 'No';
            $bwError = '';
            $buError = '';

            foreach ($selcommRecords as $selcommRecord) {
                if ($selcommRecord->action_type === 'nbn_assign-service-bw-user' && $selcommRecord->status === 'completed') {
                    $bwBilling = 'Yes';
                }

                if ($selcommRecord->action_type === 'nbn_assign-service-bu-user' && $selcommRecord->status === 'completed') {
                    $buBilling = 'Yes';
                }
            }

            if ($bwBilling !== 'Yes' || $buBilling !== 'Yes') {
                $traceLogs = NbnSelcommTraceLog::where('order_id', $service->order_id)->latest('id')->get();

                foreach ($traceLogs as $traceLog) {
                    $response = $traceLog->getRawOriginal('response');
                    $response = json_decode(trim($response ?? '', '"'), true);
                    $errorMessage = $response['ErrorMessage'] ?? $response['ErrorCode'] ?? '';

                    if ($traceLog->action_type === 'nbn_assign-service-bw-user' && $bwBilling !== 'Yes' && $bwError === '') {
                        $bwError = $errorMessage;
                    	$bwBilling = 'Error';
                    }

                    if ($traceLog->action_type === 'nbn_assign-service-bu-user' && $buBilling !== 'Yes' && $buError === '') {
                        $buError = $errorMessage;
                    	$buBilling = 'Error';
                    }
                }
            }

            // Build record for Excel report
            $record = [
                'Status'                       => $order->order_status ?? '',
                'Site Name'                    => $order->site_name ?? '',
                'Reseller'                     => $reseller->reseller_name ?? '',
                'Speed'                        => $service->plan_speed ?? '',
                'Service ID'                   => $service->service_id ?? '',
                'AVC ID'                       => $order->avc_id ?? '',
                'Service Type'                 => $order->service_type ?? '',
                'Technology Type'              => $order->technology_type ?? '',
                'Service Activated Date'       => $service->service_activation_date ?? '',
                'Order Created Date'           => $order->created_at ?? '',
                'Buroflow Reference'           => $service->reference ?? '',
                'Retail Account No'            => $order->retail_account ?? '',
                'Customer Reference'           => $service->customer_reference ?? '',
                'Buroserv User Name'           => $order->user_name ?? '',
                'Customer Name'                => $order->end_user ?? '',
                'Customer Term'                => $order->customer_term !== null ? trim(str_ireplace('Months', '', $order->customer_term)) . ' Months' : '',
                'Subsequent Installation Fee'  => $order->subsequent_installation_fee ?? 0,
                'New Development Fee'          => $order->new_development_fee ?? 0,
                'Technician Fee'               => $order->technician_fee ?? 0,
            	'Manually Created'			   => $service->manually_added_service ?? '',
                'NTD Installation Fee'         => $order->ntd_installation_fee ?? 0,
                'Wholesale Billing Account No' => $reseller->reseller_billing_account_no ?? '',
            	'Billing Skipped'              => (($order->skip_billing ?? 0) == 1 || (!$wholesalePackageOption && !$retailPackageOption)) ? 'Yes' : 'No',
                'BW Billed'                    => $bwBilling,
                'BU Billed'                    => $buBilling,
                'BW Error'                     => $bwError,
                'BU Error'                     => $buError,
                'BW Installation Fee'   	   => (($order->skip_billing ?? 0) == 1) ? 0 : ($wholesalePackageOption->installation_fee ?? 0),
				'Wholesale Price'       	   => (($order->skip_billing ?? 0) == 1) ? 0 : ($wholesalePackageOption->price ?? 0),
				'BU Installation Fee' 		   => (($order->skip_billing ?? 0) == 0) ? ($order->install_fee ?? $retailPackageOption->install_fee ?? 0) : 0,
				'Retail Price'                 => (($order->skip_billing ?? 0) == 0) ? ($order->mrc ?? $retailPackageOption->price ?? 0) : 0,
            ];

            $cards [] = $record;
        }


        return [
            'nbnBilling' => $cards
        ];
    }

	public function getNbnServiceListData(array $data)
    {
        $service = OrderDetails::on('mysql')
            ->select(
                'order_details.*',
                'service_details.service_activation_date',     		
                'service_details.service_status',
            )
            ->leftJoin(
                'service_details',
                'service_details.service_id',
                '=',
                'order_details.service_id'
            )
            ->whereBetween(
                'order_details.created_date',
                [
                    $data['date_from'],
                    date('Y-m-d', strtotime($data['date_to'] . ' + 1 day'))
                ]
            );

        if ($data['reseller_name'] !== 'all') {

            $reseller = Reseller::where('id', $data['reseller_name'])->first();

            if ($reseller) {

                $resellerId = ($reseller->reseller_id == 2)
                    ? 249
                    : $reseller->reseller_id;

                $service->where(
                    'order_details.reseller_id',
                    $resellerId
                );
            }
        }


        $records = $service->get();


        $cards = [];

        foreach ($records as $order) {

            $reseller = Reseller::where(
                'reseller_id',
                $order->reseller_id
            )->first();

        	$terminatedDate = NBNServiceActionLog::on('mysql')->where('service_id',$order->service_id)->where('status','Terminated')->first();
            $record = [
            	'Buroflow Reference' =>  $order->reference ?? '',            	
                'Service Type' => $order->service_type ?? '',
                'Order Status' => $order->order_status ?? '',
            	'Customer Reference' => $order->customer_reference ?? '',
            	'Customer Name' => $order->end_user ?? '',
                'Customer Term' => !empty($order->customer_term) ? $order->customer_term . ' Months' : '',
            	'Order Created User' => $order->user_name ?? '',
            	'Order Created Date' => $order->created_at ?? '',
                'Site Name' => $order->site_name ?? '',
                'Reseller' => $reseller->reseller_name ?? '',
                'Speed' => $order->service_speed ?? '',  
            	'Carrier' => $order->carrier ?? '',         
                'Service ID' => $order->service_id ?? '',  
            	'Service Status' => $order->service_status ?? '',
                'AVC ID' => $order->avc_id ?? '',
                'Technology Type' => $order->technology_type ?? '',
                'Service Activated Date' =>  $order->service_activation_date ?? '',
                'Termination Date' => $terminatedDate->updated_at ?? '',
                'Retail Account No' =>  $order->retail_account ?? '',
                'Installation Fee' => $order->install_fee ?? 0,
                'Mrc' => $order->mrc ?? 0,
                'Subsequent Installation Fee' => $order->subsequent_installation_fee ?? 0,
                'New Development Fee' => $order->new_development_fee ?? 0,
                'Technician Fee' => $order->technician_fee ?? 0,
                'NTD Installation Fee' => $order->ntd_installation_fee ?? 0,
                'Wholesale Billing Account No' => $reseller->reseller_billing_account_no ?? '',            	
            ];


            $cards[] = $record;
        }


        return [
            'nbnServiceList' => $cards
        ];
    }

    public function getBillingData(array $data)
    {
    if ($data['reseller_name'] !== 'all') {
        $reseller = Reseller::where('id', $data['reseller_name'])->first();
        $tenant   = $this->tenant_id;

        if($reseller->reseller_id == 2){
            $reseller->reseller_id = 249;
        }
    }
        $token = ZohoOauth::on('mysql')->latest()->first();
        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

        $cards = [];
        $layoutIds = [
            '31914000009019507', '31914000009009787', '31914000008967923',
            '31914000009020091','31914000000046029', '31914000001903207'
        ];

        // mapping of layout_id => stage_name
        $stageMap = [
            '31914000000046029' => 'Service Transferred',
            '31914000009009787' => 'Service Transferred',
            '31914000001903207' => 'Service Delivered',
            '31914000009020091' => 'Service Delivered',
            '31914000008967923' => 'Service Delivered',
            '31914000009019507' => 'Service Transferred',
        ];

        foreach ($layoutIds as $layoutId) {
            $response = Http::withHeaders([
                'Authorization' => $accessToken
            ])->get('https://orchestly.zoho.com/blueprint/api/buroserv/job', [
                'layout_id'  => $layoutId,
                'sort_by'    => 'modified_date',
                'sort_order' => 'descending'
            ]);

            if ($response->successful()) {
                $return_cards = $response->json();

                foreach ($return_cards['job_list'] as $card) {
                    // stage filter
                    if (!isset($stageMap[$layoutId]) || $card['stage_name'] !== $stageMap[$layoutId]) {
                        continue;
                    }

                    // reseller filter
                    if ($data['reseller_name'] !== 'all') {
                        if (
                            empty($card['fields']['customfield_shorttext46']) ||
                            $card['fields']['customfield_shorttext46'] != $reseller->reseller_id
                        ) {
                            continue;
                        }
                    }
                
                    $billingAccountNo = '';
                    if (!empty($card['fields']['customfield_shorttext46'])) {
                        $resellerFromCard = Reseller::where('reseller_id', $card['fields']['customfield_shorttext46'])->first();
                        if ($resellerFromCard) {
                            $billingAccountNo = $resellerFromCard->reseller_billing_account_no;
                        }
                    }

                    // build record for Excel report
                    $record = [
                        'Card Id'            => ($card['prefix'] ?? '') . '-' . ($card['no'] ?? ''), 
                        'Card Title'         => $card['title'] ?? '',
                        'Stage'              => $card['stage_name'] ?? '',
                        'Site Name'          => $card['fields']['customfield_shorttext34'] ?? '',
                        'Reseller'           => $card['fields']['customfield_shorttext24'] ?? '',
                        'Speed' => in_array($layoutId, ['31914000000046029', '31914000001903207'])
                                    ? $this->mapSpeedPicklist($layoutId, $card['fields']['customfield_dropdown6'] ?? null)
                                    : ($card['fields']['customfield_shorttext104'] ?? ''),
                        'Service ID'         => $card['fields']['customfield_shorttext35'] ?? '',
                        'AVC ID'      => $card['fields']['customfield_shorttext100'] ?? '',
                        'Access Type'      => $this->mapAccessTypelist($layoutId,
                                                    $card['fields']['customfield_dropdown5'] ?? null),           	
                        'Completion Date'    => $card['fields']['customfield_date6_utc'] ?? '',
                        'Buroflow Reference' => $card['fields']['customfield_shorttext22'] ?? '',
                        'Retail Account No'  => $card['fields']['customfield_shorttext16'] ?? '',
                        'Customer Reference' => $card['fields']['customfield_shorttext18'] ?? '',
                        'Reseller ID'        => $card['fields']['customfield_shorttext46'] ?? '',
                        'Buroserv User Name' => $card['fields']['customfield_shorttext53'] ?? '',
                        'Customer Name'      => $card['fields']['customfield_shorttext21'] ?? '',
                        'Customer Term'      => $this->mapTermPicklist($layoutId,
                                                    $card['fields']['customfield_dropdown14'] ?? null),
                        'Subsequent Installation Fee' => $card['fields']['customfield_decimal1'] ?? 0,
                        'New Development Fee'         => $card['fields']['customfield_decimal2'] ?? 0,
                        'Technician Fee'              => $card['fields']['customfield_shorttext172'] ?? 0,
                        'NTD Installation Fee'        => $card['fields']['customfield_shorttext173'] ?? 0,
                        'Reseller Installation Fee'        => $card['fields']['customfield_shorttext56'] ?? 0,
                        'Wholesale Billing Account No' => $billingAccountNo,
                    ];

                    $cards[] = $record;
                }
            } else {
                \Log::error("Zoho API request failed for layout_id {$layoutId}", [
                    'status' => $response->status(),
                    'body'   => $response->body()
                ]);
            }
        }

        return [
            'nbnBilling_report' => $cards
        ];
    }

    private function mapSpeedPicklist($layoutId, $picklistId)
    {
        if ($layoutId == '31914000001903207') {
            // NBN New Order
            $picklist = [
                '31914000000046201' => '12Mbps/1Mbps',
                '31914000000046202' => '25Mbps/5Mbps',
                '31914000000046203' => '25Mbps/10Mbps',
                '31914000000046205' => '25Mbps/10Mbps',
                '31914000000046204' => '50Mbps/20Mbps',
                '31914000000046206' => '50Mbps/20Mbps',
                '31914000000046207' => '100Mbps/20Mbps',
                '31914000009361996' => '100Mbps/40Mbps',
                '31914000000046208' => '100Mbps/40Mbps',
                '31914000000046209' => '100Mbps/40Mbps',
                '31914000000046210' => '250Mbps/25Mbps',
                '31914000000046212' => '250Mbps/100Mbps',
                '31914000000046211' => '500Mbps/200Mbps',
                '31914000000046214' => '1000Mbps/50Mbps',
                '31914000000046213' => '1000Mbps/400Mbps',
                '31914000000046216' => 'Fixed Wireless Plus',
                '31914000011832277' => '500Mbps/50Mbps',
                '31914000011832278' => '750Mbps/50Mbps',
                '31914000011832279' => '1000Mbps/100Mbps',
                '31914000011832280' => '250Mbps/20Mbps',
                '31914000011832281' => '400Mbps/40Mbps',
                '31914000011832282' => '2000Mbps/100Mbps',
            ];

        } elseif ($layoutId == '31914000000046029') {
            // NBN Transfer Order
            $picklist = [
                '31914000014247810' => '12Mbps/1Mbps',
                '31914000014247808' => '25Mbps/5Mbps',
                '31914000014247804' => '25Mbps/10Mbps',
                '31914000014247796' => '25Mbps/10Mbps',
                '31914000014247800' => '50Mbps/20Mbps',
                '31914000014247792' => '50Mbps/20Mbps',
                '31914000014247788' => '100Mbps/20Mbps',
                '31914000014247768' => '100Mbps/40Mbps',
                '31914000014247786' => '100Mbps/40Mbps',
                '31914000014247782' => '100Mbps/40Mbps',
                '31914000014247780' => '250Mbps/25Mbps',
                '31914000014247778' => '250Mbps/100Mbps',
                '31914000014247776' => '500Mbps/200Mbps',
                '31914000014247774' => '1000Mbps/50Mbps',
                '31914000014247772' => '1000Mbps/400Mbps',
                '31914000014247770' => 'Fixed Wireless Plus',
                '31914000014247806' => '500Mbps/50Mbps',
                '31914000014247802' => '750Mbps/50Mbps',
                '31914000014247798' => '1000Mbps/100Mbps',
                '31914000014247794' => '250Mbps/20Mbps',
                '31914000014247790' => '400Mbps/40Mbps',
                '31914000014247784' => '2000Mbps/100Mbps',
            ];
        }

        return $picklist[$picklistId] ?? '';
    }

    private function mapAccessTypelist($layoutId, $picklistId)
    {
        if ($layoutId == '31914000001903207') {
            // NBN New Order
            $picklist = [
                '31914000000046197' => 'NCAS',
                '31914000000046198' => 'NFAS',
                '31914000000046199' => 'NWAS',
                '31914000000046200' => 'NHAS',
            ];

        } elseif ($layoutId == '31914000000046029') {
            // NBN Transfer Order
            $picklist = [
                '31914000014247764' => 'NCAS',
                '31914000014247766' => 'NFAS',
                '31914000014247760' => 'NWAS',
                '31914000014247762' => 'NHAS',
            ];
        }

        return $picklist[$picklistId] ?? '';
    }

    private function mapTermPicklist($layoutId, $picklistId)
    {
        if ($layoutId == '31914000008967923') { 
            // IPOE New
            $picklist = [
                '31914000014247650' => '0 Months',
                '31914000014247648' => '12 Months',
                '31914000014247646' => '24 Months',
                '31914000014247644' => '36 Months',
                '31914000014247642' => '48 Months',
            ];

        } elseif ($layoutId == '31914000009019507') { 
            // IPOE Transfer
            $picklist = [
                '31914000014247592' => '0 Months',
                '31914000014247590' => '12 Months',
                '31914000014247588' => '24 Months',
                '31914000014247586' => '36 Months',
                '31914000014247584' => '48 Months',
            ];

        } elseif ($layoutId == '31914000009020091') { 
            // PPPOE New
            $picklist = [
                '31914000014247534' => '0 Months',
                '31914000014247532' => '12 Months',
                '31914000014247530' => '24 Months',
                '31914000014247528' => '36 Months',
                '31914000014247526' => '48 Months',
            ];

        } elseif ($layoutId == '31914000009009787') { 
            // PPPOE Transfer
            $picklist = [
                '31914000001197934' => '0 Months',
                '31914000001197935' => '12 Months',
                '31914000001197936' => '24 Months',
                '31914000001197937' => '36 Months',
                '31914000001197938' => '48 Months',
            ];

        } elseif ($layoutId == '31914000001903207') { 
            // NBN New
            $picklist = [
                '31914000014247692' => '0 Months',
                '31914000014247690' => '12 Months',
                '31914000014247688' => '24 Months',
                '31914000014247686' => '36 Months',
                '31914000014247684' => '48 Months',
            ];

        } elseif ($layoutId == '31914000000046029') { 
            // NBN Transfer
            $picklist = [
                '31914000014247832' => '0 Months',
                '31914000014247830' => '12 Months',
                '31914000014247828' => '24 Months',
                '31914000014247826' => '36 Months',
                '31914000014247824' => '48 Months',
            ];
        }

        return $picklist[$picklistId] ?? '';
    }

    public function render()
    {
        return view('livewire.reports.report-generation');
    }
}
