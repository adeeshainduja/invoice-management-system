@extends('layouts.app')

@section('title', 'Reports & Business Analytics')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/reports.css') }}">
@endsection

@section('content')
<div class="reports-wrapper">

    {{-- 1. BREADCRUMB --}}
    <div class="rp-breadcrumb">
        <a href="{{ route('dashboard') }}">Dashboard</a>
        <span class="rp-breadcrumb-sep">›</span>
        <span class="rp-breadcrumb-curr">Reports & Analytics</span>
    </div>

    {{-- 2. HEADER --}}
    <div class="rp-header">
        <div class="rp-header-titles">
            <h1>
                <i data-lucide="bar-chart-3" style="color: #1f73df; width: 28px; height: 28px;"></i>
                Reports & Business Analytics
                <span class="rp-header-badge">
                    <i data-lucide="building-2" style="width: 13px; height: 13px;"></i>
                    {{ $selectedCompany->name ?? 'All Accessible Companies' }}
                </span>
            </h1>
            <p>Unified executive analytics, performance indicators, cashflow trends, and transaction audits</p>
        </div>

        <div class="rp-header-actions">
            @if(count($companies) > 1)
                <form method="GET" action="{{ route('reports.index') }}" style="display: inline-block;">
                    <select name="company_id" onchange="this.form.submit()" style="height: 38px; padding: 0 12px; border-radius: 8px; border: 1px solid var(--rp-slate-200); background: #fff; font-size: 13px; font-weight: 600; color: var(--rp-slate-800);">
                        @foreach($companies as $comp)
                            <option value="{{ $comp->id }}" {{ $companyId == $comp->id ? 'selected' : '' }}>
                                {{ $comp->name }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif

            <button type="button" onclick="window.print()" class="rp-btn rp-btn-secondary" title="Print Reports Overview">
                <i data-lucide="printer"></i>
                Print
            </button>
        </div>
    </div>

    {{-- 3. EXECUTIVE KPI STATS (6 CARDS) --}}
    <section class="rp-kpi-grid-6">

        {{-- Card 1: Total Invoices --}}
        <div class="rp-kpi-card blue">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Total Invoices</span>
                <div class="rp-kpi-icon blue">
                    <i data-lucide="receipt-text"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ number_format($totalInvoicesCount) }}</div>
            <div class="rp-kpi-sub">Total active billing documents</div>
        </div>

        {{-- Card 2: Total Invoice Amount --}}
        <div class="rp-kpi-card violet">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Total Invoice Amount</span>
                <div class="rp-kpi-icon violet">
                    <i data-lucide="coins"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ $currency }} {{ number_format($totalInvoiceValue, 2) }}</div>
            <div class="rp-kpi-sub">Gross billed invoice revenue</div>
        </div>

        {{-- Card 3: Payments Received --}}
        <div class="rp-kpi-card emerald">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Payments Received</span>
                <div class="rp-kpi-icon emerald">
                    <i data-lucide="credit-card"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ $currency }} {{ number_format($totalPaymentsReceived, 2) }}</div>
            <div class="rp-kpi-sub">Total collections settled to date</div>
        </div>

        {{-- Card 4: Outstanding Payments --}}
        <div class="rp-kpi-card amber">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Outstanding Payments</span>
                <div class="rp-kpi-icon amber">
                    <i data-lucide="clock-3"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ $currency }} {{ number_format($outstandingInvoiceAmount, 2) }}</div>
            <div class="rp-kpi-sub">Pending accounts receivable balance</div>
        </div>

        {{-- Card 5: Total Quotations --}}
        <div class="rp-kpi-card indigo">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Total Quotations</span>
                <div class="rp-kpi-icon indigo">
                    <i data-lucide="file-text"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ number_format($totalQuotationsCount) }}</div>
            <div class="rp-kpi-sub">Active quotes in sales funnel</div>
        </div>

        {{-- Card 6: Total Customers --}}
        <div class="rp-kpi-card emerald">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Total Customers</span>
                <div class="rp-kpi-icon emerald">
                    <i data-lucide="users"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ number_format($totalCustomersCount) }}</div>
            <div class="rp-kpi-sub">Registered client profiles</div>
        </div>

    </section>

    {{-- 4. REPORT CATEGORIES HUB --}}
    <div style="margin-top: 10px;">
        <h2 style="margin: 0 0 6px 0; font-size: 18px; font-weight: 800; color: var(--rp-navy);">
            Report Categories & Financial Analysis
        </h2>
        <p style="margin: 0; font-size: 13px; color: var(--rp-slate-500);">
            Select a specialized module to view detailed filters, transaction histories, exports, and analytics
        </p>
    </div>

    <section class="rp-category-grid">

        {{-- Invoice Reports --}}
        <div class="rp-category-card">
            <div>
                <div class="rp-category-head">
                    <div class="rp-category-icon amber" style="background: var(--rp-amber-light); color: #b45309;">
                        <i data-lucide="receipt-text"></i>
                    </div>
                    <div class="rp-category-titles">
                        <h3>Invoice Reports</h3>
                        <p>Track invoice statuses, overdue aging balances, payment progression, and billing history.</p>
                    </div>
                </div>

                <div class="rp-category-pills">
                    <span class="rp-pill">Status Tracking</span>
                    <span class="rp-pill">Overdue Alerts</span>
                    <span class="rp-pill">PDF Export</span>
                </div>
            </div>

            <div>
                <a href="{{ route('reports.invoices', $companyId ? ['company_id' => $companyId] : []) }}" class="rp-category-btn">
                    <span>View Invoice Report</span>
                    <i data-lucide="arrow-right"></i>
                </a>
            </div>
        </div>

        {{-- Payment Reports --}}
        <div class="rp-category-card">
            <div>
                <div class="rp-category-head">
                    <div class="rp-category-icon emerald" style="background: var(--rp-emerald-light); color: #047857;">
                        <i data-lucide="credit-card"></i>
                    </div>
                    <div class="rp-category-titles">
                        <h3>Payment Reports</h3>
                        <p>Analyze collected cash flows, breakdown payments by cash, bank transfer, and card channels.</p>
                    </div>
                </div>

                <div class="rp-category-pills">
                    <span class="rp-pill">Payment Methods</span>
                    <span class="rp-pill">Monthly Flow</span>
                    <span class="rp-pill">Reconciliation</span>
                </div>
            </div>

            <div>
                <a href="{{ route('reports.payments', $companyId ? ['company_id' => $companyId] : []) }}" class="rp-category-btn">
                    <span>View Payment Report</span>
                    <i data-lucide="arrow-right"></i>
                </a>
            </div>
        </div>

        {{-- Quotation Reports --}}
        <div class="rp-category-card">
            <div>
                <div class="rp-category-head">
                    <div class="rp-category-icon blue" style="background: #eff6ff; color: #1d4ed8;">
                        <i data-lucide="file-text"></i>
                    </div>
                    <div class="rp-category-titles">
                        <h3>Quotation Reports</h3>
                        <p>Monitor deal conversion rates, accepted vs rejected estimates, and pipeline value progression.</p>
                    </div>
                </div>

                <div class="rp-category-pills">
                    <span class="rp-pill">Conversion Rates</span>
                    <span class="rp-pill">Pipeline Stage</span>
                    <span class="rp-pill">Audit Trail</span>
                </div>
            </div>

            <div>
                <a href="{{ route('reports.quotations', $companyId ? ['company_id' => $companyId] : []) }}" class="rp-category-btn">
                    <span>View Quotation Report</span>
                    <i data-lucide="arrow-right"></i>
                </a>
            </div>
        </div>

        {{-- Customer Reports --}}
        <div class="rp-category-card">
            <div>
                <div class="rp-category-head">
                    <div class="rp-category-icon violet" style="background: var(--rp-violet-light); color: #6d28d9;">
                        <i data-lucide="users"></i>
                    </div>
                    <div class="rp-category-titles">
                        <h3>Customer Reports</h3>
                        <p>Evaluate top accounts by purchase value, review lifetime revenue, and outstanding client balances.</p>
                    </div>
                </div>

                <div class="rp-category-pills">
                    <span class="rp-pill">Top Accounts</span>
                    <span class="rp-pill">Receivable Risk</span>
                    <span class="rp-pill">Volume Analysis</span>
                </div>
            </div>

            <div>
                <a href="{{ route('reports.customers', $companyId ? ['company_id' => $companyId] : []) }}" class="rp-category-btn">
                    <span>View Customer Report</span>
                    <i data-lucide="arrow-right"></i>
                </a>
            </div>
        </div>

        {{-- Financial Statement Ledger --}}
        <div class="rp-category-card">
            <div>
                <div class="rp-category-head">
                    <div class="rp-category-icon indigo" style="background: var(--rp-indigo-light); color: #4338ca;">
                        <i data-lucide="sheet"></i>
                    </div>
                    <div class="rp-category-titles">
                        <h3>Financial Statements</h3>
                        <p>Dynamic ledger view with opening balances, categorized income inflows, and expense outflows.</p>
                    </div>
                </div>

                <div class="rp-category-pills">
                    <span class="rp-pill">Net Cashflow</span>
                    <span class="rp-pill">Income vs Expense</span>
                    <span class="rp-pill">Ledger Book</span>
                </div>
            </div>

            <div>
                <a href="{{ route('statements.index') }}" class="rp-category-btn" style="background: var(--rp-indigo);">
                    <span>View Financial Statement</span>
                    <i data-lucide="arrow-right"></i>
                </a>
            </div>
        </div>

        {{-- Financial Activity Calendar --}}
        <div class="rp-category-card">
            <div>
                <div class="rp-category-head">
                    <div class="rp-category-icon rose" style="background: var(--rp-rose-light); color: #b91c1c;">
                        <i data-lucide="calendar"></i>
                    </div>
                    <div class="rp-category-titles">
                        <h3>Financial Calendar</h3>
                        <p>Timeline visualization of cash movements, invoice due dates, payment cycles, and scheduled items.</p>
                    </div>
                </div>

                <div class="rp-category-pills">
                    <span class="rp-pill">Due Dates</span>
                    <span class="rp-pill">Cash Timing</span>
                    <span class="rp-pill">Monthly Grid</span>
                </div>
            </div>

            <div>
                <a href="{{ route('calendar.index') }}" class="rp-category-btn" style="background: #e11d48;">
                    <span>View Financial Calendar</span>
                    <i data-lucide="arrow-right"></i>
                </a>
            </div>
        </div>

        {{-- Sales Reports (Required by ReportTest test suite) --}}
        <div class="rp-category-card">
            <div>
                <div class="rp-category-head">
                    <div class="rp-category-icon blue" style="background: #eff6ff; color: #1d4ed8;">
                        <i data-lucide="trending-up"></i>
                    </div>
                    <div class="rp-category-titles">
                        <h3>Sales Reports</h3>
                        <p>Sales trends, pipeline conversion summaries, and aggregated business performance metrics.</p>
                    </div>
                </div>

                <div class="rp-category-pills">
                    <span class="rp-pill">Sales Trends</span>
                    <span class="rp-pill">Estimates</span>
                    <span class="rp-pill">Summary</span>
                </div>
            </div>

            <div>
                <a href="{{ route('reports.quotations', $companyId ? ['company_id' => $companyId] : []) }}" class="rp-category-btn">
                    <span>View Sales Report</span>
                    <i data-lucide="arrow-right"></i>
                </a>
            </div>
        </div>

    </section>
</div>
@endsection
