<?php

namespace App\Http\Livewire\Superloop;

use Filament\Forms;
use Livewire\Component;
use Illuminate\Support\Arr;
use Filament\Forms\Components;
use Filament\Forms\Components\Grid;
use Filament\Forms\Contracts\HasForms;
use Illuminate\Support\Facades\Redirect;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Notifications\Notification;
use Firebase\JWT\JWT;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use App\Services\AuthTokenService;


class LocationSearch extends Component implements HasForms
{
    use InteractsWithForms;

    public $sourceType = 'nbn';
    public $searchType = 'address';
    public $streetNumber;
    public $streetName;
    public $streetType;
    public $streetTypeSuffix;
    public $suburb;
    public $state;
    public $countryCode = 'AU';
    public $postCode;

    public $locIds = [];

    public $locId;

    protected $listeners = ['autocompleted'];
    private $api_url = "https://sso.superloop.com/auth/realms/superloop/protocol/openid-connect/token";
    private $clientId = "sl-360-buroserv";
    private $passphrase = "Bm@8T4mo";

    public function render()
    {
        return view('livewire.superloop.location-search');
    }

    protected function getForms(): array
    {
        return [
            'searchForm' => $this->makeForm()
                ->schema($this->getSearchFormSchema()),
            'locIdForm' => $this->makeForm()
                ->schema($this->getLocIdFormSchema()),
        ];
    }

    protected function getSearchFormSchema(): array
    {
        return [
            Grid::make()
                ->schema([
                    Components\Select::make('sourceType')->required()->columnSpan(6)
                        ->options([
                            'nbn' => 'NBN'
                        ])->default('nbn')
                        ->disablePlaceholderSelection()
                        ->disabled(),
                    Components\Hidden::make('searchType')->required()->columnSpan(6)
                       ->default('address'),
                    Components\TextInput::make('streetNumber')->columnSpan([
                        'default' => 6,
                        'lg' => 1,
                    ])->disabled(),
                    Components\TextInput::make('streetName')->required()->columnSpan(6)
                        ->hint('Start typing the address here to auto-complete.')
                        ->placeholder('Start typing here...')
                        ->label('Find your address')
                        ->autofocus(),
                    Components\TextInput::make('streetType')->columnSpan([
                        'default' => 6,
                        'lg' => 3,
                    ])->disabled(),
                    Components\TextInput::make('streetTypeSuffix')->columnSpan([
                        'default' => 6,
                        'lg' => 2,
                    ])->disabled(),
                    Components\TextInput::make('suburb')->required()->columnSpan([
                        'default' => 6,
                        'lg' => 5,
                    ])->disabled(),
                    Components\Select::make('state')->columnSpan([
                        'default' => 6,
                        'lg' => 3,
                    ])  ->disabled()
                        ->placeholder("Select a state")
                        ->required()
                        ->options([
                            'NSW' => 'New South Wales',
                            'QLD' => 'Queensland',
                            'NT' => 'Northern Territory',
                            'VIC' => 'Victoria',
                            'SA' => 'South Australia',
                            'TAS' => 'Tasmania',
                            'ACT' => 'Australian Capital Territory',
                            'WA' => 'Western Australia',
                        ]),
                    Components\Select::make('countryCode')
                        ->label('Country')
                        ->columnSpan([
                            'default' => 6,
                            'lg' => 2,
                        ])
                        ->options(['AU' => 'Australia'])
                        ->default('AU')
                        ->disablePlaceholderSelection()
                        ->disabled(),
                    Components\TextInput::make('postCode')->columnSpan([
                        'default' => 6,
                        'lg' => 2,
                    ])
                        ->numeric(),
                ])
                ->columns(12)
        ];
    }

    /**
     * Updates the livewire properties based on the autofilled values
     *
     * @param  array $address
     * @return void
     */
    public function autocompleted($address): void
    {
        $this->reset(['locIds']);
        foreach ($address as $attribute => $value) {
            $this->{$attribute} = $value;
        }
        
    }

    protected function getLocIdFormSchema(): array
    {
        return [
            Grid::make()
                ->schema([
                    Components\Select::make('locId')->columnSpan(12)
                        ->placeholder('Select a location from the list below')
                        ->options(function () {
                            return $this->locIds;
                        })->searchable(),
                ])
        ];
    }

    public function addressSearch(AuthTokenService $authService)
    {
        try {

            $this->reset(['locIds']);

            $state = $this->searchForm->getState();
            
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $authService->getToken()['access_token'],
                'X-API-VERSION' => '8',
                'Content-Type'  => 'application/json;charset=UTF-8',
            ])
            ->post('https://360-api.superloop.com/api/connect/location-searches/request', $state);
            if ($response->successful()) {
                $location = $response->header('Location');
                $requestID = $location ? basename($location) : null;
                $this->getLocationIdList($requestID, $authService);
            } else {
                Notification::make()
                    ->title('Error - Please wait a few minutes before you try again')
                    ->danger()
                    ->persistent()
                    ->send();
            }
        } catch (\Exception $e) {
            Notification::make()
                ->title('Error - Please wait a few minutes before you try again')
                ->danger()
                ->persistent()
                ->send();
        }
    }

    private function getLocationIdList($url, $authService)
    {
        try {
                if (empty($url)) {
                Notification::make()
                    ->title('Error - Connection Timeout')
                    ->danger()
                    ->persistent()
                    ->send();
            }
            else{

            $maxAttempts = 10;
            $attempt = 0;
            do {
                    $result = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $authService->getToken()['access_token'],
                        'X-API-VERSION' => '5',
                        'Content-Type'  => 'application/json',
                    ])->get(
                        'https://360-api.superloop.com/api/connect/location-searches/requests/' . $url
                    );
                    if ($result->status() == 200) {

                        $data = $result->json() ?? [];

                        if (is_array($data)) {
                            $locIds = Arr::pluck($data, 'description', 'id');
                            $this->locIds = Arr::sort($locIds);
                        }

                        return;
                    }

                    sleep(2);
                    $attempt++;

                } while ($result->status() == 202 && $attempt < $maxAttempts);

                Notification::make()
                    ->title('Search timeout. Please try again.')
                    ->danger()
                    ->persistent()
                    ->send();
            }
        } catch (\Exception $e) {
            Notification::make()
                    ->title('Error - Please wait a few minutes before you try again')
                    ->danger()
                    ->persistent()
                    ->send();
        }
    }

    public function selectLocation()
    {
        Redirect::route('sq.qualify', ['locId' => $this->locId]);
    }

    public function resetForm()
    {
        $this->reset();
    }

}
