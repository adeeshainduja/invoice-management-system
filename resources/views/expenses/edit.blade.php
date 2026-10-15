@extends('layouts.app')

@section('title', 'Edit Expense')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/expenses.css') }}">
@endsection

@section('content')
    {{-- BREADCRUMB --}}
    <div class="breadcrumb">
        <a href="{{ route('dashboard') }}">Home</a>
        <span>›</span>
        <a href="{{ route('expenses.index') }}">Daily Expenses</a>
        <span>›</span>
        <span>Edit Expense #{{ $expense->id }}</span>
    </div>

    {{-- PAGE HEADING --}}
    <div class="page-heading">
        <div>
            <h1>Edit Company Expense</h1>
            <p>Modify expense details, category, VAT rate, or receipt</p>
        </div>
        <a href="{{ route('expenses.index') }}" class="btn-secondary">
            <i data-lucide="arrow-left"></i>
            Back to Expenses
        </a>
    </div>

    {{-- FORM CARD --}}
    <div class="form-card">
        <form action="{{ route('expenses.update', $expense->id) }}" method="POST" enctype="multipart/form-data" id="expenseForm">
            @csrf
            @method('PUT')

            <div class="form-grid">
                {{-- Date --}}
                <div class="form-group">
                    <label for="expense_date">Expense Date <span style="color: #dc2626;">*</span></label>
                    <input
                        type="date"
                        id="expense_date"
                        name="expense_date"
                        value="{{ old('expense_date', $expense->expense_date?->format('Y-m-d')) }}"
                        required
                    >
                    @error('expense_date')
                        <small style="color: #dc2626;">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Category --}}
                <div class="form-group">
                    <label for="category_id">Expense Category <span style="color: #dc2626;">*</span></label>
                    <select id="category_id" name="category_id" required>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ old('category_id', $expense->category_id) == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <small style="color: #dc2626;">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Expense Comment / Title --}}
                <div class="form-group col-span-2">
                    <label for="title">Expense Comment / Description <span style="color: #dc2626;">*</span></label>
                    <input
                        type="text"
                        id="title"
                        name="title"
                        value="{{ old('title', $expense->title) }}"
                        required
                    >
                    @error('title')
                        <small style="color: #dc2626;">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Net Amount --}}
                <div class="form-group">
                    <label for="net_amount">Net Amount (Before Tax) <span style="color: #dc2626;">*</span></label>
                    <input
                        type="number"
                        step="0.01"
                        min="0.01"
                        id="net_amount"
                        name="net_amount"
                        value="{{ old('net_amount', (float) $expense->net_amount) }}"
                        required
                    >
                    @error('net_amount')
                        <small style="color: #dc2626;">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Payment Method --}}
                <div class="form-group">
                    <label for="payment_method">Payment Method <span style="color: #dc2626;">*</span></label>
                    <select id="payment_method" name="payment_method" required>
                        @if(isset($paymentMethods) && $paymentMethods->isNotEmpty())
                            @foreach($paymentMethods as $pm)
                                <option value="{{ $pm->code }}" {{ old('payment_method', $expense->payment_method) === $pm->code ? 'selected' : '' }}>
                                    {{ $pm->name }}
                                </option>
                            @endforeach
                        @else
                            <option value="CASH" {{ old('payment_method', $expense->payment_method) === 'CASH' ? 'selected' : '' }}>Cash</option>
                            <option value="BANK_TRANSFER" {{ old('payment_method', $expense->payment_method) === 'BANK_TRANSFER' ? 'selected' : '' }}>Bank Transfer</option>
                            <option value="CARD" {{ old('payment_method', $expense->payment_method) === 'CARD' ? 'selected' : '' }}>Card</option>
                            <option value="CHEQUE" {{ old('payment_method', $expense->payment_method) === 'CHEQUE' ? 'selected' : '' }}>Cheque</option>
                            <option value="OTHER" {{ old('payment_method', $expense->payment_method) === 'OTHER' ? 'selected' : '' }}>Other</option>
                        @endif
                    </select>
                    @error('payment_method')
                        <small style="color: #dc2626;">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Reference --}}
                <div class="form-group">
                    <label for="reference">Voucher / Bill Reference No</label>
                    <input
                        type="text"
                        id="reference"
                        name="reference"
                        value="{{ old('reference', $expense->reference) }}"
                    >
                    @error('reference')
                        <small style="color: #dc2626;">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Receipt Upload --}}
                <div class="form-group">
                    <label for="receipt">Replace Receipt File (Optional)</label>
                    <input
                        type="file"
                        id="receipt"
                        name="receipt"
                        accept="image/jpeg,image/png,image/jpg,image/webp,application/pdf"
                    >
                    @if($expense->receipt_path)
                        <small style="color: var(--muted); margin-top: 4px;">
                            Current file: <a href="{{ asset($expense->receipt_path) }}" target="_blank" style="color: var(--blue);">View current receipt</a>
                        </small>
                    @endif
                    @error('receipt')
                        <small style="color: #dc2626;">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Tax Calculation Box (Input VAT) --}}
                <div class="tax-calc-box">
                    <h4>
                        <i data-lucide="calculator"></i>
                        Tax Details (VAT on Expense)
                    </h4>

                    {{-- VAT Row --}}
                    <div class="tax-row">
                        <label class="tax-toggle">
                            <input type="checkbox" id="vat_enabled" name="vat_enabled" value="1" {{ old('vat_enabled', $expense->vat_enabled) ? 'checked' : '' }}>
                            Bill includes Input VAT
                        </label>
                        <div>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                max="100"
                                id="vat_percentage"
                                name="vat_percentage"
                                value="{{ old('vat_percentage', $expense->vat_percentage ?? 18.0) }}"
                                style="font-size: 13px; padding: 6px 10px;"
                            >
                        </div>
                        <div style="text-align: right;">
                            <span id="vat_amount_display" style="font-weight: 600; color: #475569;">{{ $currency }} {{ number_format((float) $expense->vat_amount, 2) }}</span>
                            <input type="hidden" id="vat_amount" name="vat_amount" value="{{ old('vat_amount', $expense->vat_amount) }}">
                        </div>
                    </div>

                    {{-- Total Amount Row --}}
                    <div class="tax-total-bar">
                        <span>Total Expense Amount:</span>
                        <span id="total_amount_display" style="color: #e11d48; font-size: 20px;">{{ $currency }} {{ number_format((float) $expense->total_amount, 2) }}</span>
                        <input type="hidden" id="total_amount" name="total_amount" value="{{ old('total_amount', $expense->total_amount) }}">
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="form-actions">
                <a href="{{ route('expenses.index') }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">
                    <i data-lucide="check-circle-2"></i>
                    Update Expense Record
                </button>
            </div>
        </form>
    </div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const netAmountInput = document.getElementById('net_amount');
        const vatCheckbox = document.getElementById('vat_enabled');
        const vatRateInput = document.getElementById('vat_percentage');
        const vatAmountHidden = document.getElementById('vat_amount');
        const vatDisplay = document.getElementById('vat_amount_display');

        const totalDisplay = document.getElementById('total_amount_display');
        const totalHidden = document.getElementById('total_amount');
        const currency = "{{ $currency }}";

        function calculateTotals() {
            const netAmount = parseFloat(netAmountInput.value) || 0;
            
            let vat = 0;
            if (vatCheckbox.checked) {
                const vatRate = parseFloat(vatRateInput.value) || 0;
                vat = (netAmount * vatRate) / 100;
            }
            vatAmountHidden.value = vat.toFixed(2);
            vatDisplay.textContent = currency + ' ' + vat.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            const total = netAmount + vat;
            totalHidden.value = total.toFixed(2);
            totalDisplay.textContent = currency + ' ' + total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        netAmountInput.addEventListener('input', calculateTotals);
        vatRateInput.addEventListener('input', calculateTotals);
        vatCheckbox.addEventListener('change', calculateTotals);

        calculateTotals();
    });
</script>
@endsection
