<?php

namespace App\Http\Livewire\Superloop;

use Livewire\Component;
use Filament\Forms;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Http;
use Filament\Notifications\Notification;
use App\Models\DiagnosticTest;
use Carbon\CarbonImmutable;
use Firebase\JWT\JWT;
use Filament\Forms\Components\Radio;


class DiagnosticTesting extends Component implements HasForms
{
    use InteractsWithForms;

    public ?array $data = [];
    public $service_id;
    public $diagnostic_test_types;
    private $api_url = "https://sso.superloop.com/auth/realms/superloop/protocol/openid-connect/token";
    private $clientId = "sl-360-buroserv";
    private $privateKeyFile;
    private $passphrase = "Bm@8T4mo";
//    public $hasPendingTest;

    public function __construct()
    {
        parent::__construct();
        $this->privateKeyFile = storage_path('app/public/buroserv.key');
    }

    public function mount($id)
    {
        $this->service_id = $id;

        $options = $this->getDiagnosticTestOptions($this->service_id);

        $this->form->fill([
            'diagnostic_test_types' => array_key_first($options),
        ]);

    }

    // Form Schema
    protected function getFormSchema(): array
    {
        return [
            Section::make('Diagnostic Tests')
                ->schema([
                    Grid::make(1)->schema([
                        Radio::make('diagnostic_test_types')
                            ->label('Test Type')
                            ->options(fn () => $this->getDiagnosticTestOptions($this->service_id))
                            ->default(function () {
                                $options = $this->getDiagnosticTestOptions($this->service_id);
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
            ->where('service_id', $this->service_id)
            ->where('status', 'pending')
	    	->where('carrier','Superloop')
            ->exists();
    }


    public function submit()
    {
        $data = $this->form->getState();

        if(empty($data['diagnostic_test_types'])) {
            Notification::make()
                ->title('Please select at least one diagnostic test type')
                ->warning()
                ->send();
            return;
        }

        $this->submitDiagnosticTests( $this->service_id, $data['diagnostic_test_types'] ?? []);

        if($this->hasPendingTest == true){
            $this->emitSelf('$refresh');
        }

        $this->form->fill([]);

    }

    public function refreshTestResults()
    {
        $DiagnosticTest = DiagnosticTest::on('mysql')->where('status', 'pending')->where('service_id', $this->service_id)->where('carrier','Superloop')->get(); 

        foreach ($DiagnosticTest as $test) {
            $response = $this->getDiagnosticTestStatusFromAPI($test->request_id);
            if ($response['error_code'] === 0) {
                $test->started_date = $response['data']['result']['result']['start'] ?? null;
                $test->ended_date = $response['data']['result']['result']['end'] ?? null;
                $test->status = $response['data']['result']['result']['result'] ?? null;
                $test->result_json = $response['data'] ?? null;
                $test->save();
            }elseif($response['error_code'] === 1){
                Notification::make()
                    ->title($response['message'].": {$test->request_id}")
                    ->danger()
                    ->send();
                return;
            }elseif($response['error_code'] === 2){
            	$test->status = 'Failed';
                $test->result_json = $response['data'] ?? $response;
    			$test->save();
            	Notification::make()
                    ->title($response['message'].": {$test->request_id}")
                    ->danger()
                    ->send();
                return;
            }elseif($response['error_code'] === 3){
                Notification::make()
                    ->title($response['message'].": {$test->request_id}")
                    ->danger()
                    ->send();
                return;
            }
        }
	
       	$this->emitSelf('$refresh');
    }    

    public function getDiagnosticTestStatusFromAPI($requestId)
    {

        $tokenResponse = $this->getToken();
        if (isset($tokenResponse['access_token'])) {
            $accessToken = $tokenResponse['access_token'];
            $response  = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $accessToken,
                        'X-API-VERSION' => '8',
                        'Content-Type' => 'application/json',
                    ])->get("https://360-api.superloop.com/api/connect/services/diagnostic-tests/requests/{$requestId}");
             
            $statusCode = $response->status();
            if($statusCode == 200){
                $data = $response->json();
                return ['error_code' => 0, 'data' => $data];
            } elseif($statusCode == 202){
                return ['error_code' => 1, 'message' => 'Diagnostic test is still in progress'];
            } elseif ($statusCode == 422) {
			    return [
        			'error_code' => 2,
        			'message' => 'Failed to fetch diagnostic test status',
        			'data' => $response->json(),
    			];
			}
            
        } else {
            return ['error_code' => 3, 'message' => 'Failed to obtain access token'];
        }
    }

    // Foldable Section to display diagnostic test results
    public function getDiagnosticResultsProperty()
    {
        return DiagnosticTest::on('mysql')
            ->where('service_id', $this->service_id)
            ->latest()
            ->get();
    }

    // Submit diagnostic tests to the Superloop API and store them in the database
    public function submitDiagnosticTests($service_id, $testType)
    {
        $apiToken = $this->getToken()['access_token'] ?? null;

        if ($apiToken === null) {
            Notification::make()
                ->title('Failed to retrieve API token')
                ->danger()
                ->send();
            return;
        }

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $apiToken,
            'X-API-VERSION' => '8',
            'Content-Type' => 'application/json',
        ])->post(
            "https://360-api.superloop.com/api/connect/services/diagnostic-tests/request",
            [
                'serviceId' => (int) $service_id,
                'testType' => $testType,
            ]
        );

        if ($response->successful()) {

            // Get request ID from Location header
            $location = $response->header('Location');
            $requestID = $location ? basename($location) : null;

            DiagnosticTest::on('mysql')->create([
                'service_id' => $service_id,
                'test_type' => $testType,
                'request_id' => $requestID,
                'status' => 'Pending',
                'carrier' => 'Superloop',
                'actioned_user' => auth()->user()->name ?? null,
                'tenant_id' => auth()->user()->tenant_id ?? null,
            ]);

            Notification::make()
                ->title('Diagnostic test submitted successfully')
                ->success()
                ->send();

        } else {
//dd($response);
            Notification::make()
                ->title('Failed to submit diagnostic test')
                ->danger()
                ->send();
        }

  }

    // Get diagnostic test options from the Superloop API
    private function getDiagnosticTestOptions($service_id)
    {
        $optionMapping = [
            'ntd-reset' => 'NTD Reset :: Reset the NTD.',
            'ntd-status' => 'NTD Status :: Retrieve the current operational status of the NTD.',
            'ntd-uni-d-status' => 'NTD UNI-D Status :: Retrieve the current operational status of the NTD UNI-D.',
            'line-state' => 'Line State :: Retrieve the current operational State of the line.',
            'port-reset' => 'Port Reset :: Reset the Port.',
            'dpu-port-status' => 'DPU Port Status :: Retrieve the current operational status of the DPU port.',
            'dpu-status' => 'DPU Status :: Retrieve the current operational status of the DPU.',
            'ncd-port-reset' => 'NCD Port Reset :: Reset the NCD Port.',
            'ncd-reset' => 'NCD Reset :: Reset the NCD.',
            'ncd-uni-d-status' => 'NCD UNI-D Status :: Retrieve the current operational status of the NCD UNI-D.',
            'loopback' => 'Loopback :: Request a data loopback test.',
        ];

        // Required display order
        $displayOrder = [
        	'ntd-reset',
            'ntd-status',
            'ntd-uni-d-status',
        	'line-state',
            'port-reset',
            'dpu-port-status',
            'dpu-status',
            'ncd-port-reset',
            'ncd-reset',
            'ncd-uni-d-status',
            'loopback',
        ];

        $apiToken = $this->getToken()['access_token'] ?? null;

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $apiToken,
            'X-API-VERSION' => '8',
            'Content-Type' => 'application/json',
        ])->get("https://360-api.superloop.com/api/connect/services/{$service_id}/diagnostic-tests/options");

        $options = [];

        if ($response->successful()) {
            // API returns available test types
            $availableTests = $response->json('testTypes', []);

            // Show only available tests, but in the required order
            foreach ($displayOrder as $test) {
                if (in_array($test, $availableTests)) {
                    $options[$test] = $optionMapping[$test];
                }
            }
        }

        return $options;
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
    public function render(): View
    {
        return view('livewire.superloop.diagnostic-testing');
    }
}
