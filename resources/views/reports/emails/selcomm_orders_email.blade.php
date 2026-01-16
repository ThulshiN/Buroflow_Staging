<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Selcomm Activity History Today</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">

    <p>Hello,</p>

    <p>Please find the attached report for 'Selcomm Activity History' today.</p>

    <ul>
        <li><strong>Date:</strong> {{ \Carbon\Carbon::now()->toFormattedDateString() }}</li>
        <li><strong>Total Activities:</strong> {{ $totalOrders ?? 'N/A' }}</li>
    </ul>

    <p>Best regards,</p>
    <p><strong>Buroflow Support</strong></p>
</body>
</html>
