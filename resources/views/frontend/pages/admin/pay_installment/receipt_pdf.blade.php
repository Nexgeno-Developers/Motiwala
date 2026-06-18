<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Installment Receipt</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: DejaVu Sans, sans-serif;
            color: #262626;
            background: #f7f2ea;
            font-size: 12px;
            line-height: 1.5;
        }
        .page { padding: 26px; }
        .card {
            background: #ffffff;
            border: 1px solid #e6d4bf;
            border-radius: 18px;
            overflow: hidden;
        }
        .hero {
            background: linear-gradient(135deg, #fff8ef 0%, #f4e0c8 52%, #deb37b 100%);
            padding: 24px 28px 18px;
            border-bottom: 1px solid #ecd7c0;
        }
        .brand-table, .meta-grid, .detail-table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-grid { border-collapse: separate; border-spacing: 0 10px; }
        .logo-wrap { width: 110px; }
        .logo { width: 90px; height: auto; }
        .company-name {
            font-size: 24px;
            font-weight: 700;
            color: #7a4b1f;
            margin: 0 0 4px;
        }
        .company-meta, .muted { color: #6f6255; font-size: 11px; }
        .receipt-badge { text-align: right; }
        .badge-label {
            display: inline-block;
            background: #7a4b1f;
            color: #fff;
            font-size: 10px;
            letter-spacing: 1px;
            padding: 6px 10px;
            border-radius: 999px;
            text-transform: uppercase;
        }
        .receipt-title {
            margin: 10px 0 4px;
            font-size: 20px;
            font-weight: 700;
            color: #1f1f1f;
        }
        .section { padding: 20px 28px 0; }
        .section-title {
            margin: 0 0 10px;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            color: #7a4b1f;
            letter-spacing: 0.8px;
        }
        .meta-card {
            width: 48%;
            vertical-align: top;
            background: #fcf8f3;
            border: 1px solid #efdfcf;
            border-radius: 14px;
            padding: 14px 16px;
        }
        .spacer { width: 4%; }
        .info-row { margin-bottom: 8px; }
        .info-row:last-child { margin-bottom: 0; }
        .label {
            color: #8b7764;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            margin-bottom: 2px;
        }
        .value {
            font-size: 13px;
            font-weight: 600;
            color: #1f1f1f;
        }
        .detail-table {
            margin-top: 4px;
            border: 1px solid #efdfcf;
            border-radius: 14px;
            overflow: hidden;
        }
        .detail-table th {
            background: #fbf2e7;
            color: #6e4b2a;
            text-align: left;
            padding: 12px 14px;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            border-bottom: 1px solid #efdfcf;
        }
        .detail-table td {
            padding: 12px 14px;
            border-bottom: 1px solid #f3e7d9;
            vertical-align: top;
        }
        .detail-table tr:last-child td { border-bottom: none; }
        .amount {
            font-size: 18px;
            font-weight: 700;
            color: #7a4b1f;
        }
        .status-chip {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            background: #e8f6ec;
            color: #247144;
        }
        .footer { padding: 20px 28px 28px; }
        .footer-box {
            background: #fff9f2;
            border: 1px dashed #d8b38a;
            border-radius: 14px;
            padding: 14px 16px;
        }
        .footer-note {
            margin: 0;
            color: #6f6255;
            font-size: 11px;
        }
    </style>
</head>
<body>
    <div class="page">
        <div class="card">
            <div class="hero">
                <table class="brand-table">
                    <tr>
                        <td>
                            <table class="brand-table">
                                <tr>
                                    @if ($logoBase64)
                                        <td class="logo-wrap">
                                            <img src="{{ $logoBase64 }}" alt="Company Logo" class="logo">
                                        </td>
                                    @endif
                                    <td>
                                        {{-- <p class="company-name">{{ $companyName }}</p>
                                        <div class="company-meta">
                                            @if ($companyAddress)
                                                <div>{{ $companyAddress }}</div>
                                            @endif
                                            @if ($companyPhone)
                                                <div>Phone: +{{ $companyPhone }}</div>
                                            @endif
                                            @if ($companyEmail)
                                                <div>Email: {{ $companyEmail }}</div>
                                            @endif
                                        </div> --}}
                                    </td>
                                </tr>
                            </table>
                        </td>
                        <td class="receipt-badge">
                            <span class="badge-label">Official Receipt</span>
                            <div class="receipt-title">Installment Payment Receipt</div>
                            <div class="muted">Receipt No: {{ $receiptNumber }}</div>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="section">
                <p class="section-title">Receipt Summary</p>
                <table class="meta-grid">
                    <tr>
                        <td class="meta-card">
                            <div class="info-row">
                                <div class="label">Customer Name</div>
                                <div class="value">{{ $receipt->fullname ?: 'Customer' }}</div>
                            </div>
                            <div class="info-row">
                                <div class="label">Registered Mobile</div>
                                <div class="value">{{ $receipt->phone ?: 'NA' }}</div>
                            </div>
                            <div class="info-row">
                                <div class="label">Email Address</div>
                                <div class="value">{{ $receipt->email ?: 'NA' }}</div>
                            </div>
                        </td>
                        <td class="spacer"></td>
                        <td class="meta-card">
                            <div class="info-row">
                                <div class="label">Account No</div>
                                <div class="value">{{ $accountNumber }}</div>
                            </div>
                            <div class="info-row">
                                <div class="label">Plan Name</div>
                                <div class="value">{{ ucfirst($receipt->plan_name) }}</div>
                            </div>
                            {{-- <div class="info-row">
                                <div class="label">Plan Status</div>
                                <div class="value">{{ (int) $receipt->redemption_status === 1 ? 'Active' : 'Closed' }}</div>
                            </div> --}}
                        </td>
                    </tr>
                </table>
            </div>

            <div class="section">
                <p class="section-title">Payment Details</p>
                <table class="detail-table">
                    <tr>
                        <th style="width:32%;">Field</th>
                        <th>Information</th>
                    </tr>
                    <tr>
                        <td>Payment Status</td>
                        <td><span class="status-chip">Paid</span></td>
                    </tr>
                    <tr>
                        <td>Payment ID</td>
                        <td>{{ $receipt->payment_id ?: 'NA' }}</td>
                    </tr>
                    <tr>
                        <td>Receipt Date & Time</td>
                        <td>{{ $receipt->receipt_date ? datetimeFormatter($receipt->receipt_date) : 'NA' }}</td>
                    </tr>
                    {{-- <tr>
                        <td>Transaction Time</td>
                        <td>{{ $receipt->transaction_created_at ? datetimeFormatter($receipt->transaction_created_at) : 'NA' }}</td>
                    </tr> --}}
                    <tr>
                        <td>Payment Method</td>
                        <td>{{ $paymentTypeLabel }}</td>
                    </tr>
                    <tr>
                        <td>Installment Number</td>
                        <td>{{ $receipt->installment_no }} of {{ $receipt->installment_period }}</td>
                    </tr>
                    {{-- <tr>
                        <td>Installment Due Window</td>
                        <td>
                            {{ $receipt->due_date_start ? custom_date_change($receipt->due_date_start) : 'NA' }}
                            @if ($receipt->due_date_end)
                                to {{ custom_date_change($receipt->due_date_end) }}
                            @endif
                        </td>
                    </tr> --}}
                    {{-- <tr>
                        <td>Enrollment Date</td>
                        <td>{{ $receipt->enrollment_date ? custom_date_change($receipt->enrollment_date) : 'NA' }}</td>
                    </tr> --}}
                    {{-- <tr>
                        <td>Maturity / Claim Date</td>
                        <td>{{ $receipt->maturity_date_start ? custom_date_change($receipt->maturity_date_start) : 'NA' }}</td>
                    </tr> --}}
                    <tr>
                        <td>Installment Amount</td>
                        <td class="amount">Rs {{ number_format((float) ($receipt->payment_amount ?: $receipt->installment_amount), 2) }}</td>
                    </tr>
                    {{-- @if ((int) $receipt->plan_id === 2)
                        <tr>
                            <td>Reserved Gold Credited</td>
                            <td>{{ gold_prifix($receipt->receivable_gold) }}</td>
                        </tr>
                    @else
                        <tr>
                            <td>Eligible Value After Credit</td>
                            <td>Rs {{ number_format((float) ($receipt->receivable_amount ?: $receipt->installment_amount), 2) }}</td>
                        </tr>
                    @endif
                    @if (!empty($receipt->remarks))
                        <tr>
                            <td>Remarks</td>
                            <td>{{ ucfirst($receipt->remarks) }}</td>
                        </tr>
                    @endif --}}
                </table>
            </div>

            <div class="footer">
                <div class="footer-box">
                    <p class="footer-note">
                        This is a computer-generated receipt for your installment payment under the selected Motiwala scheme.
                        {{-- Please keep this document for your records. For support, contact {{ $companyName }}
                        @if ($companyPhone)
                            at +{{ $companyPhone }}
                        @endif
                        @if ($companyEmail)
                            or {{ $companyEmail }}
                        @endif --}}
                        .
                    </p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
