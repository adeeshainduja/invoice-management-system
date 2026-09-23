<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Report</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #1e293b;
            margin: 20px;
        }

        .header-table {
            width: 100%;
            margin-bottom: 20px;
            border-bottom: 2px solid #059669;
            padding-bottom: 12px;
        }

        .header-table td {
            vertical-align: top;
        }

        .report-title {
            font-size: 22px;
            font-weight: bold;
            color: #065f46;
            margin: 0 0 4px 0;
        }

        .company-name {
            font-size: 14px;
            font-weight: bold;
            color: #334155;
            margin: 0;
        }

        .meta-text {
            font-size: 10px;
            color: #64748b;
            line-height: 1.4;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .summary-cards {
            width: 100%;
            margin-bottom: 20px;
            border-collapse: separate;
            border-spacing: 8px 0;
        }

        .card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px 12px;
            vertical-align: top;
        }

        .card-label {
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 4px;
        }

        .card-value {
            font-size: 14px;
            font-weight: bold;
            color: #0f172a;
        }

        .card-subtext {
            font-size: 9px;
            color: #64748b;
            margin-top: 2px;
        }

        .text-green { color: #059669; }
        .text-blue { color: #2563eb; }
        .text-amber { color: #d97706; }
        .text-purple { color: #7c3aed; }
        .text-red { color: #dc2626; }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .data-table th {
            background-color: #f1f5f9;
            color: #334155;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 7px 8px;
            border-top: 1px solid #cbd5e1;
            border-bottom: 2px solid #cbd5e1;
            text-align: left;
        }

        .data-table td {
            padding: 6px 8px;
            font-size: 9.5px;
            border-bottom: 1px solid #e2e8f0;
            color: #1e293b;
        }

        .data-table tr.even {
            background-color: #f8fafc;
        }

        .data-table tfoot td {
            background-color: #f1f5f9;
            font-weight: bold;
            border-top: 2px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1;
            font-size: 10px;
        }

        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            background: #e2e8f0;
            color: #334155;
        }

        .badge-cash { background: #dcfce7; color: #15803d; }
        .badge-bank { background: #dbeafe; color: #1d4ed8; }
        .badge-card { background: #f3e8ff; color: #7e22ce; }
        .badge-cheque { background: #fef3c7; color: #b45309; }

        .footer {
            margin-top: 25px;
            padding-top: 8px;
            border-top: 1px solid #e2e8f0;
            font-size: 9px;
            color: #94a3b8;
        }
    </style>
</head>
<body>

    {{-- HEADER --}}
    <table class="header-table">
        <tr>
            <td>
                <div class="report-title">Payment Collection Report</div>
                <div class="company-name">{{ $selectedCompany->name ?? 'All Companies' }}</div>
                @if($selectedCompany)
                    @if($selectedCompany->registration_number)
                        <div class="meta-text"><strong>Reg No:</strong> {{ $selectedCompany->registration_number }}</div>
                    @endif
                    @php
                        $addressParts = array_filter([
                            $selectedCompany->address_line_1,
                            $selectedCompany->address_line_2,
                            $selectedCompany->city,
                            $selectedCompany->country,
                        ]);
                    @endphp
                    @if(count($addressParts) > 0)
                        <div class="meta-text">{{ implode(', ', $addressParts) }}</div>
                    @endif
                @endif
            </td>
            <td class="text-right">
                <div class="meta-text"><strong>Generated:</strong> {{ now()->format('Y-m-d H:i') }}</div>
                <div class="meta-text"><strong>Date Range:</strong> {{ $from ? $from : 'Start' }} to {{ $to ? $to : 'Present' }}</div>
                @if($selectedCustomer)
                    <div class="meta-text"><strong>Customer:</strong> {{ $selectedCustomer->business_name ?? $selectedCustomer->customer_name }}</div>
                @endif
                @if($paymentMethod)
                    <div class="meta-text"><strong>Method:</strong> {{ str_replace('_', ' ', $paymentMethod) }}</div>
                @endif
            </td>
        </tr>
    </table>

    {{-- SUMMARY METRICS --}}
    <table class="summary-cards">
        <tr>
            <td class="card" style="width: 25%;">
                <div class="card-label">Total Received</div>
                <div class="card-value text-green">{{ $currency }} {{ number_format($totalPaymentsReceived, 2) }}</div>
                <div class="card-subtext">{{ $numberOfPayments }} total transactions</div>
            </td>
            <td class="card" style="width: 25%;">
                <div class="card-label">This Month Received</div>
                <div class="card-value text-blue">{{ $currency }} {{ number_format($thisMonthPayments, 2) }}</div>
                <div class="card-subtext">Current calendar month</div>
            </td>
            <td class="card" style="width: 25%;">
                <div class="card-label">By Payment Method</div>
                <div class="card-subtext" style="margin-top: 3px;">
                    <strong>Cash:</strong> {{ $currency }} {{ number_format($cashPayments, 2) }}<br>
                    <strong>Bank:</strong> {{ $currency }} {{ number_format($bankPayments, 2) }}<br>
                    <strong>Card:</strong> {{ $currency }} {{ number_format($cardPayments, 2) }}
                </div>
            </td>
            <td class="card" style="width: 25%;">
                <div class="card-label">Outstanding Invoices</div>
                <div class="card-value {{ $outstandingInvoiceAmount > 0 ? 'text-red' : 'text-green' }}">{{ $currency }} {{ number_format($outstandingInvoiceAmount, 2) }}</div>
                <div class="card-subtext">Unpaid invoice balance</div>
            </td>
        </tr>
    </table>

    {{-- PAYMENTS TABLE --}}
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 14%;">Payment #</th>
                <th style="width: 12%;">Receipt #</th>
                <th style="width: 10%;">Date</th>
                <th style="width: 14%;">Invoice #</th>
                <th style="width: 24%;">Customer</th>
                <th style="width: 12%;">Method</th>
                <th style="width: 14%;" class="text-right">Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse($payments as $index => $payment)
                <tr class="{{ $index % 2 === 1 ? 'even' : '' }}">
                    <td><strong>{{ $payment->payment_number ?? ('PAY-' . $payment->id) }}</strong></td>
                    <td>{{ $payment->receipt_number ?? '-' }}</td>
                    <td>{{ $payment->payment_date ? \Carbon\Carbon::parse($payment->payment_date)->format('Y-m-d') : '-' }}</td>
                    <td>{{ $payment->invoice->invoice_number ?? '-' }}</td>
                    <td>{{ $payment->invoice->customer->business_name ?? $payment->invoice->customer->customer_name ?? 'N/A' }}</td>
                    <td>
                        @php
                            $method = strtoupper($payment->payment_method ?? 'OTHER');
                        @endphp
                        @if($method === 'CASH')
                            <span class="badge badge-cash">Cash</span>
                        @elseif($method === 'BANK_TRANSFER')
                            <span class="badge badge-bank">Bank</span>
                        @elseif($method === 'CARD')
                            <span class="badge badge-card">Card</span>
                        @elseif($method === 'CHEQUE')
                            <span class="badge badge-cheque">Cheque</span>
                        @else
                            <span class="badge">{{ str_replace('_', ' ', $method) }}</span>
                        @endif
                    </td>
                    <td class="text-right"><strong>{{ number_format($payment->amount, 2) }}</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 20px; color: #94a3b8;">
                        No payment records found matching the selected criteria.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if(count($payments) > 0)
            <tfoot>
                <tr>
                    <td colspan="6" class="text-right"><strong>Total Payments Received ({{ $currency }}):</strong></td>
                    <td class="text-right"><strong>{{ number_format($totalPaymentsReceived, 2) }}</strong></td>
                </tr>
            </tfoot>
        @endif
    </table>

    {{-- FOOTER --}}
    <table class="footer" style="width: 100%;">
        <tr>
            <td>Quotation &amp; Invoice Management System &bull; Payment Report</td>
            <td class="text-right">Total Records: {{ count($payments) }}</td>
        </tr>
    </table>

</body>
</html>
