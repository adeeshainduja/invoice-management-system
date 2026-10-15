@extends('layouts.app')

@section('title', 'Invoice Reports')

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
        <span class="rp-breadcrumb-curr">Invoice Reports</span>
    </div>

    {{-- 2. PAGE HEADER --}}
    <div class="rp-header">
        <div class="rp-header-titles">
            <h1>
                <i data-lucide="receipt-text" style="color: #1f73df; width: 28px; height: 28px;"></i>
                Invoice Reports
            </h1>
            <p>Detailed invoice performance and payment tracking</p>
        </div>

        <div class="rp-header-actions">
            <a href="{{ route('reports.invoices.pdf', request()->query()) }}" class="rp-btn rp-btn-secondary" title="Export current results as PDF">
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
        <form method="GET" action="{{ route('reports.invoices') }}" class="rp-filter-grid">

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
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">All Statuses</option>
                    <option value="PAID" {{ $status == 'PAID' ? 'selected' : '' }}>Paid</option>
                    <option value="PARTIALLY_PAID" {{ in_array($status, ['PARTIAL', 'PARTIALLY_PAID']) ? 'selected' : '' }}>Partially Paid</option>
                    <option value="PENDING" {{ $status == 'PENDING' ? 'selected' : '' }}>Pending</option>
                    <option value="OVERDUE" {{ $status == 'OVERDUE' ? 'selected' : '' }}>Overdue</option>
                    <option value="SENT" {{ $status == 'SENT' ? 'selected' : '' }}>Sent</option>
                    <option value="DRAFT" {{ $status == 'DRAFT' ? 'selected' : '' }}>Draft</option>
                    <option value="CANCELLED" {{ $status == 'CANCELLED' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>

            <div class="rp-filter-actions">
                <button type="submit" class="rp-btn rp-btn-primary">
                    <i data-lucide="search"></i>
                    Search
                </button>

                <a href="{{ route('reports.invoices') }}" class="rp-btn rp-btn-secondary">
                    <i data-lucide="rotate-ccw"></i>
                    Reset
                </a>
            </div>

        </form>
    </section>

    {{-- 4. SUMMARY STATS ROW 1: PRIMARY FINANCIAL METRICS --}}
    <section class="rp-kpi-grid">

        {{-- Card 1: Total Invoices --}}
        <div class="rp-kpi-card blue">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Total Invoices</span>
                <div class="rp-kpi-icon blue">
                    <i data-lucide="receipt-text"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ number_format($totalInvoices) }}</div>
            <div class="rp-kpi-sub">Total filtered invoices</div>
        </div>

        {{-- Card 2: Total Invoice Amount --}}
        <div class="rp-kpi-card violet">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Total Invoice Amount</span>
                <div class="rp-kpi-icon violet">
                    <i data-lucide="coins"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ $currency }} {{ number_format($totalInvoiceAmount, 2) }}</div>
            <div class="rp-kpi-sub">Cumulative invoice total</div>
        </div>

        {{-- Card 3: Paid Amount --}}
        <div class="rp-kpi-card emerald">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Paid Amount</span>
                <div class="rp-kpi-icon emerald">
                    <i data-lucide="credit-card"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ $currency }} {{ number_format($paidAmount, 2) }}</div>
            <div class="rp-kpi-sub">Total payments received</div>
        </div>

        {{-- Card 4: Outstanding Amount --}}
        <div class="rp-kpi-card amber">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Outstanding Amount</span>
                <div class="rp-kpi-icon amber">
                    <i data-lucide="clock-3"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ $currency }} {{ number_format($outstandingAmount, 2) }}</div>
            <div class="rp-kpi-sub">Remaining balance due</div>
        </div>

    </section>

    {{-- 5. SUMMARY STATS ROW 2: STATUS BREAKDOWN COUNTS --}}
    <section class="rp-kpi-grid-3">

        {{-- Paid Invoices --}}
        <div class="rp-kpi-card emerald">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Paid Invoices</span>
                <div class="rp-kpi-icon emerald">
                    <i data-lucide="badge-check"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ number_format($paidInvoices) }}</div>
            <div class="rp-kpi-sub">Invoices fully paid</div>
        </div>

        {{-- Pending Invoices --}}
        <div class="rp-kpi-card amber">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Pending Invoices</span>
                <div class="rp-kpi-icon amber">
                    <i data-lucide="clock"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ number_format($pendingInvoices) }}</div>
            <div class="rp-kpi-sub">Unpaid or partial invoices</div>
        </div>

        {{-- Overdue Invoices --}}
        <div class="rp-kpi-card rose">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Overdue Invoices</span>
                <div class="rp-kpi-icon rose">
                    <i data-lucide="alert-circle"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ number_format($overdueInvoices) }}</div>
            <div class="rp-kpi-sub">Past due date with balance</div>
        </div>

    </section>

    {{-- 6. DATA TABLE CARD --}}
    <section class="rp-table-card">
        <div class="rp-table-card-head">
            <h2>
                <i data-lucide="list-filter" style="width: 18px; height: 18px; color: var(--rp-primary);"></i>
                Invoice Records
            </h2>
            <span>
                Showing {{ $invoices->firstItem() ?? 0 }} to {{ $invoices->lastItem() ?? 0 }} of {{ $invoices->total() }} results
            </span>
        </div>

        <div class="rp-table-wrap">
            <table class="rp-table">
                <thead>
                    <tr>
                        <th>Invoice Number</th>
                        <th>Customer</th>
                        <th>Company</th>
                        <th>Invoice Date</th>
                        <th>Due Date</th>
                        <th class="num">Total Amount</th>
                        <th class="num">Paid Amount</th>
                        <th class="num">Balance</th>
                        <th style="text-align: center;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invoices as $invoice)
                        @php
                            $statusClass = strtolower(str_replace('_', '-', $invoice->status));
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $invoice->invoice_number }}</strong>
                            </td>
                            <td>
                                <strong>{{ $invoice->customer?->business_name ?: ($invoice->customer?->customer_name ?: '-') }}</strong>
                                @if($invoice->customer?->customer_name && $invoice->customer?->business_name)
                                    <div style="font-size: 11.5px; color: var(--rp-slate-400);">{{ $invoice->customer->customer_name }}</div>
                                @endif
                            </td>
                            <td>
                                {{ $invoice->company?->name ?: '-' }}
                            </td>
                            <td>
                                {{ $invoice->invoice_date ? \Carbon\Carbon::parse($invoice->invoice_date)->format('d M Y') : '-' }}
                            </td>
                            <td>
                                @if($invoice->due_date)
                                    @php
                                        $isOverdue = \Carbon\Carbon::parse($invoice->due_date)->isPast() && $invoice->balance_amount > 0 && !in_array($invoice->status, ['PAID', 'CANCELLED']);
                                    @endphp
                                    <span style="{{ $isOverdue ? 'color: var(--rp-rose); font-weight: 600;' : '' }}">
                                        {{ \Carbon\Carbon::parse($invoice->due_date)->format('d M Y') }}
                                    </span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="num">
                                {{ $currency }} {{ number_format($invoice->grand_total, 2) }}
                            </td>
                            <td class="num" style="color: #047857; font-weight: 600;">
                                {{ $currency }} {{ number_format($invoice->amount_paid, 2) }}
                            </td>
                            <td class="num" style="{{ $invoice->balance_amount > 0 ? 'color: #b45309; font-weight: 700;' : 'color: var(--rp-slate-400);' }}">
                                {{ $currency }} {{ number_format($invoice->balance_amount, 2) }}
                            </td>
                            <td style="text-align: center;">
                                <span class="rp-badge rp-badge-{{ $statusClass }}">
                                    {{ ucwords(strtolower(str_replace('_', ' ', $invoice->status))) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="rp-empty-state">
                                <i data-lucide="file-x-2"></i>
                                <p>No invoices found matching the specified criteria</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($invoices->hasPages() || $invoices->total() > 0)
            <div class="rp-table-footer">
                <div>
                    Showing {{ $invoices->firstItem() ?? 0 }}
                    to {{ $invoices->lastItem() ?? 0 }}
                    of {{ $invoices->total() }} invoices
                </div>
                <div>
                    {{ $invoices->links() }}
                </div>
            </div>
        @endif
    </section>

</div>
@endsection
