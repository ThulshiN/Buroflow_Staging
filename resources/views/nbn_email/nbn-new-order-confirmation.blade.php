<!DOCTYPE html>
<html lang="en">
<head>
    <style>
        /* Email Template Styles - Common CSS for all NBN email templates */

        /* Reset and Base Styles */
        body {
            margin: 0;
            padding: 0;
            font-family: Arial, Helvetica, sans-serif;
            background-color: #f4f4f4;
        }

        /* Main Container */
        .main-container {
            background-color: #f4f4f4;
            width: 100%;
            margin: 0 auto;
        }

        .center-cell {
            padding: 20px 0;
            text-align: center;
            vertical-align: top;
        }

        /* Email Content Table */
        .email-content {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin: 0 auto;
        }

        /* Header */
        .header {
            padding: 30px 40px 20px 40px;
            text-align: center;
            background: linear-gradient(135deg, #0052a3 0%, #0066cc 50%, #0078e6 100%);
        }

        .logo {
            max-width: 200px;
            height: auto;
            display: block;
            margin: 0 auto;
        }

        /* Main Content */
        .main-content {
            padding: 30px 40px;
        }

        /* Typography */
        h2 {
            font-size: 18px;
            color: #000000;
            margin: 0 0 25px 0;
            line-height: 1.3;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            text-align: center;
        }

        p {
            font-size: 15px;
            color: #000000;
            margin: 0 0 18px 0;
            line-height: 1.5;
        }

        p:last-child {
            margin: 0;
        }

        .closing {
            margin: 0 0 25px 0;
        }

        /* Links */
        a {
            color: #0066cc;
            text-decoration: underline;
            font-weight: 600;
        }

        strong {
            font-weight: 600;
        }

        /* Details Grid */
        .details-grid {
            margin: 25px 0;
            text-align: center;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 25px;
            border-radius: 12px;
            border: 1px solid #dee2e6;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        .details-content {
            display: inline-block;
            text-align: left;
        }

        .detail-item {
            font-size: 15px;
            color: #212529;
            margin: 0 0 12px 0;
            line-height: 1.6;
            padding: 8px 0;
            border-bottom: 1px solid #e9ecef;
        }

        .detail-item:last-child {
            margin: 0;
            border-bottom: none;
        }

        .detail-label {
            font-weight: 600;
            color: #000000;
            min-width: 140px;
            display: inline-block;
        }

        .detail-value {
            color: #495057;
        }

        .detail-item.truncate {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Footer */
        .footer {
            background-color: #f8f9fa;
            padding: 20px 40px;
            border-bottom-left-radius: 8px;
            border-bottom-right-radius: 8px;
        }

        .footer p {
            font-size: 14px;
            color: #666666;
            margin: 0;
            line-height: 1.4;
            text-align: center;
        }

        /* Button */
        .button-container {
            margin: 25px auto;
            width: auto;
        }

        .button {
            background: linear-gradient(135deg, #0052a3 0%, #0066cc 50%, #0078e6 100%);
            border-radius: 6px;
            text-align: center;
        }

        .button a {
            display: inline-block;
            padding: 14px 35px;
            color: #ffffff;
            text-decoration: none;
            font-size: 15px;
            font-weight: 600;
            border-radius: 6px;
        }

        /* Error specific styles */
        .error-border {
            border-bottom: 1px solid #f5c6cb !important;
        }

        /* Separator */
        .separator {
            margin: 25px 0;
            text-align: center;
        }

        .separator-line {
            display: inline-block;
            width: 80%;
            height: 1px;
            background: linear-gradient(90deg, transparent, #0066cc, transparent);
        }

        /* Specific styles for error messages */
        p.error-message {
            font-weight: normal;
        }

	</style>
</head>
<body>

    <!-- Main Container -->
    <table width="100%" border="0" cellspacing="0" cellpadding="0" class="main-container">
        <tr>
            <td align="center" class="center-cell">
                
                <!-- Email Content Table -->
                <table width="600" border="0" cellspacing="0" cellpadding="0" class="email-content">
                    
                    <!-- Header with Logo -->
                    <tr>
                        <td class="header">
                            <img src="{{ $message->embed(public_path('images/Buro-logo.png')) }}" alt="Buroserv Logo" class="logo" >
                        </td>
                    </tr>
                    
                    <!-- Main Content -->
                    <tr>
                        <td class="main-content">
                            
                            <!-- Subject Header -->
                            <h2>{{$order->reference}} - NBN Order Confirmation</h2>
                            
                            <!-- Greeting -->
                            <p>Dear Customer,</p>
                            
                            <!-- Main Message -->
                            <p>
                                Thank you for your NBN order.
                                @if($order->order_type === 'Transfer Order')
                                    Your requested transfer date is {{ $order->schedule_date }} AEST.
                                @elseif($order->order_type === 'New Order')
                                    Your requested order date is {{ $order->schedule_date }} AEST.
                                @endif
                            </p>                            
                            <p>Please see the below {{$order->service_type}} configuration details required to configure on your modem.</p>
                            
                            <p>If you require anything else regarding this case, please log into Buroflow or give us a call on <strong>1300 726 210</strong>.</p>
                            
                            <!-- Closing -->
                            <p class="closing">Best Regards,<br>
                                <strong>Buroserv Provisioning Team</strong>
                            </p>
                            
                            <!-- Login Details -->
                            <div class="details-grid">
                                <div class="details-content">
                                    <p class="detail-item">
                                        <span class="detail-label">Username:</span>
                                        <span class="detail-value">{{$order->username}}</span>
                                    </p>
                                    <p class="detail-item">
                                        <span class="detail-label">Password:</span>
                                        <span class="detail-value">{{$order->password}}</span>
                                    </p>
                                    <p class="detail-item">
                                        <span class="detail-label">IP Address:</span>
                                        <span class="detail-value">{{$order->ip_address}}</span>
                                    </p>
                                </div>
                            </div>
                            
                            <!-- Order Details -->
                            <div class="details-grid">
                                <div class="details-content">
                                    <p class="detail-item">
                                        <span class="detail-label">Customer Reference:</span>
                                        <span class="detail-value">{{$order->customer_reference}}</span>
                                    </p>
                                    <p class="detail-item">
                                        <span class="detail-label">Service Type:</span>
                                        <span class="detail-value">{{$order->service_type}}</span>
                                    </p>
                                    <p class="detail-item">
                                        <span class="detail-label">NBN Speed/Type:</span>
                                        <span class="detail-value">{{$order->service_speed}}</span>
                                    </p>
                                    <p class="detail-item">
                                        <span class="detail-label">Port ID:</span>
                                        <span class="detail-value">{{$order->port_id}}</span>
                                    </p>
                                    <p class="detail-item">
                                        <span class="detail-label">Infrastructure ID:</span>
                                        <span class="detail-value">{{$order->infrastructure_id}}</span>
                                    </p>
                                    <p class="detail-item">
                                        <span class="detail-label">Order Number:</span>
                                        <span class="detail-value">{{$order->reference}}</span>
                                    </p>
                                    <p class="detail-item">
                                        <span class="detail-label">Site Name:</span>
                                        <span class="detail-value">{{ $order->site_name }}</span>
                                    </p>
                                    <p class="detail-item truncate">
                                        <span class="detail-label">Site Address:</span>
                                        <span class="detail-value">{{$order->address}}</span>
                                    </p>
                                    <p class="detail-item">
                                        <span class="detail-label">
                                            {{ $order->order_type === 'Transfer Order' ? 'Preferred Transfer Date:' : 'Preferred Order Date:' }}
                                        </span>
                                        <span class="detail-value">
                                            {{ $order->schedule_date }}
                                        </span>
                                    </p>
                                </div>
                            </div>
                            
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td class="footer">
                            <p>Buroserv Australia Pty Ltd - Level 5, 12 Help Street, Chatswood, NSW 2067</p>
                        </td>
                    </tr>
                    
                </table>
                
            </td>
        </tr>
    </table>

</body>
</html>
