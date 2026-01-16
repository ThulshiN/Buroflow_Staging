<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Order Rejection Notification</title>
</head>
<body>
    <p>Dear {{ $reject_order->name }},</p>

    <p>Mobile Number Port Failure – your porting request failed for order number {{ $reject_order->order_id }}. Please check the account number or date of birth associated with your current service and try activating again.</p>
    
    <p>Reason for rejection: {{ $reject_reason }}</p>

    <p>If you need any assistance, please call us on {{ $reject_order->reseller_tel_no }}</p>

    <p>Best regards,</p>
    <p>{{ $reject_order->reseller_name }}</p>
</body>
</html>
