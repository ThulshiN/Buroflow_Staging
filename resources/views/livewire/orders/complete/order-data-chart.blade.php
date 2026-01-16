<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<!-- Include Bootstrap Toggle CSS -->
<?php

//Comment start on 2025-10-10
// function formatBytes($bytes, $precision = 2) {
//     //$units = ['GB', 'TB'];

//     //$bytes = max($bytes, 0);
//    // $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
//     //$pow = min($pow, count($units) - 1);

//     //$bytes /= (1 << (10 * $pow));

//     //return round($bytes, $precision) . ' ' . $units[$pow];

//     //$scientificNotation = "1.1906048E8"; //credit value
//     if($bytes != null && $bytes != 0.0 )
//     {
//         $remainingData = $bytes;
//         $i = floor(log($remainingData) / log(1024));
//         $sizes = array('B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB');
//         $j=sprintf('%.02F', $remainingData / pow(1024, $i)) * 1 .' '. $sizes[$i];
//         //echo $j;
//         //return round($bytes, $precision) . ' ' . $sizes[$j];

//     }
//     else {
//         $j = 0;
//     }
//     return $j;

// } 

//Comment end on 2025-10-10

function formatBytes($bytes, $precision = 2) {
    // Convert input to float (handles scientific notation and strings)
    $bytes = floatval($bytes);

    // Handle null, zero, or non-numeric values
    if (!is_finite($bytes) || $bytes == 0) {
        return '0 B';
    }

    // Use absolute value to determine the unit (so negative values work too)
    $absBytes = abs($bytes);
    $sizes = array('B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB');

    // Determine which unit to use
    $i = floor(log($absBytes, 1024));

    // Convert to the chosen unit, keeping the sign of the original number
    $value = $bytes / pow(1024, $i);

    // Format the number with the given precision
    $formatted = sprintf("%.{$precision}f", $value) . ' ' . $sizes[$i];

    return $formatted;
}

$service = $order->getService($order->order_id);
$total = $service->data_quota;
$remaining = $service->data_remaining;
$used = $service->data_used;

$formattedTotal = formatBytes($total);
$formattedUsed = formatBytes($used);
$formattedRemaining = formatBytes($remaining);

$labels = ['Used', 'Remaining'];
$data = [$used, $remaining];
?>
<style>
    .card {
        background-color: #fff;
        border: 1px solid rgba(0, 0, 0, 0.125);
        border-radius: 0.25rem;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    }

    .card-body {
        padding: 1.25rem;
    }

    .table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 1rem;
    }

    .table th,
    .table td {
        padding: 0.75rem;
        text-align: left;
        border: 1px solid #dee2e6;
    }

    .table th {
        background-color: #f8f9fa;
    }

    #myChart {
        display: block;
        margin: 0 auto;
        max-width: 100%;
    }
</style>
<div>
    <div class="card">
        <div class="card-body">
            <canvas id="myChart" width="400" height="400"></canvas><br><br>
            <table class="table table-bordered">
                <tbody>
                    <tr>
                        <th>Total Allowance</th>
                        <td><?= $formattedTotal ?></td>
                    </tr>
                    <tr>
                        <th>Used</th>
                        <td><?= $formattedUsed ?></td>
                    </tr>
                    <tr>
                        <th>Remaining</th>
                        <td><?= $formattedRemaining ?></td>
                    </tr>
                    <tr>
                        <th>Expiry Date</th>
                        <td><?= \Carbon\Carbon::parse($service->data_expire_date)->format('d-m-Y') ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="{{ asset('node_modules/chart.js/dist/chart.min.js') }}"></script>

<script>
    var ctx = document.getElementById('myChart').getContext('2d');
    var myChart = new Chart(ctx, {
        type: 'pie',
        data: {
            labels: {!! json_encode($labels) !!},
            datasets: [{
                data: {!! json_encode($data) !!},
                backgroundColor: [
                    'rgb(0, 174, 157)',
                    'rgb(38, 34, 98)',
                    'rgba(255, 206, 86, 0.7)',
                    'rgba(75, 192, 192, 0.7)',
                    'rgba(153, 102, 255, 0.7)',
                ],
                borderColor: 'rgba(0, 0, 0, 1)',
                borderWidth: 1
            }]
        }
    });
</script>
