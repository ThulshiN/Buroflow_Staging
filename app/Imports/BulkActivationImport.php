<?php

namespace App\Imports;

use App\Models\Order;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class BulkActivationImport implements ToModel, WithHeadingRow
{
    public function headingRow(): int
    {
        return 1;
    }
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        
        $order = Order::where('order_id', $row['order_id'])->first(); 
        
        if ($order) {
            $order->sim_card_code = $row['sim_number'] ?? null;  
            $order->sim_activation = 'pending';  
            $order->save();  
        }

        return null; 
    }
}
