<?php

namespace App\Http\Livewire\Customers;

use App\Models\Customer;
use App\Models\User;
use App\Models\VirtualCustomer;
use Filament\Tables;
use Filament\Tables\Actions\LinkAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\MultiSelectFilter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use DB;
use App\Models\Tenant;
use Filament\Notifications\Notification;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Actions\Action;
use Filament\Tables\Actions\BulkAction;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Forms\Components;
use Filament\Forms;
use GuzzleHttp\Client;
use Livewire\WithPagination;
use Illuminate\Support\Collection;

class ListCustomers extends Component implements Tables\Contracts\HasTable
{

    use Tables\Concerns\InteractsWithTable;

    protected $queryString = [
        'tableFilters',
        'tableSortColumn',
        'tableSortDirection',
        'tableSearchQuery' => ['except' => ''],
    ];
    // use WithPagination;

    public $data;

    protected function getTableQuery(): Builder
    {

        // dd($customers = Customer::with('customercontactinfos')->orderBy('id', 'desc'));
        $user = User::find(auth()->user()->id);
        // $customers = $this->loadSellcommUsers('400');
        // return collect($customers)->map(function ($item) {
        //     $model = new VirtualCustomer();
        //     $model->forceFill($item);  // Simulate filling attributes
        //     return $model;
        // });
        // $this->data = collect($customers)->map(function ($customer, $index) {
        //     return [
        //         'id' => $index + 1, // Assuming you want to generate a simple incremental ID
        //         'name' => $customer['AccountDetails']['Name'],
        //         'contactCode' => $customer['AccountData']['ContactCode']
        //     ];
        // });


        // dd($this->data);
        if(tenant()->id == "admin2"){
            $customers = Customer::with('customercontactinfos')->orderBy('id', 'desc');
        }else{

            $customers = Customer::where('reseller_id',1)->with('customercontactinfos')->orderBy('id', 'desc');

        }

        return $customers;
    }

    public function selcommAutoComplete($access_token,$search_keyword){
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$access_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {
            $body = '"'.env('BU_ACCOUNT_PASSWORD').'"';


                $r = $client->request('GET', 'https://api.selcomm.com/Accounts/AutoComplete?SearchString='.$search_keyword.'&SkipRecords=0&TakeRecords=1&api-version=1.0');
                $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                // dd($array);
                $res= [
                    'success'=>1,
                    'body'=>$array
                ];
                return $res;
        } catch (\Exception $e) {
            $res =[
                'success'=>0,
                'body'=>'refresh token error'
            ];
            return $res;
        }
    }


    public function getCustomerFromSelcomm($account_id,$access_token){
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$access_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {


                $r = $client->request('GET', 'https://api.selcomm.com/Accounts/Basic/AccountCode/'.$account_id.'?api-version=1.0');
                $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                // dd($array);
                $res= [
                    'success'=>1,
                    'body'=>$array
                ];
                return $res;
        } catch (\Exception $e) {
            $res =[
                'success'=>0,
                'body'=>'refresh token error'
            ];
            return $res;
        }
    }

    public function selcommBURefreshToken(){
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Basic '.env('BU_BASIC_AUTH')
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {
            $body = '"'.env('BU_ACCOUNT_PASSWORD').'"';


            $r = $client->request('POST', 'https://api.selcomm.com/authentication/Buroserv/SelcommUser/'.env('BU_ACCOUNT_NAME').'/Token/Refresh?api-version=3.1', [
                    'body' => $body
                ]);
                $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                $res= [
                    'success'=>1,
                    'body'=>$array['credentials']
                ];
                return $res;
        } catch (\Exception $e) {
            $res =[
                'success'=>0,
                'body'=>'refresh token error'
            ];
            return $res;
        }

    }

