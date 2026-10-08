<?php

namespace App\Http\Livewire\Superloop;

use Filament\Forms;
use Livewire\Component;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use App\Services\SoapClients\AAPTService;
use App\Models\ServiceDetail;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Grid;
use Filament\Notifications\Notification;
use App\Models\DiagnosticTest;
use Filament\Forms\Components\Radio;
use App\Models\Tenant;
use Illuminate\Support\Facades\Http;
use Firebase\JWT\JWT;
use Carbon\CarbonImmutable;

class AaptDiagnosticTesting extends Component implements HasForms
{
    use InteractsWithForms;
    public $service;
    private $api_url = "https://sso.superloop.com/auth/realms/superloop/protocol/openid-connect/token";
    private $clientId = "sl-360-buroserv";
    private $privateKeyFile;
    private $passphrase = "Bm@8T4mo";
    public $technology_type;
    public function __construct()
    {
        parent::__construct();
        $this->privateKeyFile = storage_path('app/public/buroserv.key');
    }

    public function mount($id)
    {
        $this->serviceID = $id;

        $this->service = ServiceDetail::on('mysql')
            ->where('service_id', $id)
            ->first();

        $technology_type = $this->getTechnologyType($this->service);
        $this->technology_type  = $technology_type;
        $options = $this->getDiagnosticTestOptions($technology_type);

        $this->form->fill([
            'diagnostic_test_types' => array_key_first($options),
        ]);
    }

    // Get the technology type for a given service
    public function getTechnologyType($service)
    {
        if (!$service) {
            return null;
        }

        // Return existing technology type
        if (!empty($service->technology_type)) {
            return strtoupper($service->technology_type);
        }

        // Check LOC ID availability
        if (!empty($service->loc_id)) {
            return $this->getTechnologyTypeUsingLOC($service->loc_id);

        } else {

            // Get LOC ID first
            $locId = $this->getLocId($service);

            if ($locId) {
                return $this->getTechnologyTypeUsingLOC($locId);
            }
        }

        return null;
    }

    // Get the LOC ID for a given service
    public function getLocId($service)
    {
        $aapt = new AAPTService();

        $response = $aapt->enquireService($service->service_id);                                                                                                                                                   
        $responseData = json_decode(json_encode($response), true);
        $service->loc_id =  $responseData['serviceDetails']['nationalWholesaleBroadbandService']['nbnLocationID'] ?? null;
        $service->save();

        return $responseData['serviceDetails']['nationalWholesaleBroadbandService']['nbnLocationID'] ?? null;
    }

    // Get Service Details using Service ID
    public function enquireService($serviceID)
    {
        $error_code = null;
        $aapt = new AAPTService();
        if ($serviceID == 0) {

            $AAPTResponse = '{
                                "faultstring": "Error",
                                "faultcode": "Service Order ID",
                                "detail": {
                                    "Error": {
                                        "message": "Please get the correct service order ID from AAPT to receive the NBN Service Assurance",
                                        "additionalInformation": "Verify the value for the type |serviceOrderID|."
                                    },
                                    "exceptionName": "buroflow_generated_Error",
                                    "hostname": "buroflow.com.au"
                            }}';
            $AAPTResponse = json_decode($AAPTResponse);
            $error_code = 1;
        } else {

            $AAPTResponse = $aapt->EnquireService($serviceID);
            $error_code = 0;
        }

        if ($AAPTResponse != "") {

            $encodeResponse = json_encode($AAPTResponse, JSON_UNESCAPED_SLASHES);
        }

