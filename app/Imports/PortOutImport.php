<?php

namespace App\Imports;

use App\Models\PortOut;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Carbon\Carbon;

class PortOutImport implements ToModel, WithHeadingRow
{
	protected $userName;

    /**
     * Accept the authenticated user's name at construction time.
     */
    public function __construct($userName)
    {
        $this->userName = $userName;
    }
    /**
     * @return int
     */
    public function headingRow(): int
    {
        return 3; // Skip the first two rows (header rows) and start from the third row.
    }

    /**
     * @param array $row
     *
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    public function model(array $row)
    {

        $disconnectedDate = empty($row['disconnected_date']) 
        ? null 
        : (is_numeric($row['disconnected_date'])
            ? Date::excelToDateTimeObject($row['disconnected_date'])->format('Y-m-d')
            : Carbon::createFromFormat('d/m/Y H:i', $row['disconnected_date'])->format('Y-m-d'));

        // $existingRecord = PortOut::where('service_number', $row['service_number'])->first();

    		return new PortOut([
                'service_number' => $row['service_number'],
                'order_id' => $row['order_id'],
                'status' => 'pending',
            	'user' =>  $this->userName,
                'disconnected_date' => $disconnectedDate,
            ]);
//         if (!$existingRecord) {
//             return new PortOut([
//                 'service_number' => $row['service_number'],
//                 'order_id' => $row['order_id'],
//                 'status' => 'pending',
//                 'disconnected_date' => $disconnectedDate,
//             ]);
//         }

//         return null;

    }

    public function batchSize(): int
    {
        return 1000;
    }
}
