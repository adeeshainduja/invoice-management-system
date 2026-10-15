@extends('layouts.app')

@section('title', 'Record Income')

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
        <span>Record Income</span>
    </div>

    {{-- PAGE HEADING --}}
    <div class="page-heading">
        <div>
            <h1>Record Direct Income</h1>
            <p>Enter non-invoice company income such as capital contributions, external project commissions, or interest</p>
        </div>
        <a href="{{ route('incomes.index') }}" class="btn-secondary">
            <i data-lucide="arrow-left"></i>
            Back to Incomes
        </a>
    </div>

    {{-- FORM CARD --}}
    <div class="form-card">
        <form action="{{ route('incomes.store') }}" method="POST" id="incomeForm">
            @csrf

            <div class="form-grid">
                {{-- Date --}}
                <div class="form-group">
                    <label for="income_date">Income Date <span style="color: #dc2626;">*</span></label>
                    <input
                        type="date"
                        id="income_date"
                        name="income_date"
                        value="{{ old('income_date', date('Y-m-d')) }}"
                        required
                    >
                    @error('income_date')
                        <small style="color: #dc2626;">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Category with Quick Add --}}
                <div class="form-group">
                    <label for="category_id">Income Category <span style="color: #dc2626;">*</span></label>
                    <div class="input-with-button">
                        <select id="category_id" name="category_id" required>
                            <option value="">Select Category</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        <button type="button" class="btn-secondary" id="openCategoryModalBtn" title="Create New Category">
                            <i data-lucide="plus"></i>
                        </button>
                    </div>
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
                        placeholder="e.g. Owner capital contribution, External consultancy fee, Scrap sales"
                        value="{{ old('title') }}"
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
                        placeholder="0.00"
                        value="{{ old('amount') }}"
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
                                <option value="{{ $pm->code }}" {{ old('payment_method', 'BANK_TRANSFER') === $pm->code ? 'selected' : '' }}>
                                    {{ $pm->name }}
                                </option>
                            @endforeach
                        @else
                            <option value="CASH" {{ old('payment_method') === 'CASH' ? 'selected' : '' }}>Cash</option>
                            <option value="BANK_TRANSFER" {{ old('payment_method', 'BANK_TRANSFER') === 'BANK_TRANSFER' ? 'selected' : '' }}>Bank Transfer</option>
                            <option value="CARD" {{ old('payment_method') === 'CARD' ? 'selected' : '' }}>Card</option>
                            <option value="CHEQUE" {{ old('payment_method') === 'CHEQUE' ? 'selected' : '' }}>Cheque</option>
                            <option value="OTHER" {{ old('payment_method') === 'OTHER' ? 'selected' : '' }}>Other</option>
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
                        placeholder="e.g. Cheque #102938, Bank Tx #TXN-9021, Receipt #442"
                        value="{{ old('reference') }}"
                    >
                    @error('reference')
                        <small style="color: #dc2626;">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Tax Calculation Box (VAT & SSCL) --}}
                <div class="tax-calc-box">
                    <h4>
                        <i data-lucide="calculator"></i>
                        Tax & Levy Calculations (Optional)
                    </h4>

                    {{-- SSCL Row --}}
                    <div class="tax-row">
                        <label class="tax-toggle">
                            <input type="checkbox" id="sscl_enabled" name="sscl_enabled" value="1" {{ old('sscl_enabled') ? 'checked' : '' }}>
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
                                placeholder="Rate %"
                                value="{{ old('sscl_percentage', 2.50) }}"
                                style="font-size: 13px; padding: 6px 10px;"
                            >
                        </div>
                        <div style="text-align: right;">
                            <span id="sscl_amount_display" style="font-weight: 600; color: #475569;">{{ $currency }} 0.00</span>
                            <input type="hidden" id="sscl_amount" name="sscl_amount" value="{{ old('sscl_amount', '0.00') }}">
                        </div>
                    </div>

                    {{-- VAT Row --}}
                    <div class="tax-row">
                        <label class="tax-toggle">
                            <input type="checkbox" id="vat_enabled" name="vat_enabled" value="1" {{ old('vat_enabled') ? 'checked' : '' }}>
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
                                placeholder="Rate %"
                                value="{{ old('vat_percentage', $companyVatRate) }}"
                                style="font-size: 13px; padding: 6px 10px;"
                            >
                        </div>
                        <div style="text-align: right;">
                            <span id="vat_amount_display" style="font-weight: 600; color: #475569;">{{ $currency }} 0.00</span>
                            <input type="hidden" id="vat_amount" name="vat_amount" value="{{ old('vat_amount', '0.00') }}">
                        </div>
                    </div>

                    {{-- Total Amount Row --}}
                    <div class="tax-total-bar">
                        <span>Total Cash Received:</span>
                        <span id="total_amount_display" style="color: #059669; font-size: 20px;">{{ $currency }} 0.00</span>
                        <input type="hidden" id="total_amount" name="total_amount" value="{{ old('total_amount', '0.00') }}">
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="form-actions">
                <a href="{{ route('incomes.index') }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">
                    <i data-lucide="check-circle-2"></i>
                    Save Income Record
                </button>
            </div>
        </form>
    </div>

    {{-- QUICK ADD CATEGORY MODAL --}}
    <div class="modal-overlay" id="categoryModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add New Income Category</h3>
                <button type="button" class="modal-close" id="closeCategoryModalBtn">&times;</button>
            </div>
            <div>
                <div class="form-group">
                    <label for="new_category_name">Category Name</label>
                    <input type="text" id="new_category_name" placeholder="e.g. Dividend Income, Royalties">
                    <small id="modalError" style="color: #dc2626; display: none;"></small>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px;">
                    <button type="button" class="btn-secondary" id="cancelCategoryModalBtn">Cancel</button>
                    <button type="button" class="btn-primary" id="saveCategoryModalBtn">Add Category</button>
                </div>
            </div>
        </div>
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
                // Sri Lankan standard: VAT calculated on (base amount + SSCL) or base amount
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

        // QUICK CATEGORY MODAL
        const modal = document.getElementById('categoryModal');
        const openBtn = document.getElementById('openCategoryModalBtn');
        const closeBtn = document.getElementById('closeCategoryModalBtn');
        const cancelBtn = document.getElementById('cancelCategoryModalBtn');
        const saveBtn = document.getElementById('saveCategoryModalBtn');
        const nameInput = document.getElementById('new_category_name');
        const modalError = document.getElementById('modalError');
        const categorySelect = document.getElementById('category_id');

        openBtn.addEventListener('click', () => {
            modal.classList.add('active');
            nameInput.value = '';
            modalError.style.display = 'none';
            nameInput.focus();
        });

        const closeModal = () => modal.classList.remove('active');
        closeBtn.addEventListener('click', closeModal);
        cancelBtn.addEventListener('click', closeModal);

        saveBtn.addEventListener('click', async () => {
            const name = nameInput.value.trim();
            if (!name) {
                modalError.textContent = 'Category name is required';
                modalError.style.display = 'block';
                return;
            }

            try {
                const res = await fetch("{{ route('incomes.categories.store') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': "{{ csrf_token() }}",
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ name })
                });

                const data = await res.json();
                if (data.success && data.category) {
                    let option = new Option(data.category.name, data.category.id, true, true);
                    categorySelect.add(option);
                    closeModal();
                } else {
                    modalError.textContent = data.message || 'Error creating category';
                    modalError.style.display = 'block';
                }
            } catch (err) {
                modalError.textContent = 'Failed to create category';
                modalError.style.display = 'block';
            }
        });
    });
</script>
@endsection
