<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Octane Orders Today</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">

    <p>Hello,</p>

    <p>
        Please find attached the report containing the Octane orders that are still pending and have not been completed today.
    </p>

    <p>
        We are sharing these details for your review. Please check with Octane and take any necessary action required to progress these orders.
    </p>

    <p>
        If no action is required, please ignore this report.
    </p>

    <ul>
        <li><strong>Date:</strong> {{ \Carbon\Carbon::now()->toFormattedDateString() }}</li>
        <li><strong>Total Pending Orders:</strong> {{ $totalOrders ?? 'N/A' }}</li>
    </ul>

    <p>Best regards,</p>
    <p><strong>Buroflow Support</strong></p>

</body>
</html>