@extends('layouts.app')

@section('title', 'Record Payment - ' . $invoice->invoice_number)

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/payment-create.css') }}">
@endsection

@section('content')
    <div class="breadcrumb">
        <a href="{{ route('dashboard') }}">Home</a>
        <span>›</span>
        <a href="{{ route('invoices.index', ['company_id' => $invoice->company_id]) }}">Invoices</a>
        <span>›</span>
        <a href="{{ route('invoices.show', $invoice->id) }}">{{ $invoice->invoice_number }}</a>
        <span>›</span>
        Record Payment
    </div>

    <div class="create-heading">
        <div>
            <h1>Record Payment</h1>
            <p>Record a payment for invoice {{ $invoice->invoice_number }}</p>
        </div>

        <a href="{{ route('invoices.show', $invoice->id) }}" class="back-btn">
            <i data-lucide="arrow-left"></i>
            Back to Invoice
        </a>
    </div>

    @if ($errors->any())
        <div class="form-errors">
            <strong>Please resolve the following errors:</strong>
            <ul style="margin: 8px 0 0 18px; padding: 0;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="payment-grid">
        {{-- INVOICE SUMMARY CARD --}}
        <div class="form-card">
            <h2>
                <i data-lucide="file-text"></i>
                Invoice Details
            </h2>

            <div class="invoice-preview">
                <div>
                    <span>Invoice Number</span>
                    <strong>{{ $invoice->invoice_number }}</strong>
                </div>

                <div>
                    <span>Customer</span>
                    <strong>{{ $customer->business_name ?? $customer->customer_name ?? '-' }}</strong>
                </div>

                <div>
                    <span>Invoice Date</span>
                    <strong>{{ \Carbon\Carbon::parse($invoice->invoice_date)->format('d M Y') }}</strong>
                </div>

                <div>
                    <span>Due Date</span>
                    <strong>{{ $invoice->due_date ? \Carbon\Carbon::parse($invoice->due_date)->format('d M Y') : '-' }}</strong>
                </div>

                <div>
                    <span>Grand Total</span>
                    <strong>{{ $currency }} {{ number_format($invoice->grand_total, 2) }}</strong>
                </div>

                <div>
                    <span>Amount Paid</span>
                    <strong style="color: #059669;">{{ $currency }} {{ number_format($invoice->amount_paid, 2) }}</strong>
                </div>

                <div>
                    <span>Remaining Balance</span>
                    <strong class="balance-value" id="currentBalanceDisplay">
                        {{ $currency }} {{ number_format($invoice->balance_amount, 2) }}
                    </strong>
                </div>

                <div>
                    <span>Current Status</span>
                    <strong>
                        <span class="status {{ strtolower($invoice->status) }}" style="display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 12px; font-weight: 600;">
                            {{ $invoice->status }}
                        </span>
                    </strong>
                </div>
            </div>

            @if(count($payments) > 0)
                <h2 style="margin-top: 24px; font-size: 15px;">
                    <i data-lucide="history"></i>
                    Previous Payments ({{ count($payments) }})
                </h2>

                <div style="border: 1px solid #e1e8f0; border-radius: 7px; overflow: hidden; margin-top: 10px;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                        <thead>
                            <tr style="background: #f8fafc; border-bottom: 1px solid #e1e8f0; text-align: left;">
                                <th style="padding: 8px 12px; color: #64748b;">Date</th>
                                <th style="padding: 8px 12px; color: #64748b;">Method</th>
                                <th style="padding: 8px 12px; color: #64748b;">Reference</th>
                                <th style="padding: 8px 12px; color: #64748b; text-align: right;">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($payments as $p)
                                <tr style="border-bottom: 1px solid #f1f5f9;">
                                    <td style="padding: 8px 12px;">{{ \Carbon\Carbon::parse($p->payment_date)->format('d M Y') }}</td>
                                    <td style="padding: 8px 12px;">{{ $p->payment_method }}</td>
                                    <td style="padding: 8px 12px; color: #64748b;">{{ $p->reference ?: '-' }}</td>
                                    <td style="padding: 8px 12px; text-align: right; font-weight: 600; color: #059669;">
                                        {{ $currency }} {{ number_format($p->amount, 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- PAYMENT FORM CARD --}}
        <div class="form-card">
            <h2>
                <i data-lucide="credit-card"></i>
                Payment Information
            </h2>

            <form action="{{ route('payments.store') }}" method="POST" id="paymentForm">
                @csrf
                <input type="hidden" name="invoice_id" value="{{ $invoice->id }}">

                <div id="overpayWarning" class="form-warning" style="display: none;">
                    <strong>Warning:</strong> The entered payment amount exceeds the remaining balance of {{ $currency }} {{ number_format($invoice->balance_amount, 2) }}.
                </div>

                <div class="two-columns">
                    <div>
                        <label for="payment_amount">Payment Amount ({{ $currency }}) *</label>
                        <input
                            type="number"
                            id="payment_amount"
                            name="payment_amount"
                            step="0.01"
                            min="0.01"
                            max="{{ $invoice->balance_amount }}"
                            value="{{ old('payment_amount', number_format($invoice->balance_amount, 2, '.', '')) }}"
                            required
                        >
                    </div>

                    <div>
                        <label for="payment_date">Payment Date *</label>
                        <input
                            type="date"
                            id="payment_date"
                            name="payment_date"
                            value="{{ old('payment_date', now()->format('Y-m-d')) }}"
                            required
                        >
                    </div>
                </div>

                <div style="margin-top: 16px;">
                    <label for="payment_method">Payment Method *</label>
                    <select id="payment_method" name="payment_method" required>
                        <option value="">Select Method</option>
                        <option value="BANK_TRANSFER" {{ old('payment_method') === 'BANK_TRANSFER' ? 'selected' : '' }}>Bank Transfer</option>
                        <option value="CASH" {{ old('payment_method') === 'CASH' ? 'selected' : '' }}>Cash</option>
                        <option value="CARD" {{ old('payment_method') === 'CARD' ? 'selected' : '' }}>Card</option>
                        <option value="CHEQUE" {{ old('payment_method') === 'CHEQUE' ? 'selected' : '' }}>Cheque</option>
                        <option value="OTHER" {{ old('payment_method') === 'OTHER' ? 'selected' : '' }}>Other</option>
                    </select>
                </div>

                <div style="margin-top: 16px;">
                    <label for="reference">Payment Reference / Transaction ID</label>
                    <input
                        type="text"
                        id="reference"
                        name="reference"
                        placeholder="e.g. TXN-109283 / Cheque #4492"
                        value="{{ old('reference') }}"
                    >
                </div>

                <div style="margin-top: 16px;">
                    <label for="notes">Notes</label>
                    <textarea
                        id="notes"
                        name="notes"
                        rows="3"
                        placeholder="Optional internal payment notes"
                    >{{ old('notes') }}</textarea>
                </div>

                <div class="payment-summary-card">
                    <div>
                        <span>Payment Amount</span>
                        <strong id="previewAmount">{{ $currency }} 0.00</strong>
                    </div>
                    <div>
                        <span>Projected Balance</span>
                        <strong id="previewRemaining" class="balance-value">{{ $currency }} 0.00</strong>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="{{ route('invoices.show', $invoice->id) }}" class="cancel-btn">
                        Cancel
                    </a>

                    <button type="submit" class="save-btn" id="submitBtn">
                        <i data-lucide="check-circle-2"></i>
                        Record Payment
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const currency = @json($currency);
            const maxBalance = {{ (float) $invoice->balance_amount }};
            const amountInput = document.getElementById('payment_amount');
            const previewAmount = document.getElementById('previewAmount');
            const previewRemaining = document.getElementById('previewRemaining');
            const warningBox = document.getElementById('overpayWarning');
            const submitBtn = document.getElementById('submitBtn');

            function updatePreview() {
                const entered = parseFloat(amountInput.value) || 0;
                previewAmount.textContent = currency + ' ' + entered.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

                const remaining = Math.max(0, maxBalance - entered);
                previewRemaining.textContent = currency + ' ' + remaining.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });

                if (entered > maxBalance + 0.001) {
                    warningBox.style.display = 'block';
                    previewRemaining.style.color = '#dc2626';
                    submitBtn.disabled = true;
                } else if (entered <= 0) {
                    warningBox.style.display = 'none';
                    submitBtn.disabled = true;
                } else {
                    warningBox.style.display = 'none';
                    previewRemaining.style.color = remaining <= 0 ? '#059669' : '#c04444';
                    submitBtn.disabled = false;
                }
            }

            amountInput.addEventListener('input', updatePreview);
            updatePreview();
        });
    </script>
@endsection
