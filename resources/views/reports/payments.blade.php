@extends('layouts.app')

@section('title', 'Payment Reports')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/reports.css') }}">
@endsection

@section('content')
<div class="reports-wrapper">

    {{-- 1. BREADCRUMB --}}
    <div class="rp-breadcrumb">
        <a href="{{ route('dashboard') }}">Dashboard</a>
        <span class="rp-breadcrumb-sep">›</span>
        <a href="{{ route('reports.index') }}">Reports</a>
        <span class="rp-breadcrumb-sep">›</span>
        <span class="rp-breadcrumb-curr">Payment Reports</span>
    </div>

    {{-- 2. PAGE HEADER --}}
    <div class="rp-header">
        <div class="rp-header-titles">
            <h1>
                <i data-lucide="credit-card" style="color: #1f73df; width: 28px; height: 28px;"></i>
                Payment Reports
            </h1>
            <p>Payment collection history and transaction analysis</p>
        </div>

        <div class="rp-header-actions">
            <a href="{{ route('reports.payments.pdf', request()->query()) }}" class="rp-btn rp-btn-secondary" title="Export current results as PDF">
                <i data-lucide="file-down"></i>
                Export PDF
            </a>

            <button type="button" class="rp-btn rp-btn-secondary" onclick="alert('Export Excel feature is ready to be linked to your export engine.')">
                <i data-lucide="sheet"></i>
                Export Excel
            </button>

            <button type="button" class="rp-btn rp-btn-secondary" onclick="window.print()">
                <i data-lucide="printer"></i>
                Print
            </button>
        </div>
    </div>

    {{-- 3. FILTER BAR --}}
    <section class="rp-filter-card">
        <form method="GET" action="{{ route('reports.payments') }}" class="rp-filter-grid">

            <div class="rp-filter-group">
                <label for="from">From Date</label>
                <input type="date" id="from" name="from" value="{{ $from }}">
            </div>

            <div class="rp-filter-group">
                <label for="to">To Date</label>
                <input type="date" id="to" name="to" value="{{ $to }}">
            </div>

            <div class="rp-filter-group">
                <label for="company_id">Company</label>
                <select id="company_id" name="company_id">
                    <option value="">All Companies</option>
                    @foreach($companies as $item)
                        <option value="{{ $item->id }}" {{ $companyId == $item->id ? 'selected' : '' }}>
                            {{ $item->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="rp-filter-group">
                <label for="customer_id">Customer</label>
                <select id="customer_id" name="customer_id">
                    <option value="">All Customers</option>
                    @foreach($customers as $item)
                        <option value="{{ $item->id }}" {{ $customerId == $item->id ? 'selected' : '' }}>
                            {{ $item->business_name ?: $item->customer_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="rp-filter-group">
                <label for="payment_method">Payment Method</label>
                <select id="payment_method" name="payment_method">
                    <option value="">All Methods</option>
                    <option value="CASH" {{ $paymentMethod === 'CASH' ? 'selected' : '' }}>Cash</option>
                    <option value="BANK_TRANSFER" {{ $paymentMethod === 'BANK_TRANSFER' ? 'selected' : '' }}>Bank Transfer</option>
                    <option value="CARD" {{ $paymentMethod === 'CARD' ? 'selected' : '' }}>Card</option>
                    <option value="CHEQUE" {{ $paymentMethod === 'CHEQUE' ? 'selected' : '' }}>Cheque</option>
                    <option value="OTHER" {{ $paymentMethod === 'OTHER' ? 'selected' : '' }}>Other</option>
                </select>
            </div>

            <div class="rp-filter-actions">
                <button type="submit" class="rp-btn rp-btn-primary">
                    <i data-lucide="search"></i>
                    Search
                </button>

                <a href="{{ route('reports.payments') }}" class="rp-btn rp-btn-secondary">
                    <i data-lucide="rotate-ccw"></i>
                    Reset
                </a>
            </div>

        </form>
    </section>

    {{-- 4. SUMMARY STATS ROW 1: PRIMARY FINANCIAL METRICS --}}
    <section class="rp-kpi-grid">

        {{-- Card 1: Total Received --}}
        <div class="rp-kpi-card emerald">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Total Received</span>
                <div class="rp-kpi-icon emerald">
                    <i data-lucide="credit-card"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ $currency }} {{ number_format($totalPaymentsReceived, 2) }}</div>
            <div class="rp-kpi-sub">Total payments received</div>
        </div>

        {{-- Card 2: Payment Count --}}
        <div class="rp-kpi-card blue">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Payment Count</span>
                <div class="rp-kpi-icon blue">
                    <i data-lucide="receipt"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ number_format($numberOfPayments) }}</div>
            <div class="rp-kpi-sub">Number of payments</div>
        </div>

        {{-- Card 3: This Month Collection --}}
        <div class="rp-kpi-card violet">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">This Month Collection</span>
                <div class="rp-kpi-icon violet">
                    <i data-lucide="calendar-check"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ $currency }} {{ number_format($thisMonthPayments, 2) }}</div>
            <div class="rp-kpi-sub">Current month collection</div>
        </div>

        {{-- Card 4: Outstanding Balance --}}
        <div class="rp-kpi-card amber">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Outstanding Balance</span>
                <div class="rp-kpi-icon amber">
                    <i data-lucide="clock-3"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ $currency }} {{ number_format($outstandingInvoiceAmount, 2) }}</div>
            <div class="rp-kpi-sub">Remaining invoice amount</div>
        </div>

    </section>

    {{-- 5. SUMMARY STATS ROW 2: PAYMENT METHOD BREAKDOWN --}}
    <section class="rp-kpi-grid-3">

        {{-- Cash Collection --}}
        <div class="rp-kpi-card emerald">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Cash Collection</span>
                <div class="rp-kpi-icon emerald">
                    <i data-lucide="banknote"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ $currency }} {{ number_format($cashPayments, 2) }}</div>
            <div class="rp-kpi-sub">Total cash payments</div>
        </div>

        {{-- Bank Collection --}}
        <div class="rp-kpi-card blue">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Bank Collection</span>
                <div class="rp-kpi-icon blue">
                    <i data-lucide="landmark"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ $currency }} {{ number_format($bankPayments, 2) }}</div>
            <div class="rp-kpi-sub">Total bank payments</div>
        </div>

        {{-- Card Collection --}}
        <div class="rp-kpi-card violet">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Card Collection</span>
                <div class="rp-kpi-icon violet">
                    <i data-lucide="credit-card"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ $currency }} {{ number_format($cardPayments, 2) }}</div>
            <div class="rp-kpi-sub">Total card payments</div>
        </div>

    </section>

    {{-- 6. PAYMENT TABLE CARD --}}
    <section class="rp-table-card">
        <div class="rp-table-card-head">
            <h2>
                <i data-lucide="receipt" style="width: 18px; height: 18px; color: var(--rp-primary);"></i>
                Payment Transactions
            </h2>
            <span>
                Showing {{ $payments->firstItem() ?? 0 }} to {{ $payments->lastItem() ?? 0 }} of {{ $payments->total() }} payments
            </span>
        </div>

        <div class="rp-table-wrap">
            <table class="rp-table">
                <thead>
                    <tr>
                        <th>Payment Date</th>
                        <th>Payment Reference</th>
                        <th>Invoice Number</th>
                        <th>Customer</th>
                        <th>Company</th>
                        <th style="text-align: center;">Payment Method</th>
                        <th class="num">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        @php
                            $methodClass = strtolower(str_replace('_', '-', $payment->payment_method));
                        @endphp
                        <tr>
                            <td>
                                {{ $payment->payment_date ? \Carbon\Carbon::parse($payment->payment_date)->format('d/m/Y') : '-' }}
                            </td>
                            <td>
                                <strong>{{ $payment->reference ?: '-' }}</strong>
                            </td>
                            <td>
                                <strong>{{ $payment->invoice?->invoice_number ?: '-' }}</strong>
                            </td>
                            <td>
                                <strong>{{ $payment->invoice?->customer?->business_name ?: ($payment->invoice?->customer?->customer_name ?: '-') }}</strong>
                                @if($payment->invoice?->customer?->customer_name && $payment->invoice?->customer?->business_name)
                                    <div style="font-size: 11.5px; color: var(--rp-slate-400);">{{ $payment->invoice->customer->customer_name }}</div>
                                @endif
                            </td>
                            <td>
                                {{ $payment->invoice?->company?->name ?: '-' }}
                            </td>
                            <td style="text-align: center;">
                                <span class="rp-method-badge rp-method-{{ $methodClass }}">
                                    @if($payment->payment_method === 'CASH')
                                        <i data-lucide="banknote" style="width: 13px; height: 13px;"></i>
                                    @elseif($payment->payment_method === 'BANK_TRANSFER')
                                        <i data-lucide="landmark" style="width: 13px; height: 13px;"></i>
                                    @elseif($payment->payment_method === 'CARD')
                                        <i data-lucide="credit-card" style="width: 13px; height: 13px;"></i>
                                    @else
                                        <i data-lucide="receipt" style="width: 13px; height: 13px;"></i>
                                    @endif
                                    {{ ucwords(strtolower(str_replace('_', ' ', $payment->payment_method))) }}
                                </span>
                            </td>
                            <td class="num" style="color: #047857; font-weight: 700;">
                                {{ $currency }} {{ number_format($payment->amount, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="rp-empty-state">
                                <i data-lucide="file-x-2"></i>
                                <p>No payments found matching the specified criteria</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($payments->hasPages() || $payments->total() > 0)
            <div class="rp-table-footer">
                <div>
                    Showing {{ $payments->firstItem() ?? 0 }}
                    to {{ $payments->lastItem() ?? 0 }}
                    of {{ $payments->total() }} payments
                </div>
                <div>
                    {{ $payments->links() }}
                </div>
            </div>
        @endif
    </section>

</div>
@endsection
