<?php

namespace App\Http\Livewire\Superloop;

use Filament\Forms;
use Livewire\Component;
use Filament\Forms\Components\Grid;
use App\Models\ServiceQualification;
use App\Rules\StartsWithLOC;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Notifications\Notification;
use App\Models\User;
use App\Models\Tenant;
use Illuminate\Support\Facades\Http;
use Firebase\JWT\JWT;
use Carbon\CarbonImmutable;
use App\Services\AuthTokenService;


class LocationQualification extends Component implements HasForms
{

    use InteractsWithForms;

    public $locationId;
    public $tenant_id;
    private $api_url = "https://sso.superloop.com/auth/realms/superloop/protocol/openid-connect/token";
    private $clientId = "sl-360-buroserv";
    private $passphrase = "Bm@8T4mo";
    public function mount(): void
    {
        if (tenant()) {
            $this->tenant_id = tenant()->id;
        }

        if ($this->requestIsCentralDomain()) {
            $this->tenant_id = request()->user()->currentTeam->tenant_id;
        }

        $this->locationId = request('locId') ?? null;
        $this->form->fill([
            'locationId' => $this->locationId,
        ]);
    }

    protected function getFormSchema(): array
    {
        return [
            Grid::make()
                ->schema([
                    Forms\Components\TextInput::make('locationId')
                        ->label("Location ID")
                        ->rules(['required', new StartsWithLOC])
                        ->helperText('Use the Location ID only. it must be an LOC number. Like: LOC000000000000')
                        ->required()
                        ->autofocus()
                        ->columnSpan(2),
                    Forms\Components\Toggle::make('NFAS')
                        ->label('Qualify service for NFAS (NBN Fibre Access Service)')
                        ->helperText('Check if fibre is available as an alternative technology via a standard SQ.')
                		->disabled()
                        ->columnSpan(1),
                    Forms\Components\Toggle::make('includeEnterpriseEthernet')
                        ->label('Include Enterprise Ethernet')
                		->disabled()
                        ->columnSpan(1),
                ])
        ];
    }

    public function submit(AuthTokenService $authService)
    {
        try {
            // Get form state and prepare request
            $state = $this->form->getState();
            $state['sqType'] = $state['NFAS'] ? 'NFAS' : 'standard';
            $state['sourceType'] = 'nbn';

            // Send qualification request
            $requestID = $this->qualificationRequest($state, $authService);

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
                            'Authorization' => 'Bearer ' . $authService->getToken()['access_token'],
                            'X-API-VERSION' => '7',
                            'Content-Type' => 'application/json;charset=UTF-8'
                        ])
                        ->get('https://360-api.superloop.com/api/connect/qualifications/requests/' . $requestID);

                    // If successful response, save qualification
                    if ($qualifyLocation->status() == 200) {
                            $tenant_id = $this->tenant_id;

                            $tenant = Tenant::find($tenant_id);

                            $tenant->run(function () use ($tenant_id, $qualifyLocation) {
                                $sq = new ServiceQualification();
                                $sq->raw = $qualifyLocation->json();
                                $sq->loc_id = data_get($qualifyLocation->json(), 'locationId');
                                $sq->tenant_id = $tenant_id;
                                $sq->save();
                            });

                            if ($tenant_id != 'admin2') {
                                tenancy()->initialize('admin2');

                                $sq = new ServiceQualification();
                                $sq->raw = $qualifyLocation->json();
                                $sq->loc_id = data_get($qualifyLocation->json(), 'locationId');
                                $sq->tenant_id = $this->tenant_id;
                                $sq->save();
                                tenancy()->end();
                            }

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

    public function qualificationRequest($state, $authService)
    {
        $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $authService->getToken()['access_token'],
                'X-API-VERSION' => '6',
                'Content-Type'  => 'application/json;charset=UTF-8',
                'Content-Length' => '90'
            ])
            ->post('https://360-api.superloop.com/api/connect/qualifications/request',$state);

            $location = $response->header('Location');
            $requestID = $location ? basename($location) : null;
            return $requestID;
    }

    public function render()
    {
        return view('livewire.superloop.location-qualification');
    }

    private function setMessage($response)
    {
        $data = $response->json();
        // $data = data_get(session('message'), 'data');
        $tech['description'] = data_get($data, 'technologyTypeDescription');
        $tech['type'] = data_get($data, 'technologyType');
        $speeds = data_get($data, 'availableProducts.tc4.options.*');
        $service['class'] = data_get($data, 'serviceClassDescription');
        $service['classId'] = data_get($data, 'serviceClass');

        $message = [
            'raw' => $response->json(),
            'details' => [
                'Status' => isset($data['status']) ? ucwords($data['status']) : 'Unknown',
                'SQ Type' => isset($data['sqType']) ? "{$data['sqType']}" : 'Unknown' ,
                'Address' => isset($data['address']) ? "{$data['address']}" : 'Unknown',
                'POI' => isset($data['poiName']) && isset($data['poiId']) ? ucwords($data['poiName']) . " (" . ucwords($data['poiId']) . ")" : 'Unknown',
                'Technology Type' => "{$tech['description']} ({$tech['type']})",
                'Class' => "{$service['classId']} - {$service['class']}",
            ]
        ];
        if ($tech['type'] === 'FTTP') {
                    $message['details']['New Development Charge'] = isset($data['newDevelopmentsCharge']['applies']) && $data['newDevelopmentsCharge']['applies'] === true ? 'Yes' : 'No';
                }
        $message['speeds'] = $speeds;
        $message['infrastructures'] = data_get($data, 'infrastructures');
        $message['installOptions'] = data_get($data, 'installOptions');
        $message['locationId'] = data_get($data, 'locationId');
        session()->flash('message', $message);
    }

    private function requestIsCentralDomain()
    {
        return in_array(request()->getHost(), config('tenancy.central_domains'));
    }
}
