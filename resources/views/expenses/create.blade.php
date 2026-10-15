@extends('layouts.app')

@section('title', 'Record Expense')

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
        <span>Record Expense</span>
    </div>

    {{-- PAGE HEADING --}}
    <div class="page-heading">
        <div>
            <h1>Record Company Expense</h1>
            <p>Log business purchases, utility bills, rent, staff costs, and vendor payments</p>
        </div>
        <a href="{{ route('expenses.index') }}" class="btn-secondary">
            <i data-lucide="arrow-left"></i>
            Back to Expenses
        </a>
    </div>

    {{-- FORM CARD --}}
    <div class="form-card">
        <form action="{{ route('expenses.store') }}" method="POST" enctype="multipart/form-data" id="expenseForm">
            @csrf

            <div class="form-grid">
                {{-- Date --}}
                <div class="form-group">
                    <label for="expense_date">Expense Date <span style="color: #dc2626;">*</span></label>
                    <input
                        type="date"
                        id="expense_date"
                        name="expense_date"
                        value="{{ old('expense_date', date('Y-m-d')) }}"
                        required
                    >
                    @error('expense_date')
                        <small style="color: #dc2626;">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Category with Quick Add --}}
                <div class="form-group">
                    <label for="category_id">Expense Category <span style="color: #dc2626;">*</span></label>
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

                {{-- Expense Comment / Title --}}
                <div class="form-group col-span-2">
                    <label for="title">Expense Comment / Description <span style="color: #dc2626;">*</span></label>
                    <input
                        type="text"
                        id="title"
                        name="title"
                        placeholder="e.g. Monthly office rent payment, Electricity bill for September, Purchase of 2 printer cartridges"
                        value="{{ old('title') }}"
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
                        placeholder="0.00"
                        value="{{ old('net_amount') }}"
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
                <div class="form-group">
                    <label for="reference">Voucher / Bill Reference No</label>
                    <input
                        type="text"
                        id="reference"
                        name="reference"
                        placeholder="e.g. Bill #CEB-48102, Voucher #V-102"
                        value="{{ old('reference') }}"
                    >
                    @error('reference')
                        <small style="color: #dc2626;">{{ $message }}</small>
                    @enderror
                </div>

                {{-- Receipt Upload --}}
                <div class="form-group">
                    <label for="receipt">Attach Receipt / Bill (PDF or Image)</label>
                    <input
                        type="file"
                        id="receipt"
                        name="receipt"
                        accept="image/jpeg,image/png,image/jpg,image/webp,application/pdf"
                    >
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
                            <input type="checkbox" id="vat_enabled" name="vat_enabled" value="1" {{ old('vat_enabled') ? 'checked' : '' }}>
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
                        <span>Total Expense Amount:</span>
                        <span id="total_amount_display" style="color: #e11d48; font-size: 20px;">{{ $currency }} 0.00</span>
                        <input type="hidden" id="total_amount" name="total_amount" value="{{ old('total_amount', '0.00') }}">
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="form-actions">
                <a href="{{ route('expenses.index') }}" class="btn-secondary">Cancel</a>
                <button type="submit" class="btn-primary">
                    <i data-lucide="check-circle-2"></i>
                    Save Expense Record
                </button>
            </div>
        </form>
    </div>

    {{-- QUICK ADD CATEGORY MODAL --}}
    <div class="modal-overlay" id="categoryModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add New Expense Category</h3>
                <button type="button" class="modal-close" id="closeCategoryModalBtn">&times;</button>
            </div>
            <div>
                <div class="form-group" style="margin-bottom: 12px;">
                    <label for="new_category_name">Category Name <span style="color: #dc2626;">*</span></label>
                    <input type="text" id="new_category_name" placeholder="e.g. Courier & Delivery">
                </div>
                <div class="form-group">
                    <label for="new_category_description">Description (Optional)</label>
                    <input type="text" id="new_category_description" placeholder="Brief note about this category">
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

        // QUICK CATEGORY MODAL
        const modal = document.getElementById('categoryModal');
        const openBtn = document.getElementById('openCategoryModalBtn');
        const closeBtn = document.getElementById('closeCategoryModalBtn');
        const cancelBtn = document.getElementById('cancelCategoryModalBtn');
        const saveBtn = document.getElementById('saveCategoryModalBtn');
        const nameInput = document.getElementById('new_category_name');
        const descInput = document.getElementById('new_category_description');
        const modalError = document.getElementById('modalError');
        const categorySelect = document.getElementById('category_id');

        openBtn.addEventListener('click', () => {
            modal.classList.add('active');
            nameInput.value = '';
            descInput.value = '';
            modalError.style.display = 'none';
            nameInput.focus();
        });

        const closeModal = () => modal.classList.remove('active');
        closeBtn.addEventListener('click', closeModal);
        cancelBtn.addEventListener('click', closeModal);

        saveBtn.addEventListener('click', async () => {
            const name = nameInput.value.trim();
            const description = descInput.value.trim();
            if (!name) {
                modalError.textContent = 'Category name is required';
                modalError.style.display = 'block';
                return;
            }

            try {
                const res = await fetch("{{ route('expenses.categories.store') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': "{{ csrf_token() }}",
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ name, description })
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
