<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Customer Report</title>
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
            border-bottom: 2px solid #7c3aed;
            padding-bottom: 12px;
        }

        .header-table td {
            vertical-align: top;
        }

        .report-title {
            font-size: 22px;
            font-weight: bold;
            color: #5b21b6;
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

        .text-purple { color: #7c3aed; }
        .text-green { color: #059669; }
        .text-blue { color: #2563eb; }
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
        }

        .badge-active { background: #dcfce7; color: #15803d; }
        .badge-inactive { background: #fee2e2; color: #b91c1c; }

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
                <div class="report-title">Customer Report</div>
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
                    <div class="meta-text"><strong>Filtered Customer:</strong> {{ $selectedCustomer->business_name ?? $selectedCustomer->customer_name }}</div>
                @endif
            </td>
        </tr>
    </table>

    {{-- SUMMARY METRICS --}}
    <table class="summary-cards">
        <tr>
            <td class="card" style="width: 25%;">
                <div class="card-label">Total Customers</div>
                <div class="card-value">{{ $totalCustomers }}</div>
                <div class="card-subtext">{{ $activeCustomers }} active &bull; Avg Value: {{ $currency }} {{ number_format($averageCustomerValue, 2) }}</div>
            </td>
            <td class="card" style="width: 25%;">
                <div class="card-label">Total Revenue</div>
                <div class="card-value text-purple">{{ $currency }} {{ number_format($totalCustomerRevenue, 2) }}</div>
                <div class="card-subtext">From customer invoices</div>
            </td>
            <td class="card" style="width: 25%;">
                <div class="card-label">Total Received</div>
                <div class="card-value text-green">{{ $currency }} {{ number_format($totalPaymentsReceived, 2) }}</div>
                <div class="card-subtext">Collected customer payments</div>
            </td>
            <td class="card" style="width: 25%;">
                <div class="card-label">Outstanding Balance</div>
                <div class="card-value {{ $outstandingBalance > 0 ? 'text-red' : 'text-green' }}">{{ $currency }} {{ number_format($outstandingBalance, 2) }}</div>
                <div class="card-subtext">{{ $totalQuotationsGenerated }} quotations issued</div>
            </td>
        </tr>
    </table>

    {{-- CUSTOMERS TABLE --}}
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 26%;">Customer / Business</th>
                <th style="width: 14%;">Contact</th>
                <th style="width: 10%;" class="text-center">Invoices</th>
                <th style="width: 10%;" class="text-center">Quotes</th>
                <th style="width: 14%;" class="text-right">Total Purchases</th>
                <th style="width: 13%;" class="text-right">Total Paid</th>
                <th style="width: 13%;" class="text-right">Outstanding</th>
            </tr>
        </thead>
        <tbody>
            @php
                $tableTotalPurchases = 0;
                $tableTotalPaid = 0;
                $tableTotalBalance = 0;
            @endphp
            @forelse($customers as $index => $customer)
                @php
                    $purchases = (float)($customer->total_purchase_value ?? 0);
                    $paid = (float)($customer->total_amount_paid ?? 0);
                    $balance = (float)($customer->total_balance ?? 0);
                    $tableTotalPurchases += $purchases;
                    $tableTotalPaid += $paid;
                    $tableTotalBalance += $balance;
                @endphp
                <tr class="{{ $index % 2 === 1 ? 'even' : '' }}">
                    <td>
                        <strong>{{ $customer->business_name ?? $customer->customer_name }}</strong>
                        @if($customer->business_name && $customer->customer_name && $customer->business_name !== $customer->customer_name)
                            <div style="font-size: 8.5px; color: #64748b;">Attn: {{ $customer->customer_name }}</div>
                        @endif
                    </td>
                    <td>
                        <div style="font-size: 8.5px; color: #64748b;">
                            {{ $customer->email ?? '-' }}<br>
                            {{ $customer->phone ?? '' }}
                        </div>
                    </td>
                    <td class="text-center">{{ $customer->invoice_count ?? 0 }}</td>
                    <td class="text-center">{{ $customer->quotation_count ?? 0 }}</td>
                    <td class="text-right">{{ number_format($purchases, 2) }}</td>
                    <td class="text-right">{{ number_format($paid, 2) }}</td>
                    <td class="text-right {{ $balance > 0 ? 'text-red' : '' }}">{{ number_format($balance, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 20px; color: #94a3b8;">
                        No customers found matching the selected criteria.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if(count($customers) > 0)
            <tfoot>
                <tr>
                    <td colspan="4" class="text-right"><strong>Total ({{ $currency }}):</strong></td>
                    <td class="text-right">{{ number_format($tableTotalPurchases, 2) }}</td>
                    <td class="text-right">{{ number_format($tableTotalPaid, 2) }}</td>
                    <td class="text-right {{ $tableTotalBalance > 0 ? 'text-red' : '' }}">{{ number_format($tableTotalBalance, 2) }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    {{-- FOOTER --}}
    <table class="footer" style="width: 100%;">
        <tr>
            <td>Quotation &amp; Invoice Management System &bull; Customer Report</td>
            <td class="text-right">Total Records: {{ count($customers) }}</td>
        </tr>
    </table>

</body>
</html>
