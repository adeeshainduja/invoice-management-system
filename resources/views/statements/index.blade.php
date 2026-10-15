@extends('layouts.app')

@section('title', 'Financial Statement - ' . $periodLabel)

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/statements.css') }}">
@endsection

@section('content')
<div class="statement-wrapper">

    {{-- 1. BREADCRUMB --}}
    <div class="st-breadcrumb">
        <a href="{{ route('dashboard') }}">Dashboard</a>
        <span class="st-breadcrumb-separator">›</span>
        <span class="st-breadcrumb-current">Financial Statement</span>
    </div>

    {{-- 2. EXECUTIVE PAGE HEADER --}}
    <div class="st-header">
        <div class="st-header-title-box">
            <h1>
                <i data-lucide="sheet" style="color: #1f73df; width: 28px; height: 28px;"></i>
                Financial Statement
                <span class="st-badge-period">
                    <i data-lucide="calendar" style="width: 13px; height: 13px;"></i>
                    {{ $periodLabel }}
                </span>
            </h1>
            <p>
                Comprehensive cashflow & transaction ledger for 
                <strong>{{ $company->company_name ?? 'Active Company' }}</strong>
            </p>
        </div>

        <div class="st-header-actions">
            <button type="button" onclick="window.print()" class="st-btn st-btn-print" title="Print or export as PDF">
                <i data-lucide="printer" style="width: 16px; height: 16px;"></i>
                Print Statement
            </button>
            <a href="{{ route('incomes.create') }}" class="st-btn st-btn-primary">
                <i data-lucide="plus-circle" style="width: 16px; height: 16px;"></i>
                Add Income
            </a>
            <a href="{{ route('expenses.create') }}" class="st-btn" style="background: #dc2626; color: #fff;">
                <i data-lucide="minus-circle" style="width: 16px; height: 16px;"></i>
                Add Expense
            </a>
        </div>
    </div>

    {{-- 3. EXECUTIVE KPI METRICS (HIGH DENSITY CARDS) --}}
    <div class="st-kpi-grid">
        {{-- Card 1: Opening Balance --}}
        <div class="st-kpi-card kpi-opening">
            <div class="st-kpi-top">
                <span class="st-kpi-label">Opening Balance</span>
                <div class="st-kpi-icon-pill">
                    <i data-lucide="history" style="width: 18px; height: 18px;"></i>
                </div>
            </div>
            <div class="st-kpi-value">
                {{ $currency }} {{ number_format($openingBalance, 2) }}
            </div>
            <div class="st-kpi-meta">
                <i data-lucide="clock" style="width: 13px; height: 13px;"></i>
                Prior to {{ $periodLabel }} start
            </div>
        </div>

        {{-- Card 2: Total Inflow (Income) --}}
        <div class="st-kpi-card kpi-income">
            <div class="st-kpi-top">
                <span class="st-kpi-label">Total Inflow (Income)</span>
                <div class="st-kpi-icon-pill">
                    <i data-lucide="arrow-down-left" style="width: 18px; height: 18px;"></i>
                </div>
            </div>
            <div class="st-kpi-value">
                +{{ $currency }} {{ number_format($totalIncome, 2) }}
            </div>
            <div class="st-kpi-meta">
                <i data-lucide="trending-up" style="width: 13px; height: 13px;"></i>
                Invoice billings & direct receipts
            </div>
        </div>

        {{-- Card 3: Total Outflow (Expenses) --}}
        <div class="st-kpi-card kpi-expense">
            <div class="st-kpi-top">
                <span class="st-kpi-label">Total Outflow (Expenses)</span>
                <div class="st-kpi-icon-pill">
                    <i data-lucide="arrow-up-right" style="width: 18px; height: 18px;"></i>
                </div>
            </div>
            <div class="st-kpi-value">
                -{{ $currency }} {{ number_format($totalExpense, 2) }}
            </div>
            <div class="st-kpi-meta">
                <i data-lucide="trending-down" style="width: 13px; height: 13px;"></i>
                Operational & overhead expenses
            </div>
        </div>

        {{-- Card 4: Net Balance & Closing --}}
        <div class="st-kpi-card kpi-net">
            <div class="st-kpi-top">
                <span class="st-kpi-label">Closing Cash Position</span>
                <div class="st-kpi-icon-pill">
                    <i data-lucide="wallet" style="width: 18px; height: 18px;"></i>
                </div>
            </div>
            <div class="st-kpi-value" style="color: {{ $closingBalance >= 0 ? '#0f172a' : '#dc2626' }};">
                {{ $currency }} {{ number_format($closingBalance, 2) }}
            </div>
            <div class="st-kpi-meta">
                <span style="font-weight: 700; color: {{ $netBalance >= 0 ? '#059669' : '#dc2626' }};">
                    {{ $netBalance >= 0 ? '+' : '' }}{{ $currency }} {{ number_format($netBalance, 2) }}
                </span>
                net period movement
            </div>
        </div>
    </div>

    {{-- 4. FILTER CONTROL BAR & PERIOD CHIPS --}}
    <div class="st-filter-card">
        <form method="GET" action="{{ route('statements.index') }}" class="st-filter-form">
            {{-- Search Input --}}
            <div class="st-input-icon-wrap">
                <i data-lucide="search"></i>
                <input
                    type="text"
                    name="search"
                    placeholder="Search by description, ref, invoice #..."
                    value="{{ request('search') }}"
                >
            </div>

            {{-- Month Dropdown --}}
            <div class="st-select-box">
                <select name="month" id="filterMonthSelect">
                    <option value="all" {{ (string)$selectedMonth === 'all' ? 'selected' : '' }}>All Months (Full Year)</option>
                    @for($m = 1; $m <= 12; $m++)
                        @php $mName = DateTime::createFromFormat('!m', $m)->format('F'); @endphp
                        <option value="{{ $m }}" {{ (string)$selectedMonth === (string)$m ? 'selected' : '' }}>
                            {{ $mName }}
                        </option>
                    @endfor
                </select>
                <i data-lucide="chevron-down"></i>
            </div>

            {{-- Year Dropdown --}}
            <div class="st-select-box">
                <select name="year" id="filterYearSelect">
                    @foreach($availableYears as $year)
                        <option value="{{ $year }}" {{ (int)$selectedYear === (int)$year ? 'selected' : '' }}>
                            {{ $year }}
                        </option>
                    @endforeach
                </select>
                <i data-lucide="chevron-down"></i>
            </div>

            {{-- Payment Method Dropdown --}}
            <div class="st-select-box">
                <select name="payment_method">
                    <option value="">All Payment Methods</option>
                    @foreach($paymentMethods as $pm)
                        <option value="{{ $pm->code }}" {{ request('payment_method') === $pm->code ? 'selected' : '' }}>
                            {{ $pm->name }}
                        </option>
                    @endforeach
                </select>
                <i data-lucide="chevron-down"></i>
            </div>

            {{-- Action Buttons --}}
            <div class="st-filter-btn-group">
                <button type="submit" class="st-btn-apply">
                    <i data-lucide="filter" style="width: 14px; height: 14px;"></i>
                    Apply
                </button>
                @if(request()->anyFilled(['search', 'payment_method']) || request('month') !== null || request('year') !== null)
                    <a href="{{ route('statements.index') }}" class="st-btn-reset" title="Reset to current month">
                        <i data-lucide="rotate-ccw" style="width: 14px; height: 14px;"></i>
                        Current
                    </a>
                @endif
            </div>
        </form>

        {{-- Quick Month Select Chips --}}
        <div class="st-period-chips">
            <span style="font-size: 11.5px; font-weight: 700; color: #94a3b8; text-transform: uppercase; margin-right: 4px;">Months:</span>
            <a
                href="{{ route('statements.index', ['year' => $selectedYear, 'month' => 'all']) }}"
                class="st-chip {{ (string)$selectedMonth === 'all' ? 'active' : '' }}"
            >
                Full Year
            </a>
            @for($m = 1; $m <= 12; $m++)
                @php $mShort = DateTime::createFromFormat('!m', $m)->format('M'); @endphp
                <a
                    href="{{ route('statements.index', ['year' => $selectedYear, 'month' => $m]) }}"
                    class="st-chip {{ (string)$selectedMonth === (string)$m ? 'active' : '' }}"
                >
                    {{ $mShort }}
                </a>
            @endfor
        </div>
    </div>

    {{-- 5. LEDGER TABLE CARD --}}
    <div class="st-table-card">
        <div class="st-table-header-bar">
            <h3>
                <i data-lucide="list-ordered" style="color: #64748b; width: 18px; height: 18px;"></i>
                Chronological Cashflow Ledger
                <span class="st-table-count-badge">{{ $transactions->count() }} Entries</span>
            </h3>
            <div style="font-size: 12.5px; color: #64748b;">
                Currency: <strong>{{ $currency }}</strong>
            </div>
        </div>

        <div class="st-table-wrap">
            <table class="st-table">
                <thead>
                    <tr>
                        <th style="width: 120px;">Date</th>
                        <th>Description / Details</th>
                        <th style="width: 180px;">Category & Classification</th>
                        <th style="width: 130px;">Method</th>
                        <th style="text-align: right; width: 140px; color: #059669;">Inflow (+)</th>
                        <th style="text-align: right; width: 140px; color: #dc2626;">Outflow (-)</th>
                        <th style="text-align: right; width: 150px;">Running Balance</th>
                    </tr>
                </thead>
                <tbody>
                    {{-- 5.1 Opening Balance Row --}}
                    <tr class="st-row-opening">
                        <td>
                            <div class="st-date-cell">
                                <span class="st-date-main">Period Start</span>
                                <span class="st-date-sub">Initial Fund</span>
                            </div>
                        </td>
                        <td colspan="3">
                            <span style="font-weight: 700; color: #334155;">Opening Cash & Bank Balance</span>
                            <span style="color: #64748b; font-size: 12px; margin-left: 8px;">(Cumulative prior balance)</span>
                        </td>
                        <td class="st-cell-num st-amt-null">-</td>
                        <td class="st-cell-num st-amt-null">-</td>
                        <td class="st-cell-num st-amt-balance">
                            {{ $currency }} {{ number_format($openingBalance, 2) }}
                        </td>
                    </tr>

                    {{-- 5.2 Transaction Rows --}}
                    @forelse($transactions as $tx)
                        <tr>
                            {{-- Date --}}
                            <td>
                                <div class="st-date-cell">
                                    <span class="st-date-main">{{ $tx->date->format('d M Y') }}</span>
                                    <span class="st-date-sub">{{ $tx->date->format('l') }}</span>
                                </div>
                            </td>

                            {{-- Description & Reference --}}
                            <td class="st-desc-cell">
                                <span class="st-desc-title">{{ $tx->description }}</span>
                                @if($tx->reference)
                                    <span class="st-desc-ref">
                                        <i data-lucide="tag" style="width: 11px; height: 11px;"></i>
                                        {{ $tx->reference }}
                                    </span>
                                @endif
                            </td>

                            {{-- Category / Source --}}
                            <td>
                                @if($tx->entry_type === 'INCOME')
                                    @if($tx->source_type === 'INVOICE_PAYMENT')
                                        <span class="st-badge st-badge-invoice" title="Received against Invoice #{{ $tx->invoice_number }}">
                                            <i data-lucide="receipt-text" style="width: 12px; height: 12px;"></i>
                                            Inv #{{ $tx->invoice_number ?? $tx->invoice_id }}
                                        </span>
                                    @else
                                        <span class="st-badge st-badge-income">
                                            <i data-lucide="plus" style="width: 12px; height: 12px;"></i>
                                            {{ $tx->category_name ?? 'Direct Income' }}
                                        </span>
                                    @endif
                                @else
                                    <span class="st-badge st-badge-expense">
                                        <i data-lucide="minus" style="width: 12px; height: 12px;"></i>
                                        {{ $tx->category_name ?? 'Expense' }}
                                    </span>
                                @endif
                            </td>

                            {{-- Payment Method --}}
                            <td>
                                <span class="st-pm-pill">
                                    @if(in_array(strtoupper($tx->payment_method), ['CASH']))
                                        <i data-lucide="banknote" style="width: 12px; height: 12px; color: #16a34a;"></i>
                                    @elseif(in_array(strtoupper($tx->payment_method), ['BANK_TRANSFER', 'BANK_DEPOSIT']))
                                        <i data-lucide="building" style="width: 12px; height: 12px; color: #2563eb;"></i>
                                    @elseif(in_array(strtoupper($tx->payment_method), ['CARD']))
                                        <i data-lucide="credit-card" style="width: 12px; height: 12px; color: #7c3aed;"></i>
                                    @elseif(in_array(strtoupper($tx->payment_method), ['CHEQUE']))
                                        <i data-lucide="file-check-2" style="width: 12px; height: 12px; color: #ea580c;"></i>
                                    @else
                                        <i data-lucide="circle-dot" style="width: 12px; height: 12px; color: #64748b;"></i>
                                    @endif
                                    {{ str_replace('_', ' ', strtolower($tx->payment_method)) }}
                                </span>
                            </td>

                            {{-- Inflow Amount (Green) --}}
                            <td class="st-cell-num">
                                @if($tx->income_amount > 0)
                                    <span class="st-amt-income">
                                        +{{ number_format((float) $tx->income_amount, 2) }}
                                    </span>
                                @else
                                    <span class="st-amt-null">-</span>
                                @endif
                            </td>

                            {{-- Outflow Amount (Red) --}}
                            <td class="st-cell-num">
                                @if($tx->expense_amount > 0)
                                    <span class="st-amt-expense">
                                        -{{ number_format((float) $tx->expense_amount, 2) }}
                                    </span>
                                @else
                                    <span class="st-amt-null">-</span>
                                @endif
                            </td>

                            {{-- Running Balance --}}
                            <td class="st-cell-num st-amt-balance">
                                {{ $currency }} {{ number_format((float) $tx->running_balance, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="st-empty-state">
                                    <div class="st-empty-icon">
                                        <i data-lucide="file-spreadsheet" style="width: 26px; height: 26px;"></i>
                                    </div>
                                    <h4 class="st-empty-title">No transactions found</h4>
                                    <p class="st-empty-desc">
                                        There are no recorded income or expense entries for {{ $periodLabel }}.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>

                {{-- 5.3 Closing Summary Footer --}}
                @if($transactions->isNotEmpty())
                    <tfoot>
                        <tr>
                            <td colspan="4" class="st-foot-label">
                                Period Movement & Closing Position
                            </td>
                            <td class="st-cell-num st-amt-income" style="font-size: 15px;">
                                +{{ number_format($totalIncome, 2) }}
                            </td>
                            <td class="st-cell-num st-amt-expense" style="font-size: 15px;">
                                -{{ number_format($totalExpense, 2) }}
                            </td>
                            <td class="st-cell-num st-amt-balance" style="font-size: 15px;">
                                {{ $currency }} {{ number_format($closingBalance, 2) }}
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

</div>
@endsection
