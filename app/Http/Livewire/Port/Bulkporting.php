<?php

namespace App\Http\Livewire\Port;

use Livewire\Component;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms;
use Filament\Forms\Components;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use App\Imports\OrdersImport;
use App\Imports\PortOrdersImport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\File;
use Filament\Notifications\Notification;


class Bulkporting extends Component implements HasForms
{

    use InteractsWithForms;
    public $bulk_actions;
    public $action = 'Download';
    public $file;

    public function getFormSchema():array{
        return [
            Wizard::make([
                Wizard\Step::make('Bulk Actions')
                    ->icon('gmdi-dataset-o')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('bulk_actions')
                            ->label('Action Type')
                            ->options(['bulk_port' => 'Bulk Port Initiation','bulk_orders'=> 'Bulk Orders'])
                            ->required()
                            ->autofocus()
                            ->reactive()
                            ->columnSpan(1),
                        Forms\Components\Radio::make('action')
                            ->label('Select Option')
                            ->options(['Download' => 'Download Template','Upload Data'=> 'Upload Data'])
                            ->reactive()
                            ->required(),
                        Forms\Components\FileUpload::make('file')
                            ->label('Upload CSV/Excel File')
                            ->acceptedFileTypes([
                                'application/vnd.ms-excel',
                                'application/ms-excel',
                                'application/msexcel',
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'text/csv',
                                'text/plain',
                                'application/csv',
                                'excel/*'
                            ])
                            ->reactive()
                            ->required()
                            ->columnSpan(1)
                            ->visible(fn($get) => $get('action') !== 'Download'),
                    ])
            ])
        ];
    }

    public function downloadTemplate()
    {
        $filePath = 'public/Bulk_Port_Template.xlsx';

        if (!Storage::exists($filePath)) {
            $this->dispatchBrowserEvent('alert', ['type' => 'error', 'message' => 'File not found.']);
            return;
        }

        return Storage::download($filePath, 'Bulk_Port_Template.xlsx');
    }

    public function submit()
	{
    // Disable the submit button to prevent double submission
    $this->dispatchBrowserEvent('disable-submit-button');

    $data = $this->form->getState();

    if ($data['file']) {
        $filePath = storage_path('app/public/' . $data['file']);

        if (!file_exists($filePath)) {

            return redirect()->route('bulkporting');
        }

        try {
            if ($data['bulk_actions'] == 'bulk_orders') {
                $ordersImport = new OrdersImport();
                Excel::import($ordersImport, $filePath);
            } elseif ($data['bulk_actions'] == 'bulk_port') {
                $portOrdersImport = new PortOrdersImport();
                Excel::import($portOrdersImport, $filePath);
            }

            unlink($filePath);

            Notification::make()
                ->title('Success')
                ->body('Success: Report Submitted')
                ->success()
                ->send();

        } catch (\Exception $e) {
            Notification::make()
                ->title('Error')
                ->body('Error during import: ' . $e->getMessage())
                ->danger()
                ->send();
        }

        return redirect()->route('bulkporting');
    }
}

    public function render()
    {

        return view('livewire.port.bulkporting', [
            'action' => $this->action
        ]);
    }

}