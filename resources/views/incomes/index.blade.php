@extends('layouts.app')

@section('title', 'Company Income')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/incomes.css') }}">
@endsection

@section('content')
    {{-- BREADCRUMB --}}
    <div class="breadcrumb">
        <a href="{{ route('dashboard') }}">Home</a>
        <span>›</span>
        <span>Daily Income</span>
    </div>

    {{-- PAGE HEADING --}}
    <div class="page-heading">
        <div>
            <h1>Daily Income</h1>
            <p>Track all company inflows, invoice payments, capital contributions, and project commissions</p>
        </div>
        @if(auth()->user()->hasPermission('incomes.create'))
            <a href="{{ route('incomes.create') }}" class="btn-primary">
                <i data-lucide="plus-circle"></i>
                Record Income
            </a>
        @endif
    </div>

    {{-- STATS GRID --}}
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon green">
                <i data-lucide="calendar-check"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Today's Income</span>
                <strong>{{ $currency }} {{ number_format($stats['today_total'], 2) }}</strong>
                <small>{{ $stats['today_count'] }} transactions today</small>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon blue">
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
                <span class="stat-label">Invoice Payments</span>
                <strong>{{ $currency }} {{ number_format($stats['invoice_total'], 2) }}</strong>
                <small>From customer billings</small>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon orange">
                <i data-lucide="coins"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Direct / Other</span>
                <strong>{{ $currency }} {{ number_format($stats['direct_total'], 2) }}</strong>
                <small>Capital, commissions, fees</small>
            </div>
        </div>
    </div>

    {{-- FILTERS CARD --}}
    <div class="filter-card">
        <form method="GET" action="{{ route('incomes.index') }}" class="filters">
            <div class="search-box">
                <i data-lucide="search"></i>
                <input
                    type="text"
                    name="search"
                    placeholder="Search comment, ref, invoice #..."
                    value="{{ request('search') }}"
                >
            </div>

            <select name="source_type">
                <option value="">All Sources</option>
                <option value="DIRECT_INCOME" {{ request('source_type') === 'DIRECT_INCOME' ? 'selected' : '' }}>Direct Income Only</option>
                <option value="INVOICE_PAYMENT" {{ request('source_type') === 'INVOICE_PAYMENT' ? 'selected' : '' }}>Invoice Payments Only</option>
            </select>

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

            @if(request()->anyFilled(['search', 'source_type', 'category_id', 'payment_method', 'from_date', 'to_date']))
                <a href="{{ route('incomes.index') }}" class="reset-btn">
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
                        <th>Source</th>
                        <th>Category</th>
                        <th>Comment / Description</th>
                        <th>Base Amount</th>
                        <th>Tax Breakdown</th>
                        <th>Total Received</th>
                        <th>Method</th>
                        <th>Recorded By</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($incomes as $income)
                        <tr>
                            <td style="white-space: nowrap;">
                                <strong>{{ $income->income_date?->format('d M Y') }}</strong>
                            </td>
                            <td>
                                @if($income->source_type === 'INVOICE_PAYMENT')
                                    <span class="badge badge-blue">
                                        <i data-lucide="file-check-2"></i>
                                        Invoice #{{ $income->invoice?->invoice_number ?? $income->invoice_id }}
                                    </span>
                                @else
                                    <span class="badge badge-green">
                                        <i data-lucide="coins"></i>
                                        Direct Income
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="badge badge-gray">{{ $income->category?->name ?? 'Uncategorized' }}</span>
                            </td>
                            <td>
                                <span title="{{ $income->title }}">{{ Str::limit($income->title, 40) }}</span>
                                @if($income->reference)
                                    <br><small style="color: var(--muted);">Ref: {{ $income->reference }}</small>
                                @endif
                            </td>
                            <td class="amount-col">
                                {{ $currency }} {{ number_format((float) $income->amount, 2) }}
                            </td>
                            <td>
                                @if($income->vat_enabled && (float) $income->vat_amount > 0)
                                    <span class="tax-pill">VAT ({{ $income->vat_percentage }}%): {{ number_format((float) $income->vat_amount, 2) }}</span>
                                @endif
                                @if($income->sscl_enabled && (float) $income->sscl_amount > 0)
                                    <span class="tax-pill">SSCL ({{ $income->sscl_percentage }}%): {{ number_format((float) $income->sscl_amount, 2) }}</span>
                                @endif
                                @if(! $income->vat_enabled && ! $income->sscl_enabled)
                                    <span style="color: var(--muted); font-size: 11px;">-</span>
                                @endif
                            </td>
                            <td class="amount-col" style="color: #059669; font-size: 14px;">
                                {{ $currency }} {{ number_format((float) $income->total_amount, 2) }}
                            </td>
                            <td>
                                <small style="font-weight: 600; text-transform: capitalize;">
                                    {{ str_replace('_', ' ', strtolower($income->payment_method)) }}
                                </small>
                            </td>
                            <td>
                                <small>{{ $income->creator?->name ?? 'System' }}</small>
                            </td>
                            <td style="text-align: right;">
                                <div class="action-btns" style="justify-content: flex-end;">
                                    @if($income->source_type === 'INVOICE_PAYMENT' && $income->invoice_id)
                                        <a
                                            href="{{ route('invoices.show', $income->invoice_id) }}"
                                            class="action-btn"
                                            title="View Invoice"
                                        >
                                            <i data-lucide="eye"></i>
                                        </a>
                                    @else
                                        @if(auth()->user()->hasPermission('incomes.edit'))
                                            <a
                                                href="{{ route('incomes.edit', $income->id) }}"
                                                class="action-btn"
                                                title="Edit Income"
                                            >
                                                <i data-lucide="pencil"></i>
                                            </a>
                                        @endif
                                        @if(auth()->user()->hasPermission('incomes.delete'))
                                            <form
                                                action="{{ route('incomes.destroy', $income->id) }}"
                                                method="POST"
                                                onsubmit="return confirm('Are you sure you want to delete this income entry?');"
                                                style="display: inline;"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="action-btn delete-btn" title="Delete Income">
                                                    <i data-lucide="trash-2"></i>
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" style="text-align: center; padding: 40px; color: var(--muted);">
                                <i data-lucide="receipt-text" style="width: 40px; height: 40px; margin-bottom: 8px; opacity: 0.5;"></i>
                                <p style="margin: 0; font-size: 14px;">No income entries found matching your criteria.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($incomes->hasPages())
            <div class="table-footer">
                <div>
                    <small style="color: var(--muted);">
                        Showing {{ $incomes->firstItem() }} to {{ $incomes->lastItem() }} of {{ $incomes->total() }} records
                    </small>
                </div>
                <div>
                    {{ $incomes->links() }}
                </div>
            </div>
        @endif
    </div>
@endsection
