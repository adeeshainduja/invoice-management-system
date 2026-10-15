@extends('layouts.app')

@section('title', 'Quotation Reports')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/reports.css') }}">
    <style>
        .pipeline-card {
            background: #ffffff;
            border: 1px solid var(--rp-slate-200);
            border-radius: var(--rp-radius);
            padding: 22px;
            box-shadow: var(--rp-shadow-sm);
        }
        .pipeline-card h2 {
            font-size: 15px;
            font-weight: 700;
            color: var(--rp-navy);
            margin: 0 0 16px 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .pipeline-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
            gap: 12px;
        }
        .pipeline-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 14px 10px;
            border-radius: 10px;
            background: #f8fafc;
            border: 1px solid var(--rp-slate-200);
            gap: 4px;
            transition: all 0.15s ease;
        }
        .pipeline-item:hover {
            transform: translateY(-2px);
            box-shadow: var(--rp-shadow-sm);
        }
        .pipeline-item .pipeline-count {
            font-size: 24px;
            font-weight: 800;
            color: var(--rp-navy);
            line-height: 1;
            font-variant-numeric: tabular-nums;
        }
        .pipeline-item .pipeline-label {
            font-size: 11.5px;
            font-weight: 600;
            color: var(--rp-slate-500);
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .pipeline-item.draft-item { border-color: #cbd5e1; }
        .pipeline-item.sent-item { border-color: #bfdbfe; }
        .pipeline-item.accepted-item { border-color: #a7f3d0; background: #f0fdf4; }
        .pipeline-item.rejected-item { border-color: #fecaca; background: #fef2f2; }
        .pipeline-item.expired-item { border-color: #fde68a; background: #fffbeb; }
        .pipeline-item.converted-item { border-color: #ddd6fe; background: #f5f3ff; }

        .conversion-rate-bar {
            margin-top: 18px;
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .conversion-rate-label {
            font-size: 13px;
            font-weight: 600;
            color: var(--rp-slate-600);
            white-space: nowrap;
        }
        .rate-track {
            flex: 1;
            height: 10px;
            background: var(--rp-slate-200);
            border-radius: 99px;
            overflow: hidden;
        }
        .rate-fill {
            height: 100%;
            background: linear-gradient(90deg, #1f73df, #8b5cf6);
            border-radius: 99px;
            transition: width 0.5s ease;
        }
        .rate-value {
            font-size: 14px;
            font-weight: 800;
            color: var(--rp-primary);
            white-space: nowrap;
            font-variant-numeric: tabular-nums;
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
        <span class="rp-breadcrumb-curr">Quotation Reports</span>
    </div>

    {{-- 2. PAGE HEADER --}}
    <div class="rp-header">
        <div class="rp-header-titles">
            <h1>
                <i data-lucide="file-text" style="color: #1f73df; width: 28px; height: 28px;"></i>
                Quotation Reports
            </h1>
            <p>Quotation performance, conversion tracking and sales pipeline</p>
        </div>

        <div class="rp-header-actions">
            <a href="{{ route('reports.quotations.pdf', request()->query()) }}" class="rp-btn rp-btn-secondary" title="Export current results as PDF">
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
        <form method="GET" action="{{ route('reports.quotations') }}" class="rp-filter-grid">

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
                    <option value="DRAFT"     {{ $status === 'DRAFT'     ? 'selected' : '' }}>Draft</option>
                    <option value="SENT"      {{ $status === 'SENT'      ? 'selected' : '' }}>Sent</option>
                    <option value="ACCEPTED"  {{ $status === 'ACCEPTED'  ? 'selected' : '' }}>Accepted</option>
                    <option value="REJECTED"  {{ $status === 'REJECTED'  ? 'selected' : '' }}>Rejected</option>
                    <option value="EXPIRED"   {{ $status === 'EXPIRED'   ? 'selected' : '' }}>Expired</option>
                    <option value="CONVERTED" {{ $status === 'CONVERTED' ? 'selected' : '' }}>Converted</option>
                </select>
            </div>

            <div class="rp-filter-actions">
                <button type="submit" class="rp-btn rp-btn-primary">
                    <i data-lucide="search"></i>
                    Search
                </button>

                <a href="{{ route('reports.quotations') }}" class="rp-btn rp-btn-secondary">
                    <i data-lucide="rotate-ccw"></i>
                    Reset
                </a>
            </div>

        </form>
    </section>

    {{-- 4. SUMMARY STATS ROW 1: PRIMARY OVERVIEW --}}
    <section class="rp-kpi-grid">

        {{-- Card 1: Total Quotations --}}
        <div class="rp-kpi-card blue">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Total Quotations</span>
                <div class="rp-kpi-icon blue">
                    <i data-lucide="file-text"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ number_format($totalQuotations) }}</div>
            <div class="rp-kpi-sub">All quotations in range</div>
        </div>

        {{-- Card 2: Total Quotation Value --}}
        <div class="rp-kpi-card violet">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Total Quotation Value</span>
                <div class="rp-kpi-icon violet">
                    <i data-lucide="coins"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ $currency }} {{ number_format($totalQuotationValue, 2) }}</div>
            <div class="rp-kpi-sub">Combined grand total</div>
        </div>

        {{-- Card 3: Accepted Quotations --}}
        <div class="rp-kpi-card emerald">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Accepted Quotations</span>
                <div class="rp-kpi-icon emerald">
                    <i data-lucide="check-circle-2"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ number_format($acceptedQuotations) }}</div>
            <div class="rp-kpi-sub">Client-approved quotes</div>
        </div>

        {{-- Card 4: Converted to Invoice --}}
        <div class="rp-kpi-card indigo">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Converted to Invoice</span>
                <div class="rp-kpi-icon indigo">
                    <i data-lucide="arrow-right-left"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ number_format($convertedQuotations) }}</div>
            <div class="rp-kpi-sub">Quotes with linked invoices</div>
        </div>

    </section>

    {{-- 5. SUMMARY STATS ROW 2: STATUS BREAKDOWN COUNTS --}}
    <section class="rp-kpi-grid-3">

        {{-- Pending --}}
        <div class="rp-kpi-card amber">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Pending Quotations</span>
                <div class="rp-kpi-icon amber">
                    <i data-lucide="clock"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ number_format($pendingQuotations) }}</div>
            <div class="rp-kpi-sub">Draft &amp; sent quotes</div>
        </div>

        {{-- Rejected --}}
        <div class="rp-kpi-card rose">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Rejected Quotations</span>
                <div class="rp-kpi-icon rose">
                    <i data-lucide="x-circle"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ number_format($rejectedQuotations) }}</div>
            <div class="rp-kpi-sub">Client-declined quotes</div>
        </div>

        {{-- Expired --}}
        <div class="rp-kpi-card amber">
            <div class="rp-kpi-head">
                <span class="rp-kpi-label">Expired Quotations</span>
                <div class="rp-kpi-icon amber">
                    <i data-lucide="calendar-x-2"></i>
                </div>
            </div>
            <div class="rp-kpi-value">{{ number_format($expiredQuotations) }}</div>
            <div class="rp-kpi-sub">Past expiry date</div>
        </div>

    </section>

    {{-- 6. QUOTATION STATUS PIPELINE --}}
    <section class="pipeline-card">
        <h2>
            <i data-lucide="git-commit" style="width: 18px; height: 18px; color: var(--rp-primary);"></i>
            Quotation Status Pipeline
        </h2>

        <div class="pipeline-grid">
            <div class="pipeline-item draft-item">
                <span class="pipeline-count">{{ number_format(\App\Models\Quotation::where('status', 'DRAFT')->when($companyId, fn($q) => $q->where('company_id', $companyId))->count()) }}</span>
                <span class="pipeline-label">Draft</span>
            </div>
            <div class="pipeline-item sent-item">
                <span class="pipeline-count">{{ number_format(\App\Models\Quotation::where('status', 'SENT')->when($companyId, fn($q) => $q->where('company_id', $companyId))->count()) }}</span>
                <span class="pipeline-label">Sent</span>
            </div>
            <div class="pipeline-item accepted-item">
                <span class="pipeline-count">{{ number_format($acceptedQuotations) }}</span>
                <span class="pipeline-label">Accepted</span>
            </div>
            <div class="pipeline-item rejected-item">
                <span class="pipeline-count">{{ number_format($rejectedQuotations) }}</span>
                <span class="pipeline-label">Rejected</span>
            </div>
            <div class="pipeline-item expired-item">
                <span class="pipeline-count">{{ number_format($expiredQuotations) }}</span>
                <span class="pipeline-label">Expired</span>
            </div>
            <div class="pipeline-item converted-item">
                <span class="pipeline-count">{{ number_format($convertedQuotations) }}</span>
                <span class="pipeline-label">Converted</span>
            </div>
        </div>

        @php
            $conversionRate = $totalQuotations > 0 ? round(($convertedQuotations / $totalQuotations) * 100, 1) : 0;
        @endphp
        <div class="conversion-rate-bar">
            <span class="conversion-rate-label">Conversion Rate</span>
            <div class="rate-track">
                <div class="rate-fill" style="width: {{ $conversionRate }}%"></div>
            </div>
            <span class="rate-value">{{ $conversionRate }}%</span>
        </div>
    </section>

    {{-- 7. QUOTATION TABLE CARD --}}
    <section class="rp-table-card">
        <div class="rp-table-card-head">
            <h2>
                <i data-lucide="file-check" style="width: 18px; height: 18px; color: var(--rp-primary);"></i>
                Quotation Records
            </h2>
            <span>
                Showing {{ $quotations->firstItem() ?? 0 }} to {{ $quotations->lastItem() ?? 0 }} of {{ $quotations->total() }} quotations
            </span>
        </div>

        <div class="rp-table-wrap">
            <table class="rp-table">
                <thead>
                    <tr>
                        <th>Quotation Number</th>
                        <th>Customer</th>
                        <th>Company</th>
                        <th>Quotation Date</th>
                        <th>Valid Until</th>
                        <th class="num">Amount</th>
                        <th style="text-align: center;">Status</th>
                        <th>Converted Invoice</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($quotations as $quotation)
                        @php
                            $statusClass = strtolower(str_replace('_', '-', $quotation->status));
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $quotation->quotation_number }}</strong>
                            </td>
                            <td>
                                <strong>{{ $quotation->customer?->business_name ?: ($quotation->customer?->customer_name ?: '-') }}</strong>
                                @if($quotation->customer?->customer_name && $quotation->customer?->business_name)
                                    <div style="font-size: 11.5px; color: var(--rp-slate-400);">{{ $quotation->customer->customer_name }}</div>
                                @endif
                            </td>
                            <td>
                                {{ $quotation->company?->name ?: '-' }}
                            </td>
                            <td>
                                {{ $quotation->quotation_date ? \Carbon\Carbon::parse($quotation->quotation_date)->format('d/m/Y') : '-' }}
                            </td>
                            <td>
                                {{ $quotation->expiry_date ? \Carbon\Carbon::parse($quotation->expiry_date)->format('d/m/Y') : '-' }}
                            </td>
                            <td class="num">
                                <strong>{{ $currency }} {{ number_format($quotation->grand_total, 2) }}</strong>
                            </td>
                            <td style="text-align: center;">
                                <span class="rp-badge rp-badge-{{ $statusClass }}">
                                    {{ ucwords(strtolower(str_replace('_', ' ', $quotation->status))) }}
                                </span>
                            </td>
                            <td>
                                @if($quotation->invoice)
                                    <span style="color: var(--rp-primary); font-weight: 700;">
                                        {{ $quotation->invoice->invoice_number }}
                                    </span>
                                @else
                                    <span style="color: var(--rp-slate-400);">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="rp-empty-state">
                                <i data-lucide="file-x-2"></i>
                                <p>No quotations found matching the specified criteria</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($quotations->hasPages() || $quotations->total() > 0)
            <div class="rp-table-footer">
                <div>
                    Showing {{ $quotations->firstItem() ?? 0 }}
                    to {{ $quotations->lastItem() ?? 0 }}
                    of {{ $quotations->total() }} quotations
                </div>
                <div>
                    {{ $quotations->links() }}
                </div>
            </div>
        @endif
    </section>

</div>
@endsection
