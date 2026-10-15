@extends('layouts.app')

@section('title', 'Company Expenses')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/expenses.css') }}">
@endsection

@section('content')
    {{-- BREADCRUMB --}}
    <div class="breadcrumb">
        <a href="{{ route('dashboard') }}">Home</a>
        <span>›</span>
        <span>Daily Expenses</span>
    </div>

    {{-- PAGE HEADING --}}
    <div class="page-heading">
        <div>
            <h1>Daily Expenses</h1>
            <p>Record and monitor company operating costs, rent, utilities, vendor bills, and input VAT</p>
        </div>
        @if(auth()->user()->hasPermission('expenses.create'))
            <a href="{{ route('expenses.create') }}" class="btn-primary">
                <i data-lucide="plus-circle"></i>
                Record Expense
            </a>
        @endif
    </div>

    {{-- STATS GRID --}}
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon red">
                <i data-lucide="wallet"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Today's Expense</span>
                <strong>{{ $currency }} {{ number_format($stats['today_total'], 2) }}</strong>
                <small>{{ $stats['today_count'] }} transactions today</small>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon orange">
                <i data-lucide="calendar-days"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">This Month</span>
                <strong>{{ $currency }} {{ number_format($stats['month_total'], 2) }}</strong>
                <small>{{ $stats['month_count'] }} transactions this month</small>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon purple">
                <i data-lucide="receipt"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Net Expenditure</span>
                <strong>{{ $currency }} {{ number_format($stats['net_total'], 2) }}</strong>
                <small>Pre-tax total expenses</small>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon blue">
                <i data-lucide="percent"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Input VAT Paid</span>
                <strong>{{ $currency }} {{ number_format($stats['vat_total'], 2) }}</strong>
                <small>Claimable tax amount</small>
            </div>
        </div>
    </div>

    {{-- FILTERS CARD --}}
    <div class="filter-card">
        <form method="GET" action="{{ route('expenses.index') }}" class="filters">
            <div class="search-box">
                <i data-lucide="search"></i>
                <input
                    type="text"
                    name="search"
                    placeholder="Search comment, voucher, receipt #..."
                    value="{{ request('search') }}"
                >
            </div>

            <select name="category_id">
                <option value="">All Categories</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>

            <select name="payment_method">
                <option value="">All Methods</option>
                @if(isset($paymentMethods) && $paymentMethods->isNotEmpty())
                    @foreach($paymentMethods as $pm)
                        <option value="{{ $pm->code }}" {{ request('payment_method') === $pm->code ? 'selected' : '' }}>
                            {{ $pm->name }}
                        </option>
                    @endforeach
                @else
                    <option value="CASH" {{ request('payment_method') === 'CASH' ? 'selected' : '' }}>Cash</option>
                    <option value="BANK_TRANSFER" {{ request('payment_method') === 'BANK_TRANSFER' ? 'selected' : '' }}>Bank Transfer</option>
                    <option value="CARD" {{ request('payment_method') === 'CARD' ? 'selected' : '' }}>Card</option>
                    <option value="CHEQUE" {{ request('payment_method') === 'CHEQUE' ? 'selected' : '' }}>Cheque</option>
                    <option value="OTHER" {{ request('payment_method') === 'OTHER' ? 'selected' : '' }}>Other</option>
                @endif
            </select>

            <input
                type="date"
                name="from_date"
                placeholder="From Date"
                value="{{ request('from_date') }}"
            >

            <input
                type="date"
                name="to_date"
                placeholder="To Date"
                value="{{ request('to_date') }}"
            >

            <button type="submit" class="filter-btn">
                <i data-lucide="filter"></i>
                Filter
            </button>

            @if(request()->anyFilled(['search', 'category_id', 'payment_method', 'from_date', 'to_date']))
                <a href="{{ route('expenses.index') }}" class="reset-btn">
                    <i data-lucide="rotate-ccw"></i>
                    Reset
                </a>
            @endif
        </form>
    </div>

    {{-- TABLE CARD --}}
    <div class="table-card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Category</th>
                        <th>Expense Comment / Description</th>
                        <th>Net Amount</th>
                        <th>VAT Amount</th>
                        <th>Total Amount</th>
                        <th>Method</th>
                        <th>Ref / Voucher</th>
                        <th>Receipt</th>
                        <th>Recorded By</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($expenses as $expense)
                        <tr>
                            <td style="white-space: nowrap;">
                                <strong>{{ $expense->expense_date?->format('d M Y') }}</strong>
                            </td>
                            <td>
                                <span class="badge badge-purple">{{ $expense->category?->name ?? 'General' }}</span>
                            </td>
                            <td>
                                <span title="{{ $expense->title }}">{{ Str::limit($expense->title, 45) }}</span>
                            </td>
                            <td class="amount-col">
                                {{ $currency }} {{ number_format((float) $expense->net_amount, 2) }}
                            </td>
                            <td>
                                @if($expense->vat_enabled && (float) $expense->vat_amount > 0)
                                    <span style="color: #2563eb; font-weight: 600;">
                                        {{ $currency }} {{ number_format((float) $expense->vat_amount, 2) }}
                                    </span>
                                    <small style="color: var(--muted); display: block;">({{ $expense->vat_percentage }}%)</small>
                                @else
                                    <span style="color: var(--muted); font-size: 11px;">0.00</span>
                                @endif
                            </td>
                            <td class="amount-col" style="color: #e11d48; font-size: 14px;">
                                {{ $currency }} {{ number_format((float) $expense->total_amount, 2) }}
                            </td>
                            <td>
                                <small style="font-weight: 600; text-transform: capitalize;">
                                    {{ str_replace('_', ' ', strtolower($expense->payment_method)) }}
                                </small>
                            </td>
                            <td>
                                <small>{{ $expense->reference ?? '-' }}</small>
                            </td>
                            <td>
                                @if($expense->receipt_path)
                                    <a
                                        href="{{ asset($expense->receipt_path) }}"
                                        target="_blank"
                                        class="receipt-link"
                                        title="View Receipt File"
                                    >
                                        <i data-lucide="paperclip"></i>
                                        Receipt
                                    </a>
                                @else
                                    <span style="color: var(--muted); font-size: 11px;">None</span>
                                @endif
                            </td>
                            <td>
                                <small>{{ $expense->creator?->name ?? 'System' }}</small>
                            </td>
                            <td style="text-align: right;">
                                <div class="action-btns" style="justify-content: flex-end;">
                                    @if(auth()->user()->hasPermission('expenses.edit'))
                                        <a
                                            href="{{ route('expenses.edit', $expense->id) }}"
                                            class="action-btn"
                                            title="Edit Expense"
                                        >
                                            <i data-lucide="pencil"></i>
                                        </a>
                                    @endif
                                    @if(auth()->user()->hasPermission('expenses.delete'))
                                        <form
                                            action="{{ route('expenses.destroy', $expense->id) }}"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this expense record?');"
                                            style="display: inline;"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="action-btn delete-btn" title="Delete Expense">
                                                <i data-lucide="trash-2"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" style="text-align: center; padding: 40px; color: var(--muted);">
                                <i data-lucide="receipt" style="width: 40px; height: 40px; margin-bottom: 8px; opacity: 0.5;"></i>
                                <p style="margin: 0; font-size: 14px;">No expense records found matching your filters.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($expenses->hasPages())
            <div class="table-footer">
                <div>
                    <small style="color: var(--muted);">
                        Showing {{ $expenses->firstItem() }} to {{ $expenses->lastItem() }} of {{ $expenses->total() }} records
                    </small>
                </div>
                <div>
                    {{ $expenses->links() }}
                </div>
            </div>
        @endif
    </div>
@endsection
