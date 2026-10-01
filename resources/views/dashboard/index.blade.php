@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

        <div class="heading">
            <div>
                <h1>Dashboard</h1>
                <p>
                    Welcome back,
                    {{ explode(' ', auth()->user()->name)[0] }}!
                </p>
            </div>

            <div class="heading-right">
                <span>{{ now()->format('l, d F Y') }}</span>

                <form id="dashboardPeriodForm" class="dashboard-period-filter" method="GET" action="{{ route('dashboard') }}">
                    @if(request('company_id') || !empty($companyId))
                        <input type="hidden" name="company_id" id="filterCompanyId" value="{{ request('company_id', $companyId) }}">
                    @endif

                    <select name="month" id="filterMonth" class="period-select" aria-label="Select Month">
                        <option value="all" {{ (string)$selectedMonth === 'all' ? 'selected' : '' }}>All Months</option>
                        @foreach([
                            1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                            5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                            9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
                        ] as $num => $name)
                            <option value="{{ $num }}" {{ (string)$selectedMonth === (string)$num ? 'selected' : '' }}>
                                {{ $name }}
                            </option>
                        @endforeach
                    </select>

                    <select name="year" id="filterYear" class="period-select" aria-label="Select Year">
                        @foreach($availableYears as $year)
                            <option value="{{ $year }}" {{ (string)$selectedYear === (string)$year ? 'selected' : '' }}>
                                {{ $year }}
                            </option>
                        @endforeach
                    </select>

                    <button type="submit" id="btnFilterApply" class="btn-period-apply">
                        Apply
                    </button>
                </form>
            </div>
        </div>


        {{-- STAT CARDS --}}
        <section class="stats">

            <div class="stat-card">
                <div class="stat-icon blue">
                    <i data-lucide="briefcase-business"></i>
                </div>
                <div>
                    <strong id="statCompanyCount">{{ $companyCount }}</strong>
                    <h3>Companies</h3>
                    <p>Active companies</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon green">
                    <i data-lucide="users"></i>
                </div>
                <div>
                    <strong id="statCustomerCount">{{ $customerCount }}</strong>
                    <h3>Customers</h3>
                    <p id="statCustomerPeriod">{{ $cardPeriodLabel }}</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon purple">
                    <i data-lucide="file-text"></i>
                </div>
                <div>
                    <strong id="statQuotationCount">{{ $quotationCount }}</strong>
                    <h3>Quotations</h3>
                    <p id="statQuotationPeriod">{{ $cardPeriodLabel }}</p>
                </div>
                <span class="growth" id="statQuotationGrowth">{{ $quotationGrowth >= 0 ? '↑' : '↓' }} {{ abs($quotationGrowth) }}%</span>
            </div>

            <div class="stat-card">
                <div class="stat-icon yellow">
                    <i data-lucide="receipt-text"></i>
                </div>
                <div>
                    <strong id="statInvoiceCount">{{ $invoiceCount }}</strong>
                    <h3>Invoices</h3>
                    <p id="statInvoicePeriod">{{ $cardPeriodLabel }}</p>
                </div>
                <span class="growth" id="statInvoiceGrowth">{{ $invoiceGrowth >= 0 ? '↑' : '↓' }} {{ abs($invoiceGrowth) }}%</span>
            </div>

        </section>


        {{-- CHARTS --}}
        <section class="charts">

            <div class="card chart-main">
                <h2>Monthly Overview</h2>
                <div class="chart-box">
                    <canvas id="monthlyChart"></canvas>
                </div>
            </div>

            <div class="card">
                <h2>Invoice Status</h2>

                <div class="invoice-status">

                    <div class="donut">
                        <canvas id="invoiceChart"></canvas>
                    </div>

                    <div class="legend">
                        <p><span class="dot paid"></span> Paid
                            <strong id="legendPaid">{{ $invoiceStatus->paid ?? 0 }}</strong>
                        </p>

                        <p><span class="dot partial"></span> Partial
                            <strong id="legendPartial">{{ $invoiceStatus->partial ?? 0 }}</strong>
                        </p>

                        <p><span class="dot unpaid"></span> Unpaid
                            <strong id="legendUnpaid">{{ $invoiceStatus->unpaid ?? 0 }}</strong>
                        </p>
                    </div>

                </div>
            </div>

        </section>


        {{-- TABLES --}}
        <section class="tables">

            <div class="card">

                <div class="card-title">
                    <h2>Recent Quotations</h2>

                    <a href="{{ route('quotations.index', ['company_id' => $companyId]) }}">
                        View All →
                    </a>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th>#</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Expiry</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                        </thead>

                        <tbody id="recentQuotationsBody">
                        @forelse($recentQuotations as $quotation)
                            <tr>
                                <td>{{ $quotation->quotation_number }}</td>
                                <td>{{ $quotation->business_name }}</td>

                                <td>
                                    {{ \Carbon\Carbon::parse($quotation->quotation_date)->format('d M Y') }}
                                </td>

                                <td>
                                    {{ $quotation->expiry_date
                                        ? \Carbon\Carbon::parse($quotation->expiry_date)->format('d M Y')
                                        : '-' }}
                                </td>

                                <td>Rs. {{ number_format($quotation->grand_total, 2) }}</td>

                                <td>
                                    <span class="status {{ strtolower($quotation->status) }}">
                                        {{ ucfirst(strtolower($quotation->status)) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty">
                                    No quotations found
                                </td>
                            </tr>
                        @endforelse
                        </tbody>

                    </table>
                </div>
            </div>


            <div class="card">

                <div class="card-title">
                    <h2>Recent Invoices</h2>

                    <a href="{{ route('invoices.index', ['company_id' => $companyId]) }}">
                        View All →
                    </a>
                </div>

                <div class="table-wrap">
                    <table>

                        <thead>
                        <tr>
                            <th>#</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                        </thead>

                        <tbody id="recentInvoicesBody">
                        @forelse($recentInvoices as $invoice)

                            @php
                                $statusClass = strtolower(
                                    str_replace('_', '-', $invoice->status)
                                );
                            @endphp

                            <tr>
                                <td>{{ $invoice->invoice_number }}</td>
                                <td>{{ $invoice->business_name }}</td>

                                <td>
                                    {{ \Carbon\Carbon::parse($invoice->invoice_date)->format('d M Y') }}
                                </td>

                                <td>Rs. {{ number_format($invoice->grand_total, 2) }}</td>

                                <td>
                                    <span class="status {{ $statusClass }}">
                                        {{ ucwords(strtolower(str_replace('_', ' ', $invoice->status))) }}
                                    </span>
                                </td>
                            </tr>

                        @empty
                            <tr>
                                <td colspan="5" class="empty">
                                    No invoices found
                                </td>
                            </tr>
                        @endforelse
                        </tbody>

                    </table>
                </div>

            </div>

        </section>


        {{-- BOTTOM STATS --}}
        <section class="bottom-stats">

            <div class="bottom-card">
                <div class="stat-icon yellow">
                    <i data-lucide="coins"></i>
                </div>

                <div>
                    <h4>Outstanding Payments</h4>
                    <strong id="statOutstandingAmount">Rs. {{ number_format($outstandingAmount, 2) }}</strong>
                    <p>Total outstanding amount</p>
                </div>

                <span class="red-pill" id="statOutstandingCount">
                    {{ $outstandingCount }} Invoices
                </span>
            </div>


            <div class="bottom-card">
                <div class="stat-icon red">
                    <i data-lucide="clock-3"></i>
                </div>

                <div>
                    <h4>Overdue Invoices</h4>
                    <strong id="statOverdueCount">{{ $overdueCount }}</strong>
                    <p>Invoices overdue</p>
                </div>

                <span class="red-pill" id="statOverdueAmount">
                    Rs. {{ number_format($overdueAmount, 2) }}
                </span>
            </div>


            <div class="bottom-card">
                <div class="stat-icon green">
                    <i data-lucide="credit-card"></i>
                </div>

                <div>
                    <h4>Total Payments Received</h4>
                    <strong id="statPaymentsAmount">Rs. {{ number_format($payments, 2) }}</strong>
                    <p id="statPaymentsPeriod">{{ $cardPeriodLabel }}</p>
                </div>
            </div>

        </section>

@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function() {
    var monthlyCanvas = document.getElementById('monthlyChart');
    if (monthlyCanvas) {
        if (window.dashboardMonthlyChart && typeof window.dashboardMonthlyChart.destroy === 'function') {
            window.dashboardMonthlyChart.destroy();
        }
        window.dashboardMonthlyChart = new Chart(monthlyCanvas, {
            type: 'bar',
            data: {
                labels: @json($monthlyLabels),
                datasets: [
                    {
                        label: 'Quotations',
                        data: @json($monthlyQuotations),
                        backgroundColor: '#2f80ed'
                    },
                    {
                        label: 'Invoices',
                        data: @json($monthlyInvoices),
                        backgroundColor: '#34bd8a'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });
    }

    var invoiceCanvas = document.getElementById('invoiceChart');
    if (invoiceCanvas) {
        if (window.dashboardInvoiceChart && typeof window.dashboardInvoiceChart.destroy === 'function') {
            window.dashboardInvoiceChart.destroy();
        }
        window.dashboardInvoiceChart = new Chart(invoiceCanvas, {
            type: 'doughnut',
            data: {
                labels: ['Paid', 'Partial', 'Unpaid'],
                datasets: [{
                    data: [
                        {{ $invoiceStatus->paid ?? 0 }},
                        {{ $invoiceStatus->partial ?? 0 }},
                        {{ $invoiceStatus->unpaid ?? 0 }}
                    ],
                    backgroundColor: [
                        '#34bd8a',
                        '#2f80ed',
                        '#ffba21'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    }
})();
</script>
<script src="{{ asset('js/dashboard.js') }}"></script>
@endsection