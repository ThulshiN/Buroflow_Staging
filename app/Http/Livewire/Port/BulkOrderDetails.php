<?php
namespace App\Http\Livewire\Port;
use Livewire\Component;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
//use Illuminate\Database\Eloquent\Relations\Relation;
use App\Models\ReportFile;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Actions\Action;
use Illuminate\Support\Facades\Storage;


class BulkOrderDetails extends Component implements HasTable
{
    use InteractsWithTable;

    protected $queryString = [
        'tableFilters',
        'tableSortColumn',
        'tableSortDirection',
        'tableSearchQuery' => ['except' => ''],
    ];
    protected function getTableQuery(): Builder
    {
        return ReportFile::query()
        ->where(function ($query) {
		    $query->where('file_name', 'like', 'Bulk_Upload_Status_Report%')->orWhere('file_name', 'like', 'Created_Orders_%')->orWhere('file_name', 'like', 'Create_Orders_Error_Report_%')->orWhere('file_name', 'like', 'Activation_Report_%');
			});

    }

    public function getTableRecordKey($record): string
    {
        //dd($record);
        return (string) $record->getKey();
    }


    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('file_name')
                ->label('File Name')
                ->extraAttributes(['class' => 'p-px text-sm'])
        		->searchable()
                ->sortable(),

            TextColumn::make('added_date')
                ->label('Added Date')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(),
        ];
    }

    protected function getTableActions(): array
    {
        return [
          Action::make('Download')
                ->label('Download')
                ->action(fn ($record) => $this->downloadExcel($record->id))
                ->icon('gmdi-download'),
        ];
    }

    public function downloadExcel($id)
    {
        $reportFile = ReportFile::findOrFail($id);
        $filePath = 'public/' . $reportFile->file_unique_id;

        if (!Storage::exists($filePath)) {
            $this->dispatchBrowserEvent('alert', ['type' => 'error', 'message' => 'File not found.']);
            return;
        }

        return Storage::download($filePath, $reportFile->file_name);
    }

    public function render()
    {
        return view('livewire.port.bulk-order-details');
    }
}
