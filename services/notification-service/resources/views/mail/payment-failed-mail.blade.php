<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Unsuccessful</title>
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
            background-color: #dc2626;
            /* Crimson Warning Header */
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

        .rejection-box {
            background-color: #fef2f2;
            border-left: 4px solid #ef4444;
            padding: 16px;
            margin: 24px 0;
            border-radius: 0 4px 4px 0;
        }

        .rejection-title {
            font-weight: bold;
            color: #991b1b;
            margin-bottom: 4px;
            font-size: 14px;
            text-transform: uppercase;
        }

        .rejection-text {
            color: #7f1d1d;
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

        .btn-retry {
            background-color: #0f172a;
            color: #ffffff !important;
            text-decoration: none;
            padding: 14px 28px;
            font-weight: 600;
            font-size: 15px;
            border-radius: 6px;
            display: inline-block;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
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
            <h1>Payment Unsuccessful</h1>
        </div>

        <div class="email-body">
            <p class="greeting">Hello {{ $firstName }} {{ $lastName }},</p>

            <p>We were unable to process your bank transfer validation request for the following resource. As a result,
                your access could not be provisioned at this time.</p>

            <div class="rejection-box">
                <div class="rejection-title">Reason for Rejection</div>
                <p class="rejection-text">{{ $rejectionReason }}</p>
            </div>

            <table class="details-table">
                <tr>
                    <th>Item Type</th>
                    <td>{{ $readableType }}</td>
                </tr>
                <tr>
                    <th>Item Title</th>
                    <td>{{ $purchasableTitle }}</td>
                </tr>
                <tr>
                    <th>Amount Due</th>
                    <td style="font-weight: bold; color: #dc2626;">{{ number_format((float) $amount, 2) }}
                        {{ strtoupper($currency) }}
                    </td>
                </tr>
            </table>

            <p>If you believe this was an error or wish to submit a new payment proof allocation, please return to the
                resource page using the link below to initialize a fresh checkout pipeline.</p>

            <div class="btn-container">
                <a href="{{ $targetUrl }}" class="btn-retry" target="_blank">
                    Retry Payment for this {{ $readableType }}
                </a>
            </div>
        </div>

        <div class="email-footer">
            <p>This is an automated operational notification regarding your account profile ledger. Please do not reply
                directly to this email.</p>
            <p>&copy; {{ date('Y') }} Educational Platform. All rights reserved.</p>
        </div>
    </div>

</body>

</html>