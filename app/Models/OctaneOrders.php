<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OctaneOrders extends Model
{
    use HasFactory;
}

// $metadata = [
//     "new_simcard_id" => $data['simcard_id'],
//     "mobile_number" => $record->mobile_number,
//     "old_simcard_id" => $record->simcard_id,
// ];
// // Convert array to JSON
// $json = json_encode($metadata);


// $base64MetaData = base64_encode($json);
// $octane_order = new OctaneOrders();
// $octane_order->service_id = $record->id;
// $octane_order->octane_order_id = $element->orderId;
// $octane_order->action_type = 'service-sim-change';
// $octane_order->status = 'pending';
// $octane_order->attempt = 0;
// $octane_order->metadata = $base64MetaData;
// $octane_order->save();
