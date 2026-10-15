@extends('layouts.app')

@section('title', 'Edit Income')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/incomes.css') }}">
@endsection

@section('content')
    {{-- BREADCRUMB --}}
    <div class="breadcrumb">
        <a href="{{ route('dashboard') }}">Home</a>
        <span>›</span>
        <a href="{{ route('incomes.index') }}">Daily Income</a>
        <span>›</span>
        <span>Edit Income #{{ $income->id }}</span>
    </div>

    {{-- PAGE HEADING --}}
    <div class="page-heading">
        <div>
            <h1>Edit Direct Income</h1>
            <p>Update income details, payment method, tax rates, or description</p>
        </div>
        <a href="{{ route('incomes.index') }}" class="btn-secondary">
            <i data-lucide="arrow-left"></i>
            Back to Incomes
        </a>
    </div>

    {{-- FORM CARD --}}
    <div class="form-card">
        <form action="{{ route('incomes.update', $income->id) }}" method="POST" id="incomeForm">
            @csrf
            @method('PUT')

            <div class="form-grid">
                {{-- Date --}}
                <div class="form-group">
                    <label for="income_date">Income Date <span style="color: #dc2626;">*</span></label>
                    <input
                        type="date"
                        id="income_date"
                        name="income_date"
                        value="{{ old('income_date', $income->income_date?->format('Y-m-d')) }}"
                        required
                    >
                    @error('income_date')
                        <small style="color: #dc2626;">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Category --}}
                <div class="form-group">
                    <label for="category_id">Income Category <span style="color: #dc2626;">*</span></label>
                    <select id="category_id" name="category_id" required>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ old('category_id', $income->category_id) == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <small style="color: #dc2626;">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Income Comment / Title --}}
                <div class="form-group col-span-2">
                    <label for="title">Income Comment / Description <span style="color: #dc2626;">*</span></label>
                    <input
                        type="text"
                        id="title"
                        name="title"
                        value="{{ old('title', $income->title) }}"
                        required
                    >
                    @error('title')
                        <small style="color: #dc2626;">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Base Amount --}}
                <div class="form-group">
                    <label for="amount">Base Amount ({{ $currency }}) <span style="color: #dc2626;">*</span></label>
                    <input
                        type="number"
                        step="0.01"
                        min="0.01"
                        id="amount"
                        name="amount"
                        value="{{ old('amount', (float) $income->amount) }}"
                        required
                    >
                    @error('amount')
                        <small style="color: #dc2626;">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Payment Method --}}
                <div class="form-group">
                    <label for="payment_method">Payment Method <span style="color: #dc2626;">*</span></label>
                    <select id="payment_method" name="payment_method" required>
                        @if(isset($paymentMethods) && $paymentMethods->isNotEmpty())
                            @foreach($paymentMethods as $pm)
                                <option value="{{ $pm->code }}" {{ old('payment_method', $income->payment_method) === $pm->code ? 'selected' : '' }}>
                                    {{ $pm->name }}
                                </option>
                            @endforeach
                        @else
                            <option value="CASH" {{ old('payment_method', $income->payment_method) === 'CASH' ? 'selected' : '' }}>Cash</option>
                            <option value="BANK_TRANSFER" {{ old('payment_method', $income->payment_method) === 'BANK_TRANSFER' ? 'selected' : '' }}>Bank Transfer</option>
                            <option value="CARD" {{ old('payment_method', $income->payment_method) === 'CARD' ? 'selected' : '' }}>Card</option>
                            <option value="CHEQUE" {{ old('payment_method', $income->payment_method) === 'CHEQUE' ? 'selected' : '' }}>Cheque</option>
                            <option value="OTHER" {{ old('payment_method', $income->payment_method) === 'OTHER' ? 'selected' : '' }}>Other</option>
                        @endif
                    </select>
                    @error('payment_method')
                        <small style="color: #dc2626;">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Reference --}}
                <div class="form-group col-span-2">
                    <label for="reference">Payment Reference / Note</label>
                    <input
                        type="text"
                        id="reference"
                        name="reference"
                        value="{{ old('reference', $income->reference) }}"
                    >
                    @error('reference')
                        <small style="color: #dc2626;">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Tax Calculation Box (VAT & SSCL) --}}
                <div class="tax-calc-box">
                    <h4>
                        <i data-lucide="calculator"></i>
                        Tax & Levy Calculations
                    </h4>

                    {{-- SSCL Row --}}
                    <div class="tax-row">
                        <label class="tax-toggle">
                            <input type="checkbox" id="sscl_enabled" name="sscl_enabled" value="1" {{ old('sscl_enabled', $income->sscl_enabled) ? 'checked' : '' }}>
                            Apply SSCL (Social Security Contribution Levy)
                        </label>
                        <div>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                max="100"
                                id="sscl_percentage"
                                name="sscl_percentage"
                                value="{{ old('sscl_percentage', $income->sscl_percentage ?? 2.50) }}"
                                style="font-size: 13px; padding: 6px 10px;"
                            >
                        </div>
                        <div style="text-align: right;">
                            <span id="sscl_amount_display" style="font-weight: 600; color: #475569;">{{ $currency }} {{ number_format((float) $income->sscl_amount, 2) }}</span>
                            <input type="hidden" id="sscl_amount" name="sscl_amount" value="{{ old('sscl_amount', $income->sscl_amount) }}">
                        </div>
                    </div>

                    {{-- VAT Row --}}
                    <div class="tax-row">
                        <label class="tax-toggle">
                            <input type="checkbox" id="vat_enabled" name="vat_enabled" value="1" {{ old('vat_enabled', $income->vat_enabled) ? 'checked' : '' }}>
                            Apply VAT (Value Added Tax)
                        </label>
                        <div>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                max="100"
                                id="vat_percentage"
                                name="vat_percentage"
                                value="{{ old('vat_percentage', $income->vat_percentage ?? 18.0) }}"
                                style="font-size: 13px; padding: 6px 10px;"
                            >
                        </div>
                        <div style="text-align: right;">
                            <span id="vat_amount_display" style="font-weight: 600; color: #475569;">{{ $currency }} {{ number_format((float) $income->vat_amount, 2) }}</span>
                            <input type="hidden" id="vat_amount" name="vat_amount" value="{{ old('vat_amount', $income->vat_amount) }}">
                        </div>
                    </div>

                    {{-- Total Amount Row --}}
                    <div class="tax-total-bar">
                        <span>Total Cash Received:</span>
                        <span id="total_amount_display" style="color: #059669; font-size: 20px;">{{ $currency }} {{ number_format((float) $income->total_amount, 2) }}</span>
                        <input type="hidden" id="total_amount" name="total_amount" value="{{ old('total_amount', $income->total_amount) }}">
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="form-actions">
                <a href="{{ route('incomes.index') }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">
                    <i data-lucide="check-circle-2"></i>
                    Update Income Record
                </button>
            </div>
        </form>
    </div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const amountInput = document.getElementById('amount');
        const vatCheckbox = document.getElementById('vat_enabled');
        const vatRateInput = document.getElementById('vat_percentage');
        const vatAmountHidden = document.getElementById('vat_amount');
        const vatDisplay = document.getElementById('vat_amount_display');

        const ssclCheckbox = document.getElementById('sscl_enabled');
        const ssclRateInput = document.getElementById('sscl_percentage');
        const ssclAmountHidden = document.getElementById('sscl_amount');
        const ssclDisplay = document.getElementById('sscl_amount_display');

        const totalDisplay = document.getElementById('total_amount_display');
        const totalHidden = document.getElementById('total_amount');
        const currency = "{{ $currency }}";

        function calculateTotals() {
            const baseAmount = parseFloat(amountInput.value) || 0;
            
            let sscl = 0;
            if (ssclCheckbox.checked) {
                const ssclRate = parseFloat(ssclRateInput.value) || 0;
                sscl = (baseAmount * ssclRate) / 100;
            }
            ssclAmountHidden.value = sscl.toFixed(2);
            ssclDisplay.textContent = currency + ' ' + sscl.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            let vat = 0;
            if (vatCheckbox.checked) {
                const vatRate = parseFloat(vatRateInput.value) || 0;
                vat = ((baseAmount + sscl) * vatRate) / 100;
            }
            vatAmountHidden.value = vat.toFixed(2);
            vatDisplay.textContent = currency + ' ' + vat.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            const total = baseAmount + sscl + vat;
            totalHidden.value = total.toFixed(2);
            totalDisplay.textContent = currency + ' ' + total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        [amountInput, vatRateInput, ssclRateInput].forEach(el => {
            el.addEventListener('input', calculateTotals);
        });

        [vatCheckbox, ssclCheckbox].forEach(el => {
            el.addEventListener('change', calculateTotals);
        });

        calculateTotals();
    });
</script>
@endsection
