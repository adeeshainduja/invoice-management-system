@extends('layouts.app')

@section('title', 'Financial Calendar - ' . $monthLabel)

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/incomes.css') }}">
    <link rel="stylesheet" href="{{ asset('css/calendar.css') }}">
@endsection

@section('content')
    {{-- BREADCRUMB --}}
    <div class="breadcrumb">
        <a href="{{ route('dashboard') }}">Home</a>
        <span>›</span>
        <span>Financial Activity Calendar</span>
    </div>

    {{-- PAGE HEADING --}}
    <div class="page-heading">
        <div>
            <h1>Financial Activity Calendar</h1>
            <p>Visual day-by-day overview of customer billings, quotes, cash inflows, and daily expenses</p>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('incomes.create') }}" class="btn-primary" style="background: #10b981;">
                <i data-lucide="plus"></i>
                Add Income
            </a>
            <a href="{{ route('expenses.create') }}" class="btn-primary" style="background: #e11d48;">
                <i data-lucide="plus"></i>
                Add Expense
            </a>
        </div>
    </div>

    {{-- TOP KPI MONTH SUMMARY --}}
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue">
                <i data-lucide="file-text"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Invoices Issued</span>
                <strong>{{ $currency }} {{ number_format($monthTotals['invoices_amount'], 2) }}</strong>
                <small>{{ $monthTotals['invoices_count'] }} invoices this month</small>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon orange">
                <i data-lucide="calculator"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Quotations Given</span>
                <strong>{{ $currency }} {{ number_format($monthTotals['quotations_amount'], 2) }}</strong>
                <small>{{ $monthTotals['quotations_count'] }} quotations</small>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon green">
                <i data-lucide="trending-up"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Total Inflow (Income)</span>
                <strong style="color: #059669;">+{{ $currency }} {{ number_format($monthTotals['incomes_amount'], 2) }}</strong>
                <small>{{ $monthTotals['incomes_count'] }} income receipts</small>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon red" style="color: #dc2626; background: #fee2e2;">
                <i data-lucide="trending-down"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Total Outflow (Expense)</span>
                <strong style="color: #dc2626;">-{{ $currency }} {{ number_format($monthTotals['expenses_amount'], 2) }}</strong>
                <small>{{ $monthTotals['expenses_count'] }} expenses paid</small>
            </div>
        </div>
    </div>

    {{-- CALENDAR MONTH NAVIGATION --}}
    <div class="calendar-header-nav">
        <div style="display: flex; align-items: center; gap: 10px;">
            <a
                href="{{ route('calendar.index', ['year' => $prevMonthDate->year, 'month' => $prevMonthDate->month]) }}"
                class="nav-btn"
            >
                <i data-lucide="chevron-left"></i>
                {{ $prevMonthDate->format('M Y') }}
            </a>
            <a
                href="{{ route('calendar.index', ['year' => now()->year, 'month' => now()->month]) }}"
                class="nav-btn"
            >
                Current Month
            </a>
            <a
                href="{{ route('calendar.index', ['year' => $nextMonthDate->year, 'month' => $nextMonthDate->month]) }}"
                class="nav-btn"
            >
                {{ $nextMonthDate->format('M Y') }}
                <i data-lucide="chevron-right"></i>
            </a>
        </div>

        <div>
            <h2 style="margin: 0; font-size: 20px; font-weight: 700; color: #0f172a;">
                {{ $monthLabel }}
            </h2>
        </div>

        <div style="display: flex; align-items: center; gap: 8px;">
            <span style="font-size: 12px; color: #64748b; font-weight: 500;">
                Click any day to view complete details
            </span>
        </div>
    </div>

    {{-- CALENDAR GRID --}}
    <div class="calendar-grid">
        {{-- Weekday Headers --}}
        <div class="day-header">Sun</div>
        <div class="day-header">Mon</div>
        <div class="day-header">Tue</div>
        <div class="day-header">Wed</div>
        <div class="day-header">Thu</div>
        <div class="day-header">Fri</div>
        <div class="day-header">Sat</div>

        {{-- Padding empty days for first week --}}
        @for($pad = 0; $pad < $firstDayOfWeek; $pad++)
            <div class="day-cell empty"></div>
        @endfor

        {{-- Month Days --}}
        @foreach($calendarDays as $dayNum => $data)
            <div
                class="day-cell {{ $data['is_today'] ? 'is-today' : '' }}"
                onclick="showDayDetails({{ $dayNum }})"
                title="Click for full breakdown of {{ $data['date_string'] }}"
            >
                <div class="day-number">
                    <span class="day-num-badge">{{ $dayNum }}</span>
                    @if($data['incomes_total'] > 0 || $data['expenses_total'] > 0)
                        <small style="font-size: 10px; color: {{ $data['net_cashflow'] >= 0 ? '#16a34a' : '#dc2626' }};">
                            {{ $data['net_cashflow'] >= 0 ? '+' : '' }}{{ number_format($data['net_cashflow'], 0) }}
                        </small>
                    @endif
                </div>

                {{-- Invoices Event Pill --}}
                @if($data['invoices']->isNotEmpty())
                    <div class="event-pill pill-invoice" title="{{ $data['invoices']->count() }} Invoices: {{ $currency }} {{ number_format($data['invoices_total'], 2) }}">
                        <span><i data-lucide="file-text" style="width: 10px; height: 10px;"></i> {{ $data['invoices']->count() }} Inv</span>
                        <span>{{ number_format($data['invoices_total'], 0) }}</span>
                    </div>
                @endif

                {{-- Quotations Event Pill --}}
                @if($data['quotations']->isNotEmpty())
                    <div class="event-pill pill-quote" title="{{ $data['quotations']->count() }} Quotations: {{ $currency }} {{ number_format($data['quotations_total'], 2) }}">
                        <span><i data-lucide="calculator" style="width: 10px; height: 10px;"></i> {{ $data['quotations']->count() }} Q</span>
                        <span>{{ number_format($data['quotations_total'], 0) }}</span>
                    </div>
                @endif

                {{-- Incomes Event Pill --}}
                @if($data['incomes']->isNotEmpty())
                    <div class="event-pill pill-income" title="Income: {{ $currency }} {{ number_format($data['incomes_total'], 2) }}">
                        <span style="overflow: hidden; text-overflow: ellipsis;"><i data-lucide="arrow-down-left" style="width: 10px; height: 10px;"></i> +{{ number_format($data['incomes_total'], 0) }}</span>
                    </div>
                @endif

                {{-- Expenses Event Pill --}}
                @if($data['expenses']->isNotEmpty())
                    <div class="event-pill pill-expense" title="Expense: {{ $currency }} {{ number_format($data['expenses_total'], 2) }}">
                        <span style="overflow: hidden; text-overflow: ellipsis;"><i data-lucide="arrow-up-right" style="width: 10px; height: 10px;"></i> -{{ number_format($data['expenses_total'], 0) }}</span>
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    {{-- DAY DETAILS MODAL --}}
    <div class="modal-overlay" id="dayModal">
        <div class="modal-content" style="max-width: 580px; max-height: 85vh; overflow-y: auto;">
            <div class="modal-header">
                <div>
                    <h3 id="modalDateTitle" style="margin: 0; font-size: 17px; font-weight: 700;">Day Activity Details</h3>
                    <small id="modalDaySubtitle" style="color: #64748b; font-size: 12px;"></small>
                </div>
                <button type="button" class="modal-close" onclick="closeDayModal()">&times;</button>
            </div>
            
            <div id="modalDayContent" style="margin-top: 14px;">
                {{-- Injected dynamically via JS --}}
            </div>

            <div style="display: flex; justify-content: flex-end; margin-top: 18px;">
                <button type="button" class="btn-secondary" onclick="closeDayModal()">Close</button>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    (function() {
        window.calendarData = @json($calendarDays);
        window.calendarCurrency = "{{ $currency }}";

        window.showDayDetails = function(dayNum) {
            const data = window.calendarData ? window.calendarData[dayNum] : null;
            if (!data) return;

            const curr = window.calendarCurrency || 'LKR';

            document.getElementById('modalDateTitle').textContent = 'Activity on ' + data.date_string;
            document.getElementById('modalDaySubtitle').textContent = 
                'Net Day Cashflow: ' + (data.net_cashflow >= 0 ? '+' : '') + curr + ' ' + data.net_cashflow.toLocaleString('en-US', { minimumFractionDigits: 2 });

            let html = '';

            // Invoices
            if (data.invoices && data.invoices.length > 0) {
                html += `
                    <div class="modal-body-section">
                        <h4 style="color: #1d4ed8;">
                            <i data-lucide="file-text" style="width: 14px;"></i> Invoices Issued (${data.invoices.length})
                        </h4>
                `;
                data.invoices.forEach(inv => {
                    html += `
                        <div class="modal-item">
                            <div>
                                <strong>#${inv.invoice_number}</strong> - <small>${inv.customer_name || 'Customer'}</small>
                                <br><small style="color: #64748b;">Status: ${inv.status}</small>
                            </div>
                            <div style="font-weight: 700; color: #1d4ed8;">
                                ${curr} ${parseFloat(inv.grand_total).toLocaleString('en-US', { minimumFractionDigits: 2 })}
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
            }

            // Quotations
            if (data.quotations && data.quotations.length > 0) {
                html += `
                    <div class="modal-body-section">
                        <h4 style="color: #ea580c;">
                            <i data-lucide="calculator" style="width: 14px;"></i> Quotations Provided (${data.quotations.length})
                        </h4>
                `;
                data.quotations.forEach(q => {
                    html += `
                        <div class="modal-item">
                            <div>
                                <strong>#${q.quotation_number}</strong> - <small>${q.customer_name || 'Customer'}</small>
                                <br><small style="color: #64748b;">Status: ${q.status}</small>
                            </div>
                            <div style="font-weight: 700; color: #ea580c;">
                                ${curr} ${parseFloat(q.grand_total).toLocaleString('en-US', { minimumFractionDigits: 2 })}
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
            }

            // Incomes
            if (data.incomes && data.incomes.length > 0) {
                html += `
                    <div class="modal-body-section">
                        <h4 style="color: #059669;">
                            <i data-lucide="arrow-down-left" style="width: 14px;"></i> Income Received (${data.incomes.length})
                        </h4>
                `;
                data.incomes.forEach(inc => {
                    html += `
                        <div class="modal-item">
                            <div>
                                <strong>${inc.title}</strong>
                                <br><small style="color: #64748b;">Category: ${inc.category_name || 'General'} | Method: ${inc.payment_method}</small>
                            </div>
                            <div style="font-weight: 700; color: #059669;">
                                +${curr} ${parseFloat(inc.total_amount).toLocaleString('en-US', { minimumFractionDigits: 2 })}
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
            }

            // Expenses
            if (data.expenses && data.expenses.length > 0) {
                html += `
                    <div class="modal-body-section">
                        <h4 style="color: #dc2626;">
                            <i data-lucide="arrow-up-right" style="width: 14px;"></i> Expenses Paid (${data.expenses.length})
                        </h4>
                `;
                data.expenses.forEach(exp => {
                    html += `
                        <div class="modal-item">
                            <div>
                                <strong>${exp.title}</strong>
                                <br><small style="color: #64748b;">Category: ${exp.category_name || 'General'} | Method: ${exp.payment_method}</small>
                            </div>
                            <div style="font-weight: 700; color: #dc2626;">
                                -${curr} ${parseFloat(exp.total_amount).toLocaleString('en-US', { minimumFractionDigits: 2 })}
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
            }

            if (!html) {
                html = '<div style="text-align: center; padding: 24px; color: #64748b;">No financial activities recorded on this date.</div>';
            }

            document.getElementById('modalDayContent').innerHTML = html;
            if (window.lucide) {
                window.lucide.createIcons();
            }
            document.getElementById('dayModal').classList.add('active');
        };

        window.closeDayModal = function() {
            const modal = document.getElementById('dayModal');
            if (modal) {
                modal.classList.remove('active');
            }
        };
    })();
</script>
@endsection
