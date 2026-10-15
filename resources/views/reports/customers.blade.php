@extends('layouts.app')

@section('title', 'Customer Reports')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/reports.css') }}">
    <style>
        .analytics-card {
            background: #ffffff;
            border: 1px solid var(--rp-slate-200);
            border-radius: var(--rp-radius);
            padding: 20px;
            box-shadow: var(--rp-shadow-sm);
        }
        .analytics-card h2 {
            font-size: 15px;
            font-weight: 700;
            color: var(--rp-navy);
            margin: 0 0 16px 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .analytics-list {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .analytics-list-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 14px;
            background: #f8fafc;
            border-radius: 8px;
            border: 1px solid var(--rp-slate-100);
            gap: 12px;
            transition: all 0.15s ease;
        }
        .analytics-list-item:hover {
            background: #f1f5f9;
        }
        .analytics-list-item .customer-info {
            display: flex;
            flex-direction: column;
            gap: 2px;
            min-width: 0;
        }
        .analytics-list-item .customer-name {
            font-size: 13.5px;
            font-weight: 700;
            color: var(--rp-navy);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .analytics-list-item .customer-company {
            font-size: 11.5px;
            color: var(--rp-slate-500);
        }
        .analytics-list-item .customer-value {
            font-size: 13.5px;
            font-weight: 700;
            color: var(--rp-primary);
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }
        .analytics-list-item .customer-balance {
            font-size: 13.5px;
            font-weight: 700;
            color: var(--rp-rose);
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
        }
        .analytics-empty {
            text-align: center;
            padding: 24px;
            color: var(--rp-slate-400);
            font-size: 13px;
        }
    </style>
@endsection

@section('content')
<div class="reports-wrapper">

    {{-- 1. BREADCRUMB --}}
    <div class="rp-breadcrumb">
        <a href="{{ route('dashboard') }}">Dashboard</a>
        <span class="rp-breadcrumb-sep">›</span>
        <a href="{{ route('reports.index') }}">Reports</a>
        <span class="rp-breadcrumb-sep">›</span>
        <span class="rp-breadcrumb-curr">Customer Reports</span>
    </div>

    {{-- 2. PAGE HEADER --}}
    <div class="rp-header">
        <div class="rp-header-titles">
            <h1>
                <i data-lucide="users" style="color: #1f73df; width: 28px; height: 28px;"></i>
                Customer Reports
            </h1>
            <p>Customer performance, revenue analysis and outstanding balances</p>
        </div>

        <div class="rp-header-actions">
            <a href="{{ route('reports.customers.pdf', request()->query()) }}" class="rp-btn rp-btn-secondary" title="Export current results as PDF">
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
        <form method="GET" action="{{ route('reports.customers') }}" class="rp-filter-grid">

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
                    @foreach($allCustomers as $item)
                        <option value="{{ $item->id }}" {{ $customerId == $item->id ? 'selected' : '' }}>
                            {{ $item->business_name ?: $item->customer_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="rp-filter-actions">
                <button type="submit" class="rp-btn rp-btn-primary">
                    <i data-lucide="search"></i>
                    Search
                </button>

                <a href="{{ route('reports.customers') }}" class="rp-btn rp-btn-secondary">
                    <i data-lucide="rotate-ccw"></i>
                    Reset
                </a>
            </div>

        </form>
    </section>

    {{-- 4. SUMMARY STATS ROW 1: PRIMARY OVERVIEW --}}
    <section class="rp-kpi-grid">

        {{-- Card 1: Total Customers --}}
        <div class="rp-kpi-card blue">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Total Customers</span>
                <div class="rp-kpi-icon blue">
                    <i data-lucide="users"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ number_format($totalCustomers) }}</div>
            <div class="rp-kpi-sub">All customers in scope</div>
        </div>

        {{-- Card 2: Active Customers --}}
        <div class="rp-kpi-card emerald">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Active Customers</span>
                <div class="rp-kpi-icon emerald">
                    <i data-lucide="user-check"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ number_format($activeCustomers) }}</div>
            <div class="rp-kpi-sub">Customers with active status</div>
        </div>

        {{-- Card 3: Customer Revenue --}}
        <div class="rp-kpi-card violet">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Customer Revenue</span>
                <div class="rp-kpi-icon violet">
                    <i data-lucide="coins"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ $currency }} {{ number_format($totalCustomerRevenue, 2) }}</div>
            <div class="rp-kpi-sub">Total invoice value</div>
        </div>

        {{-- Card 4: Payments Received --}}
        <div class="rp-kpi-card emerald">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Payments Received</span>
                <div class="rp-kpi-icon emerald">
                    <i data-lucide="credit-card"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ $currency }} {{ number_format($totalPaymentsReceived, 2) }}</div>
            <div class="rp-kpi-sub">Total collected from customers</div>
        </div>

    </section>

    {{-- 5. SUMMARY STATS ROW 2: ADDITIONAL REVENUE & RISK METRICS --}}
    <section class="rp-kpi-grid-3">

        {{-- Outstanding Balance --}}
        <div class="rp-kpi-card amber">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Outstanding Balance</span>
                <div class="rp-kpi-icon amber">
                    <i data-lucide="clock-3"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ $currency }} {{ number_format($outstandingBalance, 2) }}</div>
            <div class="rp-kpi-sub">Unpaid invoice balances</div>
        </div>

        {{-- Total Quotations --}}
        <div class="rp-kpi-card blue">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Total Quotations</span>
                <div class="rp-kpi-icon blue">
                    <i data-lucide="file-text"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ number_format($totalQuotationsGenerated) }}</div>
            <div class="rp-kpi-sub">Quotations generated for customers</div>
        </div>

        {{-- Average Customer Value --}}
        <div class="rp-kpi-card indigo">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Avg. Customer Value</span>
                <div class="rp-kpi-icon indigo">
                    <i data-lucide="trending-up"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ $currency }} {{ number_format($averageCustomerValue, 2) }}</div>
            <div class="rp-kpi-sub">Average revenue per customer</div>
        </div>

    </section>

    {{-- 6. TOP & OUTSTANDING RANKINGS --}}
    <div class="rp-two-col">

        {{-- Top Customers By Revenue --}}
        <div class="analytics-card">
            <h2>
                <i data-lucide="trophy" style="width: 18px; height: 18px; color: #f59e0b;"></i>
                Top Customers by Revenue
            </h2>

            @if($topCustomers->isNotEmpty())
                <ul class="analytics-list">
                    @foreach($topCustomers as $top)
                        <li class="analytics-list-item">
                            <div class="customer-info">
                                <span class="customer-name">
                                    {{ $top->business_name ?: $top->customer_name }}
                                </span>
                                <span class="customer-company">{{ $top->company?->name ?? '—' }}</span>
                            </div>
                            <span class="customer-value">
                                {{ $currency }} {{ number_format((float) $top->total_revenue, 2) }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="analytics-empty">No customer revenue data available.</div>
            @endif
        </div>

        {{-- Customers With Outstanding Balances --}}
        <div class="analytics-card">
            <h2>
                <i data-lucide="alert-circle" style="width: 18px; height: 18px; color: #ef4444;"></i>
                Outstanding Customers
            </h2>

            @if($outstandingCustomers->isNotEmpty())
                <ul class="analytics-list">
                    @foreach($outstandingCustomers as $oc)
                        <li class="analytics-list-item">
                            <div class="customer-info">
                                <span class="customer-name">
                                    {{ $oc->business_name ?: $oc->customer_name }}
                                </span>
                                <span class="customer-company">{{ $oc->company?->name ?? '—' }}</span>
                            </div>
                            <span class="customer-balance">
                                {{ $currency }} {{ number_format((float) $oc->outstanding_amount, 2) }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="analytics-empty">No outstanding balances found.</div>
            @endif
        </div>

    </div>

    {{-- 7. CUSTOMER TABLE CARD --}}
    <section class="rp-table-card">
        <div class="rp-table-card-head">
            <h2>
                <i data-lucide="users" style="width: 18px; height: 18px; color: var(--rp-primary);"></i>
                Customer Account Profiles
            </h2>
            <span>
                Showing {{ $customers->firstItem() ?? 0 }} to {{ $customers->lastItem() ?? 0 }} of {{ $customers->total() }} customers
            </span>
        </div>

        <div class="rp-table-wrap">
            <table class="rp-table">
                <thead>
                    <tr>
                        <th>Customer Name</th>
                        <th>Company</th>
                        <th style="text-align: center;">Status</th>
                        <th class="num">Quotations</th>
                        <th class="num">Invoices</th>
                        <th class="num">Total Purchase Value</th>
                        <th class="num">Total Paid</th>
                        <th class="num">Outstanding Balance</th>
                        <th>Last Invoice Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                        <tr>
                            <td>
                                <strong>{{ $customer->business_name ?: $customer->customer_name }}</strong>
                                @if($customer->business_name && $customer->customer_name)
                                    <div style="font-size: 11.5px; color: var(--rp-slate-400);">{{ $customer->customer_name }}</div>
                                @endif
                            </td>
                            <td>{{ $customer->company?->name ?? '—' }}</td>
                            <td style="text-align: center;">
                                <span class="rp-badge {{ strtolower($customer->status) === 'active' ? 'rp-badge-paid' : 'rp-badge-expired' }}">
                                    {{ ucfirst(strtolower($customer->status)) }}
                                </span>
                            </td>
                            <td class="num">{{ number_format((int) $customer->quotation_count) }}</td>
                            <td class="num">{{ number_format((int) $customer->invoice_count) }}</td>
                            <td class="num">
                                <strong>{{ $currency }} {{ number_format((float) $customer->total_purchase_value, 2) }}</strong>
                            </td>
                            <td class="num" style="color: #047857; font-weight: 600;">
                                {{ $currency }} {{ number_format((float) $customer->total_amount_paid, 2) }}
                            </td>
                            <td class="num">
                                @if((float) $customer->total_balance > 0)
                                    <span style="color: #b91c1c; font-weight: 700;">
                                        {{ $currency }} {{ number_format((float) $customer->total_balance, 2) }}
                                    </span>
                                @else
                                    <span style="color: #047857; font-weight: 600;">—</span>
                                @endif
                            </td>
                            <td>
                                {{ $customer->last_invoice_date
                                    ? \Carbon\Carbon::parse($customer->last_invoice_date)->format('d/m/Y')
                                    : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="rp-empty-state">
                                <i data-lucide="users-2"></i>
                                <p>No customers found matching the specified criteria</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($customers->hasPages() || $customers->total() > 0)
            <div class="rp-table-footer">
                <div>
                    Showing {{ $customers->firstItem() ?? 0 }}
                    to {{ $customers->lastItem() ?? 0 }}
                    of {{ $customers->total() }} customers
                </div>
                <div>
                    {{ $customers->links() }}
                </div>
            </div>
        @endif
    </section>

</div>
@endsection
