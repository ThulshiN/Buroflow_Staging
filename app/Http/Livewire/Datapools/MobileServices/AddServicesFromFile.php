<?php

namespace App\Http\Livewire\Datapools\MobileServices;

use App\Imports\AddOrTransferServicesImport;
use GuzzleHttp\Psr7\Request;
use Illuminate\Support\Facades\Redirect;
use Livewire\Component;
use Filament\Forms\Components\Section;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;
use Filament\Notifications\Notification;
use throwable;
use App\Models\DataPool;
use Illuminate\Support\Facades\File;

class AddServicesFromFile extends Component implements HasForms
{
    use InteractsWithForms;
    use WithFileUploads;


    public $file;

    public $tenant_id;

    public $datapool_id;
    public $datapool;

    public function mount($datapool_id): void
    {
        if (tenant()) {
            $this->tenant_id = tenant()->id;
        }

        $this->datapool_id = $datapool_id;
        $this->datapool    = DataPool::find($datapool_id);
    }

    protected function getFormSchema(): array
    {
        return [
            Section::make('Upload Mobile Services Excel')
                // ->color("primary")
                //->icon('ri-upload-cloud-line')
                ->description('upload your mobile services to be added excel sheet here')
                ->schema([
                    Forms\Components\FileUpload::make('file')
                                    ->label('File')
                                    ->acceptedFileTypes(['application/vnd.ms-excel','application/ms-excel','application/msexcel','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','excel/*'])
                                    ->disableLabel(),
            ])

        ];
    }

    public function render()
    {
        return view('livewire.datapools.mobile-services.add-services-from-file');
    }


    public function submit()
    {
        // try
        // {
            $state = $this->form->getState();
            $file_path = storage_path('app/public/'.$state['file']);

            $response = Excel::import(new AddOrTransferServicesImport("ADD",$this->datapool_id), $file_path);

            if(file_exists($file_path)){
                File::delete($file_path);
            }
            // if($response != null)
            // {
            //     Notification::make()
            //     ->title('Add Services Request Has Been Sent Successfully')
            //     ->success()
            //     ->body('It will take around 15 minutes to add services into the pool completely.')
            //     ->actions([
            //         \Filament\Notifications\Actions\Action::make('Ok')
            //             ->button()
            //             ->url(route('datapools.show',$this->datapool_id), shouldOpenInNewTab: false)
            //         ])
            //     ->persistent()
            //     ->send();
            // }
            // else
            // {
            //     Notification::make()
            //     ->title('Error Occurred While Adding Services')
            //     ->danger()
            //     ->body('Please re-check your excel file content')
            //     ->actions([
            //         \Filament\Notifications\Actions\Action::make('Ok')
            //             ->button()
            //             ->url(route('datapools.manage.add.fromFile',$this->datapool_id), shouldOpenInNewTab: false)
            //         ])
            //     ->persistent()
            //     ->send();
            // }

        // }
        // catch(Throwable $e)
        // {
        //     Notification::make()
        //     ->title('Error Occurred While Adding Services')
        //     ->danger()
        //     ->body('Please re-check your excel file content')
        //     ->actions([
        //         \Filament\Notifications\Actions\Action::make('Ok')
        //             ->button()
        //             ->url(route('datapools.manage.add.fromFile',$this->datapool_id), shouldOpenInNewTab: false)
        //         ])
        //     ->persistent()
        //     ->send();
        // }

    }

    // private function checkToggleData($value){
    //     if($value == null){
    //         return 0;
    //     }
    //     return 1;
    // }

    // protected function getSavedNotification(): ?Notification
    // {
    //     return Notification::make()
    //         ->success()
    //         ->title('User updated')
    //         ->body('The user has been saved successfully.');
    // }

}