        return ['data' => $encodeResponse, 'error_code' => $error_code];
    }
    
    // Get the technology using LOC ID
    public function getTechnologyTypeUsingLOC($locId)
    {
        try {
            // Send qualification request
            $requestID = $this->qualificationRequest($locId);

            if (empty($requestID)) {
                Notification::make()
                    ->title('Error - Connection Timeout')
                    ->danger()
                    ->persistent()
                    ->send();
                return;
            }

            // Poll the qualification request until complete
            $attempt = 0;
            $maxAttempts = 20; // try longer if API is slow
            $qualifyLocation = null;

            do {
                try {
                    $qualifyLocation = Http::timeout(60) // wait up to 60s per request
                        ->withHeaders([
                            'Authorization' => 'Bearer ' . $this->getToken()['access_token'],
                            'X-API-VERSION' => '7',
                            'Content-Type' => 'application/json;charset=UTF-8'
                        ])
                        ->get('https://360-api.superloop.com/api/connect/qualifications/requests/' . $requestID);

                    // If successful response, save qualification
                    if ($qualifyLocation->status() == 200) {
                        $this->service->technology_type =data_get($qualifyLocation->json(), 'technologyType');
                        $this->service->save();
                        return data_get($qualifyLocation->json(), 'technologyType');
                        $this->setMessage($qualifyLocation);

                        break; // stop polling
                    }

                } catch (\Illuminate\Http\Client\RequestException $e) {
                    Notification::make()
                        ->title('API request failed or timed out')
                        ->body($e->getMessage())
                        ->danger()
                        ->persistent()
                        ->send();
                    break; // stop polling on error
                }

                $attempt++;
                sleep(2);

            } while ($qualifyLocation && $qualifyLocation->status() == 202 && $attempt < $maxAttempts);

            if ($attempt == $maxAttempts) {
                Notification::make()
                    ->title('Search timeout. Please try again.')
                    ->danger()
                    ->persistent()
                    ->send();
            }

        } catch (\Exception $e) {
            Notification::make()
                ->title('Error - Please wait a few minutes before trying again')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();
        }
    }

    // Send a qualification request to the Superloop
    public function qualificationRequest($locid)
    {
        $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->getToken()['access_token'],
                'X-API-VERSION' => '6',                                                                                                                                                                                            'Content-Type'  => 'application/json;charset=UTF-8',
                'Content-Length' => '90'
            ])
            ->post('https://360-api.superloop.com/api/connect/qualifications/request',
                ["sourceType" => "nbn","locationId" => $locid, "technologyType" => "TC4"]);

            $location = $response->header('Location');
            $requestID = $location ? basename($location) : null;
            return $requestID;
    }

    //Get diagnostic test options based on technology type
    public function getDiagnosticTestOptions($technology_type)
    {
        $options = [];

        if ($technology_type) {

            switch ($technology_type) {

                case 'FTTC':

					$options = [
						'dpuPortReset'      => 'DPU Port Reset',
						'dpuPortStatus'     => 'DPU Port Status',
						'dpuStatus'         => 'DPU Status',
						'loopbackTest'      => 'Loopback Test',
						'ncdPortReset'      => 'NCD Port Reset',
						'ncdReset'          => 'NCD Reset',
						'ncdUniDStatus'     => 'NCD UNI-D Status',
						'performanceTest'   => 'Performance Test',
					];

					break;

                case 'FTTP':

                    $options = [
                        'ntdStatus' => 'NTD Status',
                        'uniDStatus' => 'UNI-D Status',
                        'loopbacktest' => 'Loopback Test',
                        'portReset' => 'Port Reset',
                    ];

                    break;
				case 'FTTB':
				case 'FTTN':

					$options = [
						'dynamicLineManagement' => 'Dynamic Line Management',
						'lineQualityDiagnostic' => 'Line Quality Diagnostic',
						'lineStateDiagnostic'   => 'Line State Diagnostic',
						'loopbackTest'          => 'Loopback Test',
						'performanceTest'       => 'Performance Test',
						'portReset'             => 'Port Reset',
						'singleEndLineTest'     => 'Single End Line Test',
					];

					break;


				case 'NCAS':

					$options = [
						'loopbackTest'        => 'Loopback Test',
						'metallicLineTest'    => 'Metallic Line Test',
						'performanceTest'     => 'Performance Test',
					];

					break;


				case 'NFAS':

					$options = [
						'loopbackTest'        => 'Loopback Test',
						'metallicLineTest'    => 'Metallic Line Test',
						'ntdStatus'           => 'NTD Status',
						'performanceTest'     => 'Performance Test',
						'portReset'           => 'Port Reset',
						'uniDStatus'          => 'UNI-D Status',
						'uniVStatus'          => 'UNI-V Status',
					];

					break;


				case 'NHAS':

					$options = [
						'loopbackTest'        => 'Loopback Test',
						'ntdStatus'           => 'NTD Status',
						'ntdReset'            => 'NTD Reset',
						'performanceTest'     => 'Performance Test',
					];

					break;


				case 'NSAS':

					$options = [
						'loopbackTest'        => 'Loopback Test',
						'ntdStatus'           => 'NTD Status',
						'performanceTest'     => 'Performance Test',
					];

					break;

                default:

                    $options = [];

                    break;
            }
        }


        return $options;
    }

    // Define the form schema for the diagnostic tests
    protected function getFormSchema(): array
    {

        return [
            Section::make('Diagnostic Tests')
                ->schema([
                    Grid::make(1)->schema([
                        Radio::make('diagnostic_test_types')
                            ->label('Test Type')
                            ->options(fn () => $this->getDiagnosticTestOptions($this->technology_type))
                            ->default(function () {
                                $options = $this->getDiagnosticTestOptions($this->technology_type);
                                return array_key_first($options);
                            })
                            ->disabled(fn () => $this->hasPendingTest)
                            ->required(),
                ]),
            ])

        ];

    }

    public function getHasPendingTestProperty()
    {

        return DiagnosticTest::on('mysql')
            ->where('service_id', $this->service->service_id)
            ->where('status', 'pending')
            ->where('carrier', 'AAPT')
            ->exists();
    }

    // Foldable Section to display diagnostic test results
    public function getDiagnosticResultsProperty()
    {
        return DiagnosticTest::on('mysql')
            ->where('service_id', $this->service->service_id)
            ->latest()
            ->get();
    }

    // Submit diagnostic test request to AAPT
    public function submit(){
        $data = $this->form->getState();

        $action = $data['diagnostic_test_types'];

        if(empty($data['diagnostic_test_types'])) {
            Notification::make()
                ->title('Please select at least one diagnostic test type')
                ->warning()
                ->send();
            return;
        }

        $aapt = new AAPTService();

        $response = $aapt->enquireService($this->service->service_id);

        $responseData = json_decode(json_encode($response), true);
        $standardServiceID = $responseData['serviceOrderDetails'][1]['serviceOrderID'];

        if (empty($standardServiceID)) {
            Notification::make()
                ->title('Failed to retrieve Standard Service ID. Please check the service details and try again.')
                ->success()
                ->send();
        }

        $testResponse = $aapt->submitDiagnosticTests($standardServiceID, $action);
        if (!$testResponse) {
            Notification::make()
                ->title('Failed to submit diagnostic test. Please check the service details and try again.')
                ->danger()
                ->send();
        }

        if($testResponse){
            DiagnosticTest::on('mysql')->create([
                'service_id' => $this->service->service_id,
                'test_type' => $action,
                'request_id' => $testResponse->nbnDiagnosticTestDetail->conversationId,
                'status' => 'Pending',
                'carrier' => 'AAPT',
                'actioned_user' => auth()->user()->name ?? null,
                'tenant_id' => auth()->user()->tenant_id ?? null,
            ]);

            Notification::make()
                ->title('Diagnostic test submitted successfully')
                ->success()
                ->send();

        }

        if($this->hasPendingTest == true){
            $this->emitSelf('$refresh');
        }

        $this->form->fill([]);
   }

       public function refreshTestResults()
    {
        $DiagnosticTest = DiagnosticTest::on('mysql')->where('status', 'pending')->where('service_id', $this->service->service_id)->where('carrier', 'AAPT')->get();

        foreach ($DiagnosticTest as $test) {
            $response = $this->getDiagnosticTestStatusFromAPI($test->request_id);
            if ($response['error_code'] === 0 && $response['data']['nbnDiagnosticTestDetail']['testStatus'] == 'Completed') {
                $test->started_date = $response['data']['nbnDiagnosticTestDetail']['testStartDateTime'] ?? null;
                $test->ended_date = $response['data']['nbnDiagnosticTestDetail']['testCompletionDateTime'] ?? null;
                $test->status = $response['data']['nbnDiagnosticTestDetail']['testResult'] ?? null;
                $test->result_json = $response['data'] ?? null;
                $test->save();
            }elseif($response['error_code'] === 1){
                Notification::make()
                    ->title($response['message'].": {$test->request_id}")
                    ->danger()
                    ->send();
                return;
            }elseif($response['error_code'] === 2){
                Notification::make()
                    ->title($response['message'].": {$test->request_id}")
                    ->danger()
                    ->send();
                return;
            }else{
            	Notification::make()
                    ->title('Diagnostic test is still in progress')
                    ->danger()
                    ->send();
                return;
            }
        }

        $this->emitSelf('$refresh');
    }

    public function getDiagnosticTestStatusFromAPI($requestId)
    {
        $soap = new AAPTService();

        $response = $soap->retrieveResponse($requestId);
        $responseData = json_decode(json_encode($response), true);
        
        if(empty($responseData)) {
            return [
                'data' => null,
                'error_code' => 1,
                'message' => 'No result found for the given request ID'
            ];
        }
        if(isset($responseData['faultstring'])) {
            return [
                'data' => null,
                'error_code' => 2,
                'message' => $responseData['faultstring']
            ];
        }
        if(isset($responseData)) {
            return [
                'data' => $responseData,
                'error_code' => 0,
            ];
        }
        

    }

    // Generate Token for Superloop API using JWT
    private function getToken()
    {
        $jwt = $this->getJWT();
        $post_data = [
            "grant_type" => "client_credentials",
            "client_id" => $this->clientId,
            "client_assertion_type" => "urn:ietf:params:oauth:client-assertion-type:jwt-bearer",
            "client_assertion" => $jwt
        ];

        $response = Http::asForm()->post($this->api_url, $post_data);
                return $response->json();
    }

    private function getJWT()
    {
        $now = CarbonImmutable::now()->timezone('Australia/Brisbane');
        $expiry = $now->addHour();
        $payload = [
            "jti" => $this->generateJTI(),
            "iss" => $this->clientId,
            "sub" => $this->clientId,
            "aud" => $this->api_url,
            "exp" => $expiry->timestamp,
            "iat" => $now->timestamp,
            "nbf" => $now->timestamp
        ];

        return JWT::encode($payload, $this->getPrivateKey(), 'RS256');
    }

    private function generateJTI()
    {
        return strtoupper(bin2hex(openssl_random_pseudo_bytes(16)));
    }

    private function getPrivateKey()
    {
        return openssl_pkey_get_private(file_get_contents($this->privateKeyFile), $this->passphrase);
    }

    public function render()
    {
        return view('livewire.superloop.aapt-diagnostic-testing');
    }
}

