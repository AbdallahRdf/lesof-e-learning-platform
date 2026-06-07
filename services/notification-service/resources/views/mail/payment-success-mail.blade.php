<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Confirmed</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            background-color: #f4f6f8;
            margin: 0;
            padding: 0;
            -webkit-font-smoothing: antialiased;
        }

        .email-container {
            max-width: 600px;
            margin: 40px auto;
            background-color: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            border: 1px solid #e1e8ed;
        }

        .email-header {
            background-color: #16a34a;
            /* Vibrant Success Green Header */
            padding: 24px;
            text-align: center;
        }

        .email-header h1 {
            color: #ffffff;
            font-size: 20px;
            margin: 0;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .email-body {
            padding: 32px;
            color: #334155;
            line-height: 1.6;
        }

        .greeting {
            font-size: 18px;
            font-weight: bold;
            margin-top: 0;
            color: #1e293b;
        }

        .success-box {
            background-color: #f0fdf4;
            border-left: 4px solid #4ade80;
            padding: 16px;
            margin: 24px 0;
            border-radius: 0 4px 4px 0;
        }

        .success-title {
            font-weight: bold;
            color: #166534;
            margin-bottom: 4px;
            font-size: 14px;
            text-transform: uppercase;
        }

        .success-text {
            color: #14532d;
            margin: 0;
            font-size: 15px;
        }

        .details-table {
            width: 100%;
            border-collapse: collapse;
            margin: 24px 0;
            font-size: 14px;
        }

        .details-table th,
        .details-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        .details-table th {
            color: #64748b;
            font-weight: 600;
            width: 35%;
        }

        .details-table td {
            color: #0f172a;
            font-weight: 500;
        }

        .btn-container {
            text-align: center;
            margin: 32px 0 16px 0;
        }

        .btn-access {
            background-color: #16a34a;
            color: #ffffff !important;
            text-decoration: none;
            padding: 14px 28px;
            font-weight: 600;
            font-size: 15px;
            border-radius: 6px;
            display: inline-block;
            box-shadow: 0 2px 4px rgba(22, 163, 74, 0.2);
        }

        .email-footer {
            background-color: #f8fafc;
            padding: 24px;
            text-align: center;
            font-size: 12px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
        }
    </style>
</head>

<body>

    <div class="email-container">
        <div class="email-header">
            <h1>Payment Confirmed</h1>
        </div>

        <div class="email-body">
            <p class="greeting">Hello {{ $firstName }} {{ $lastName }},</p>

            <p>Great news! Your recent payment verification has been successfully processed and approved by our
                financial administration team. Full premium access parameters have been activated on your profile
                ledger.</p>

            <div class="success-box">
                <div class="success-title">Enrollment Complete</div>
                <p class="success-text">Your access credentials to the following {{ Str::lower($readableType) }} are now
                    active.</p>
            </div>

            <table class="details-table">
                <tr>
                    <th>Resource Type</th>
                    <td>{{ $readableType }}</td>
                </tr>
                <tr>
                    <th>Resource Title</th>
                    <td>{{ $purchasableTitle }}</td>
                </tr>
                <tr>
                    <th>Amount Paid</th>
                    <td style="font-weight: bold; color: #16a34a;">{{ number_format((float) $amount, 2) }}
                        {{ strtoupper($currency) }}</td>
                </tr>
                <tr>
                    <th>Payment Status</th>
                    <td><span style="color: #16a34a; font-weight: bold;">&#10004; Success</span></td>
                </tr>
            </table>

            <p>You can jump straight in and begin interacting with your materials immediately by clicking the activation
                link button below.</p>

            <div class="btn-container">
                <a href="{{ $targetUrl }}" class="btn-access" target="_blank">
                    Go to my {{ $readableType }}
                </a>
            </div>
        </div>

        <div class="email-footer">
            <p>This is a systematic receipt confirmation confirming digital resource allocation updates. Please do not
                reply directly to this operational inbox.</p>
            <p>&copy; {{ date('Y') }} Educational Platform. All rights reserved.</p>
        </div>
    </div>

</body>

</html>