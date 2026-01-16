<!DOCTYPE html>
<html lang="en">
<body>
    <div class="container">
        <h2>Welcome to your new eSIM service {{ $mobileNumber }}</h2>
        <p>Here's how to get started:</p>
        
        <ol>
            <li>
                <strong>Scan the QR code below to activate your eSIM</strong><br>
                <img src="{!! $message->embedData($qrCode, 'QrCode.png', 'image/png') !!}"  style="height: 100px; width: 100px;">
            </li>
            <li>
                <strong>Follow the onscreen instructions on your mobile device</strong><br>
                For iPhone:<br>
                - Tap Add Mobile Data Plan.<br>
                - Once completed, you should be able to see it added on the device.<br>
                <br>
                For Android:<br>
                - Once QR code is scanned, the device will check the SIM information.<br>
                - Click 'Add' and the device should start to download and install the eSIM profile.
            </li>
            <br>
            <li>
                <strong>Check service</strong><br>
                Once the plan has been activated, make a call on your device to check its connectivity. If you can't make a call, contact your service provider.
            </li>
        </ol>
    </div>
</body>
</html>
