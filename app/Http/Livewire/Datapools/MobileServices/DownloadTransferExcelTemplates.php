<?php

namespace App\Http\Livewire\Datapools\MobileServices;

use Livewire\Component;

class DownloadTransferExcelTemplates extends Component
{
    public function render()
    {
        return view('livewire.datapools.mobile-services.download-transfer-excel-templates');
    }

    public function download_transfer_services_template()
    {
        $file = public_path('Transfer_Services_Excel_Template.xlsx');

        return response()->download($file, 'Transfer_Services_Excel_Template.xlsx');
    }
}
