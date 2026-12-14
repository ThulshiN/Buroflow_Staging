<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Buroflow Verification Code</title>
</head>

<body style="
    margin: 0;
    padding: 0;
    background-color: #f3f4f6;
    font-family: Arial, Helvetica, sans-serif;
    color: #374151;
">

    <table width="100%" cellpadding="0" cellspacing="0" border="0"
           role="presentation"
           style="
                width: 100%;
                background-color: #f3f4f6;
                padding: 35px 15px;
           ">

        <tr>
            <td align="center">

                <!-- Main Email Container -->
                <table width="500" cellpadding="0" cellspacing="0" border="0"
                       role="presentation"
                       style="
                            width: 100%;
                            max-width: 500px;
                            background-color: #ffffff;
                            border-radius: 10px;
                            overflow: hidden;
                            border: 1px solid #e5e7eb;
                       ">

                    <!-- Header -->
                    <tr>
                        <td align="center"
                            style="
                                background-color: #312e81;
                                padding: 28px 20px;
                            ">

                            <h1 style="
                                margin: 0;
                                padding: 0;
                                color: #ffffff;
                                font-size: 26px;
                                font-weight: bold;
                                letter-spacing: 2px;
                            ">
                                BUROFLOW
                            </h1>

                            <p style="
                                margin: 8px 0 0 0;
                                color: #e0e7ff;
                                font-size: 13px;
                            ">
                                Secure Account Verification
                            </p>

                        </td>
                    </tr>

                    <!-- Email Content -->
                    <tr>
                        <td style="padding: 35px 30px 25px 30px;">

                            <h2 style="
                                margin: 0 0 18px 0;
                                color: #111827;
                                font-size: 23px;
                                font-weight: bold;
                                text-align: center;
                            ">
                                Verify Your Identity
                            </h2>

                            <p style="
                                margin: 0 0 15px 0;
                                color: #374151;
                                font-size: 15px;
                                line-height: 24px;
                            ">
                                Hello {{ $user->name ?? 'there' }},
                            </p>

                            <p style="
                                margin: 0 0 20px 0;
                                color: #4b5563;
                                font-size: 15px;
                                line-height: 24px;
                            ">
                                We received a request to verify your identity
                                when signing in to your Buroflow account.
                                Please use the verification code below to
                                complete the sign-in process.
                            </p>

                            <!-- OTP Code -->
                            <table width="100%" cellpadding="0" cellspacing="0"
                                   border="0" role="presentation"
                                   style="margin: 25px 0;">

                                <tr>
                                    <td align="center"
                                        style="
                                            background-color: #eef2ff;
                                            border: 1px solid #c7d2fe;
                                            border-radius: 8px;
                                            padding: 25px 15px;
                                        ">

                                        <p style="
                                            margin: 0 0 12px 0;
                                            color: #4338ca;
                                            font-size: 13px;
                                            font-weight: bold;
                                            text-transform: uppercase;
                                            letter-spacing: 1px;
                                        ">
                                            Your Verification Code
                                        </p>

                                        <p style="
                                            margin: 0;
                                            color: #312e81;
                                            font-size: 34px;
                                            font-weight: bold;
                                            letter-spacing: 8px;
                                            line-height: 42px;
                                        ">
                                            {{ $code }}
                                        </p>

                                    </td>
                                </tr>

                            </table>

                            <!-- Expiry Information -->
                            <p style="
                                margin: 0 0 20px 0;
                                color: #6b7280;
                                font-size: 14px;
                                line-height: 22px;
                                text-align: center;
                            ">
                                This verification code will expire in
                                <strong style="color: #312e81;">
                                    5 minutes
                                </strong>.
                            </p>

                            <!-- Security Warning -->
                            <table width="100%" cellpadding="0" cellspacing="0"
                                   border="0" role="presentation"
                                   style="margin-top: 25px;">

                                <tr>
                                    <td style="
                                        background-color: #fffbeb;
                                        border: 1px solid #fcd34d;
                                        border-radius: 6px;
                                        padding: 15px;
                                    ">

                                        <p style="
                                            margin: 0 0 6px 0;
                                            color: #92400e;
                                            font-size: 14px;
                                            font-weight: bold;
                                        ">
                                            Security Reminder
                                        </p>

                                        <p style="
                                            margin: 0;
                                            color: #92400e;
                                            font-size: 13px;
                                            line-height: 21px;
                                        ">
                                            Never share this verification code
                                            with anyone. Buroflow will never ask
                                            you to disclose your verification
                                            code.
                                        </p>

                                    </td>
                                </tr>

                            </table>

                            <!-- Unrequested Login Notice -->
                            <p style="
                                margin: 25px 0 0 0;
                                color: #6b7280;
                                font-size: 13px;
                                line-height: 21px;
                            ">
                                If you did not attempt to sign in to your
                                Buroflow account, please ignore this email.
                                Your account security may require further
                                attention if you notice unexpected activity.
                            </p>

                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td align="center"
                            style="
                                background-color: #f9fafb;
                                border-top: 1px solid #e5e7eb;
                                padding: 20px;
                            ">

                            <p style="
                                margin: 0 0 6px 0;
                                color: #312e81;
                                font-size: 14px;
                                font-weight: bold;
                            ">
                                BUROFLOW
                            </p>

                            <p style="
                                margin: 0;
                                color: #9ca3af;
                                font-size: 12px;
                                line-height: 18px;
                            ">
                                This is an automated security email.
                                Please do not reply.
                            </p>

                            <p style="
                                margin: 10px 0 0 0;
                                color: #9ca3af;
                                font-size: 11px;
                            ">
                                &copy; {{ date('Y') }} Buroflow. All rights reserved.
                            </p>

                        </td>
                    </tr>

                </table>
                <!-- End Main Email Container -->

            </td>
        </tr>

    </table>

</body>
</html>