    public function selcommBUAccessToken($refresh_token){
        // dd($refresh_token);
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$refresh_token
        ];
        $client = new Client(
            [
                'headers' => $headers
            ]
        );
        try {


            $r = $client->request('POST', 'https://api.selcomm.com/authentication/SelcommUser/Token/Access?api-version=3.1');
                $response = $r->getBody()->getContents();
                $array = json_decode($response, true);
                $res= [
                    'success'=>1,
                    'body'=>$array['credentials']
                ];
                return $res;
        } catch (\Exception $e) {
            $res =[
                'success'=>0,
                'body'=>'access token error'
            ];
            return $res;
        }
    }


    public function loadSellcommUsers($search_keyword){
        $customers = [];

        $refresh_token_response = $this->selcommBURefreshToken();
        if($refresh_token_response['success'] == 1)
        {
            $access_token_response = $this->selcommBUAccessToken($refresh_token_response['body']);
            if($access_token_response['success'] == 1)
            {
                $completeResponse = $this->selcommAutoComplete($access_token_response['body'],$search_keyword);
                if($completeResponse['body'] != null && $completeResponse['success'] == 1){
                    $accounts = $completeResponse['body'];
                    for($i=0;$i< count($accounts); $i++){
                        // dd($accounts[$i]);

                        $customer_details = $this->getCustomerFromSelcomm($accounts[$i]['ContactCode'],$access_token_response['body']);
                        $customers[$i]['AccountData'] = $accounts[$i];
                        $customers[$i]['AccountDetails'] = $customer_details['body'];
                    }
                    return $customers;
                }else{
                    return $customers;
                }


                // THIS IS FOR LATER USE TRYING TO INCREASE PERFORMACE WITH USING BU TOKEN ALREADY GENERATED.
                // BECAUSE IN HERE USING REFRESH TOKEN TO GENERATE NEW ACCESS TOKEN

                // $refresh_token = $this->selcommBURefreshToken();
                // if($refresh_token['body'] != null){
                //     $access_token = $this->selcommBUAccessToken($refresh_token['body']);
                //     if($access_token['body'] != null){
                //         $completeResponse = $this->selcommAutoComplete($access_token['body'],$search_keyword);
                //         $accounts = $completeResponse['body'];
                //         $account_codes = [];
                //         for($i=0;$i< count($accounts); $i++){
                //             // dd($accounts[$i]);
                //             $account_codes[$accounts[$i]['ContactCode']] = $accounts[$i]['ContactCode']."-".$accounts[$i]['Name'];
                //         }
                //         return $account_codes;
                //     }else{
                //         return [];
                //     }

                // }else{
                //     return [];
                // }



                // return Customer::where('disable_account',0)->with('customercontactinfos')->pluck('customer_code', 'id');
                // ->mapWithKeys(function ($customer) {
                //     if($customer->customercontactinfos !== null && $customer->customercontactinfos->first_name !== null){
                //         return [$customer->id => $customer->customer_code . ' - ' . $customer->customercontactinfos->first_name.' '.$customer->customercontactinfos->last_name];

                //     }else {
                //         return [$customer->id => $customer->customer_code ];
                //     }
                // })
            }
        }

    }

    // public function


    // public function getTableRecordKey(Customer $record): string
    // {
    //     return uniqid();
    // }

    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('customer_code')->label('Customer Code')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                // ->getStateUsing(fn($record) => $record['AccountData']['ContacCode'])
                ->searchable(),
            TextColumn::make('customercontactinfos.display_name')->label('Customer Name')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                // ->getStateUsing(fn($record) => $record['AccountDetails']['ContacCode'])
                ->searchable(),
            BadgeColumn::make('disable_account')
                ->label('Status')
                ->color(fn (string $state): string => match ($state) {
                    '0' => 'success',
                    '1' => 'danger',
                })
                ->enum([
                    '0' => 'Active',
                    '1' => 'Diactivate',
                ])
                ->searchable(),
            TextColumn::make('email')->label('Email')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(),
            TextColumn::make('created_at')->label('Created')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->dateTime('D jS M H:i:s')->sortable(),

        ];
    }

    protected function getTableFilters(): array
    {
        return [
            // MultiSelectFilter::make('currentTeam')->relationship('currentTeam', 'name'),
        ];
    }

    // public function getTableRecordKey(Customer $record): string
    // {
    //     return '';
    // }

    protected function getTableActions(): array
    {
        return [
            // Action::make('edit')
            //     ->icon('heroicon-s-pencil')
            //     ->iconButton()
            //     ->color('primary')
            //     ->url(fn (Customer $record): string => route('customers.edit', $record)),
            // Action::make('data useage')
            //     ->iconButton()
            //     ->color('warning')
            //     ->icon('carbon-view')
            //     ->url(fn (Customer $record): string => route('customers.show', $record)),
            // Action::make('delete')
            //     ->iconButton()
            //     ->color('danger')
            //     ->icon('heroicon-o-trash')
            //     ->action(fn () => $this->record->delete())
            //     ->requiresConfirmation()
            Tables\Actions\ActionGroup::make([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('Edit')
                ->color('primary')
                ->icon('gmdi-edit')
                ->url(fn (Customer $record): string => route('customers.edit', $record)),
                // ->openUrlInNewTab(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\Action::make('Enable/Disable Account')
                    ->action(function (Customer $record, array $data): void {
                        $record->disable_account = $this->checkToggleData($data['disable_account']);
                        $record->save();
                    })
                    ->form([
                        Forms\Components\Toggle::make('disable_account')->inline(true)->default(false),
                    ])
                    ->requiresConfirmation()
                    ->color('success')
                    ->icon('heroicon-o-check')
            ]),
        ];
    }

    private function checkToggleData($value){
        if($value == null){
            return 0;
        }
        return 1;
    }

    public function render()
    {
        return view('livewire.customers.list-table');
    }

}
