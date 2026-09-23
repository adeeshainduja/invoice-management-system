<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice Report</title>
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
            border-bottom: 2px solid #2563eb;
            padding-bottom: 12px;
        }

        .header-table td {
            vertical-align: top;
        }

        .report-title {
            font-size: 22px;
            font-weight: bold;
            color: #1e3a8a;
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

        .text-blue { color: #2563eb; }
        .text-green { color: #16a34a; }
        .text-amber { color: #d97706; }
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

        .badge-paid { background: #dcfce7; color: #15803d; }
        .badge-partial { background: #dbeafe; color: #1d4ed8; }
        .badge-pending { background: #fef3c7; color: #b45309; }
        .badge-overdue { background: #fee2e2; color: #b91c1c; }
        .badge-cancelled { background: #f1f5f9; color: #64748b; }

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
                <div class="report-title">Invoice Report</div>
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
                @if($status)
                    <div class="meta-text"><strong>Status Filter:</strong> {{ $status }}</div>
                @endif
            </td>
        </tr>
    </table>

    {{-- SUMMARY METRICS --}}
    <table class="summary-cards">
        <tr>
            <td class="card" style="width: 25%;">
                <div class="card-label">Total Invoices</div>
                <div class="card-value">{{ $totalInvoices }}</div>
                <div class="card-subtext">{{ $paidInvoices }} Paid &bull; {{ $pendingInvoices }} Pending</div>
            </td>
            <td class="card" style="width: 25%;">
                <div class="card-label">Total Amount</div>
                <div class="card-value text-blue">{{ $currency }} {{ number_format($totalInvoiceAmount, 2) }}</div>
                <div class="card-subtext">Gross invoiced volume</div>
            </td>
            <td class="card" style="width: 25%;">
                <div class="card-label">Total Paid</div>
                <div class="card-value text-green">{{ $currency }} {{ number_format($paidAmount, 2) }}</div>
                <div class="card-subtext">Collected payments</div>
            </td>
            <td class="card" style="width: 25%;">
                <div class="card-label">Outstanding Balance</div>
                <div class="card-value {{ $outstandingAmount > 0 ? 'text-red' : 'text-green' }}">{{ $currency }} {{ number_format($outstandingAmount, 2) }}</div>
                <div class="card-subtext">{{ $overdueInvoices }} overdue invoices</div>
            </td>
        </tr>
    </table>

    {{-- INVOICES TABLE --}}
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 14%;">Invoice #</th>
                <th style="width: 10%;">Date</th>
                <th style="width: 10%;">Due Date</th>
                <th style="width: 24%;">Customer</th>
                <th style="width: 10%;">Status</th>
                <th style="width: 11%;" class="text-right">Total</th>
                <th style="width: 10%;" class="text-right">Paid</th>
                <th style="width: 11%;" class="text-right">Balance</th>
            </tr>
        </thead>
        <tbody>
            @forelse($invoices as $index => $invoice)
                @php
                    $isOverdue = !in_array($invoice->status, ['PAID', 'CANCELLED']) &&
                        (float)$invoice->balance_amount > 0 &&
                        $invoice->due_date &&
                        \Carbon\Carbon::parse($invoice->due_date)->isPast();
                    $displayStatus = $isOverdue ? 'OVERDUE' : $invoice->status;
                @endphp
                <tr class="{{ $index % 2 === 1 ? 'even' : '' }}">
                    <td><strong>{{ $invoice->invoice_number }}</strong></td>
                    <td>{{ $invoice->invoice_date ? \Carbon\Carbon::parse($invoice->invoice_date)->format('Y-m-d') : '-' }}</td>
                    <td>{{ $invoice->due_date ? \Carbon\Carbon::parse($invoice->due_date)->format('Y-m-d') : '-' }}</td>
                    <td>{{ $invoice->customer->business_name ?? $invoice->customer->customer_name ?? 'N/A' }}</td>
                    <td>
                        @if($displayStatus === 'PAID')
                            <span class="badge badge-paid">Paid</span>
                        @elseif($displayStatus === 'PARTIAL' || $displayStatus === 'PARTIALLY_PAID')
                            <span class="badge badge-partial">Partial</span>
                        @elseif($displayStatus === 'OVERDUE')
                            <span class="badge badge-overdue">Overdue</span>
                        @elseif($displayStatus === 'CANCELLED')
                            <span class="badge badge-cancelled">Cancelled</span>
                        @else
                            <span class="badge badge-pending">{{ ucfirst(strtolower($invoice->status)) }}</span>
                        @endif
                    </td>
                    <td class="text-right">{{ number_format($invoice->grand_total, 2) }}</td>
                    <td class="text-right">{{ number_format($invoice->amount_paid ?? 0, 2) }}</td>
                    <td class="text-right {{ (float)($invoice->balance_amount ?? 0) > 0 ? 'text-red' : '' }}">
                        {{ number_format($invoice->balance_amount ?? 0, 2) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="padding: 20px; color: #94a3b8;">
                        No invoices found matching the selected criteria.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if(count($invoices) > 0)
            <tfoot>
                <tr>
                    <td colspan="5" class="text-right"><strong>Total ({{ $currency }}):</strong></td>
                    <td class="text-right">{{ number_format($totalInvoiceAmount, 2) }}</td>
                    <td class="text-right">{{ number_format($paidAmount, 2) }}</td>
                    <td class="text-right {{ $outstandingAmount > 0 ? 'text-red' : '' }}">{{ number_format($outstandingAmount, 2) }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    {{-- FOOTER --}}
    <table class="footer" style="width: 100%;">
        <tr>
            <td>Quotation &amp; Invoice Management System &bull; Invoice Report</td>
            <td class="text-right">Total Records: {{ count($invoices) }}</td>
        </tr>
    </table>

</body>
</html>
