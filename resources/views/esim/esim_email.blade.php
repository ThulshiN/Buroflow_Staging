<!DOCTYPE html>
<html lang="en">
<body>
    <p>Dear Customer,</p>

    <p>Order No. <strong>{{ $order->order_id }}</strong></p>

    <p>Thank you for choosing {{ $reseller_short_name }} as your mobile service provider. Please follow these steps to set up your new service.</p>

    <h2>STEP 1: ACTIVATE YOUR SIM</h2>
    
    @if($tenant_id != "admin2")
        <p>To activate your new SIM, scan the QR code or head to <a href="https://{{ $tenant_id }}.simactivate.com.au">https://{{ $tenant_id }}.simactivate.com.au</a></p>
    @else
        <p>To activate your new SIM, scan the QR code or head to <a href="https://buroserv.simactivate.com.au">https://buroserv.simactivate.com.au</a></p>
    @endif
    <img src="{!! $message->embedData($qrCode, 'QrCode.png', 'image/png') !!}" style="height: 70; width: 70;">
    
    <p>Enter the order number: <strong>{{ $order->order_id }}</strong></p>
    
    <h3>Keeping your Existing Number?</h3>
    <p>We’ll verify your identity by sending a passcode to your phone. Leave your current SIM in place until your service is disconnected.</p>

    <h3>Getting a New Number?</h3>
    <p>Pick a new number from the selection provided.</p>

    <h2>STEP 2: RECEIVE YOUR eSIM</h2>
    <p>As soon as you have completed the activation process, you will be emailed with a QR code for your eSIM. Follow the instructions in the email to load the eSIM into your phone.</p>
    <p>If you are keeping your old number, your new service will be activated as soon as your old service is disconnected. For a new number, it can take up to 15 minutes to be connected.</p>

    @if($reseller_short_name == "Aussie Comm")
        <p>Need any assistance? Please contact {{ $reseller_short_name }} support on <strong>1300 010 011</strong>.</p>
    @elseif($reseller_short_name == "Buroserv")
        <p>Need any assistance? Please contact {{ $reseller_short_name }} support on <strong>1300 287 699</strong>.</p>
    @elseif($reseller_short_name == "Utelecom")
        <p>Need any assistance? Please contact {{ $reseller_short_name }} support on <strong>1300 008 835</strong>.</p>
    @elseif($reseller_short_name == "Tridigital")
        <p>Need any assistance? Please contact {{ $reseller_short_name }} support on <strong>0438 266 723</strong>.</p>
     @elseif($reseller_short_name == "Bigtel")
        <p>Need any assistance? Please contact {{ $reseller_short_name }} support on <strong>1300 870 740</strong>.</p>
    @elseif($reseller_short_name == "Nac Digital")
        <p>Need any assistance? Please contact {{ $reseller_short_name }} support on <strong>0433 982 504</strong>.</p>
    @endif
    
    <p>Regards,<br>
    {{ $reseller_short_name }} Customer Service</p>
</body>
</html>
