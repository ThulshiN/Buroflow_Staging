<?php

namespace App\Http\Livewire\Datapools\MobileServices;

use Livewire\Component;

class DownloadAddExcelTemplates extends Component
{
    public function render()
    {
        return view('livewire.datapools.mobile-services.download-add-excel-templates');
    }

    public function download_add_services_template()
    {
        $file = public_path('Add_Services_Excel_Template.xlsx');

        return response()->download($file, 'Add_Services_Excel_Template.xlsx');
    }

    public function download_add_services_with_option_template()
    {
        $file = public_path('Add_Services_Excel_With_WS_Package_Options.xlsx');

        return response()->download($file, 'Add_Services_Excel_With_WS_Package_Options.xlsx');
    }
}
