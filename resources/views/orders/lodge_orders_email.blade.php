<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders Held in Lodged Status Report</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
    <h2 style="color: #2c3e50;">Orders Held in Lodged Status Report</h2>

    <p>Hello,</p>

    <p>Please find the attached report for orders currently held in the "Lodged" status and delayed in processing today.</p>

    <p>Summary of today's delayed lodge orders:</p>

    <ul>
        <li><strong>Date:</strong> {{ \Carbon\Carbon::now()->toFormattedDateString() }}</li>
        <li><strong>Total Orders:</strong> {{ $totalOrders ?? 'N/A' }}</li>
    </ul>

    <p>For more details, please refer to the attached CSV file.</p>

    <p>Best regards,</p>
    <p><strong>Buroflow Support</strong></p>
</body>
</html>
