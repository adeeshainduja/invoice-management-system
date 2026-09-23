@extends('layouts.app')

@section('title', 'New Invoice')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/invoice-create.css') }}">
@endsection

@section('main_class', 'invoice-container')

@php
    $currency = $company->currency ?? 'LKR';
    $isVatEnabled = (bool) ($company && ($company->vat_enabled ?? $company->vat_registered));

    $defaultTax = $isVatEnabled
        ? ($company->tax_percentage ?? $company->vat_percentage ?? 0)
        : 0;

    // Determine the items to show: old() → quotation prefill → blank row
    $oldItems = old('items');

    if (! $oldItems) {
        if (! empty($prefillItems)) {
            $oldItems = $prefillItems;
        } else {
            $oldItems = [[
                'item_name'      => '',
                'description'    => '',
                'quantity'       => 1,
                'unit'           => '',
                'unit_price'     => 0,
                'discount_type'  => 'NONE',
                'discount_value' => 0,
                'tax_percentage' => $defaultTax,
            ]];
        }
    }

    // Quotation pre-fill defaults (used only when no old() value exists)
    $prefillCustomerId     = $quotation->customer_id ?? null;
    $prefillReference      = $quotation->quotation_number ?? null;
    $prefillSubject        = $quotation ? 'Invoice for Quotation ' . $quotation->quotation_number : null;
    $prefillNotes          = $quotation->notes ?? null;
    $prefillTerms          = $quotation->terms_conditions ?? null;
    $prefillAddCharges     = $quotation->additional_charges ?? 0;
@endphp

@section('content')
        <div class="breadcrumb">
            <a href="{{ route('dashboard') }}">Home</a>
            <span>›</span>

            <a href="{{ route('invoices.index', ['company_id' => $companyId]) }}">
                Invoices
            </a>

            <span>›</span>
            New Invoice
        </div>


        <div class="page-heading">
            <div>
                <h1>New Invoice</h1>
                <p>Create invoice, payment and optional schedule</p>
            </div>

            <a
                href="{{ route('invoices.index', ['company_id' => $companyId]) }}"
                class="back-btn"
            >
                <i data-lucide="arrow-left"></i>
                Back
            </a>
        </div>


        @if($errors->any())
            <div class="alert-error">
                {{ $errors->first() }}
            </div>
        @endif


        <form
            method="POST"
            action="{{ route('invoices.store') }}"
            id="invoiceForm"
        >
            @csrf

            <input type="hidden" name="company_id" value="{{ $companyId }}">

            @if($quotation)
                <input type="hidden" name="quotation_id" value="{{ $quotation->id }}">

                <div style="margin-bottom: 16px; padding: 12px 16px; background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 7px; color: #1e40af; font-size: 14px; display: flex; align-items: center; gap: 8px;">
                    <i data-lucide="info" style="width: 18px; height: 18px; color: #2563eb; flex-shrink: 0;"></i>
                    <span>
                        Pre-filled from Quotation <strong>{{ $quotation->quotation_number }}</strong>.
                        Review and adjust all fields before creating the invoice.
                    </span>
                </div>
            @endif


            <div class="top-grid invoice-header-grid">

                {{-- CUSTOMER --}}
                <section class="card">

                    <div class="card-title">
                        <i data-lucide="user"></i>

                        <div>
                            <h2>Customer Information</h2>
                            <p>Select customer</p>
                        </div>
                    </div>

                    <label>Customer *</label>

                    <select
                        name="customer_id"
                        id="customerSelect"
                        required
                    >
                        <option value="">Select Customer</option>

                        @foreach($customers as $customer)
                            <option
                                value="{{ $customer->id }}"
                                data-business="{{ $customer->business_name }}"
                                data-name="{{ $customer->customer_name }}"
                                data-phone="{{ $customer->phone }}"
                                data-email="{{ $customer->email }}"
                                data-address="{{ $customer->address_line_1 }}"
                                data-city="{{ $customer->city }}"
                                {{ (old('customer_id', $prefillCustomerId)) == $customer->id ? 'selected' : '' }}
                            >
                                {{ $customer->business_name }}
                            </option>
                        @endforeach
                    </select>

                    <div class="customer-preview">
                        <strong id="previewBusiness">Select a customer</strong>
                        <span id="previewName"></span>
                        <span id="previewAddress"></span>
                        <span id="previewContact"></span>
                    </div>

                </section>


                {{-- INVOICE DETAILS --}}
                <section class="card">

                    <div class="card-title">
                        <i data-lucide="receipt-text"></i>

                        <div>
                            <h2>Invoice Details</h2>
                            <p>Invoice information</p>
                        </div>
                    </div>

                    <div class="form-grid">

                        <div>
                            <label>Invoice Number</label>
                            <input
                                type="text"
                                value="{{ $invoiceNumber ?: 'Select company first' }}"
                                readonly
                            >
                        </div>

                        <div>
                            <label>VAT Status</label>
                            @if($isVatEnabled)
                                <div style="display: flex; align-items: center; height: 38px; padding: 0 12px; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 6px; color: #065f46; font-size: 13px; font-weight: 600; gap: 6px;">
                                    <i data-lucide="check-circle" style="width: 16px; height: 16px; color: #059669;"></i>
                                    VAT Enabled ({{ $defaultTax }}%)
                                </div>
                            @else
                                <div style="display: flex; align-items: center; height: 38px; padding: 0 12px; background: #f3f4f6; border: 1px solid #e5e7eb; border-radius: 6px; color: #6b7280; font-size: 13px; font-weight: 500; gap: 6px;">
                                    <i data-lucide="x-circle" style="width: 16px; height: 16px; color: #9ca3af;"></i>
                                    VAT Disabled
                                </div>
                            @endif
                        </div>

                        <div>
                            <label>Template *</label>

                            @if($isVatEnabled)
                                @php
                                    $defaultTemplateId = old('template_id')
                                        ?: optional($templates->firstWhere('template_name', 'Tax Invoice Template'))->id
                                        ?: optional($templates->firstWhere('is_default', 1))->id
                                        ?: optional($templates->first())->id;
                                @endphp
                                <input type="hidden" name="template_id" value="{{ $defaultTemplateId }}">
                                <select disabled class="form-control" style="background-color: #f3f4f6; cursor: not-allowed; color: #374151;">
                                    <option selected>Tax Invoice Template</option>
                                </select>
                                <p style="margin-top: 5px; font-size: 12px; color: #059669; font-weight: 500; display: flex; align-items: center; gap: 4px;">
                                    <i data-lucide="info" style="width: 14px; height: 14px;"></i>
                                    VAT registered company - Tax template automatically applied
                                </p>
                            @elseif(!auth()->user()->isAdmin())
                                @php
                                    $userAssignedTemplate = auth()->user()->getAssignedInvoiceTemplate($companyId);
                                    $lockedTemplateId = old('template_id')
                                        ?: optional($userAssignedTemplate)->id
                                        ?: optional($templates->firstWhere('is_default', 1))->id
                                        ?: optional($templates->first())->id;
                                    $lockedTemplateName = optional($userAssignedTemplate)->template_name
                                        ?: optional($templates->firstWhere('is_default', 1))->template_name
                                        ?: optional($templates->first())->template_name
                                        ?: 'Modern Invoice Template';
                                @endphp
                                <input type="hidden" name="template_id" value="{{ $lockedTemplateId }}">
                                <select disabled class="form-control" style="background-color: #f3f4f6; cursor: not-allowed; color: #374151;">
                                    <option selected>{{ $lockedTemplateName }} (Assigned)</option>
                                </select>
                                <p style="margin-top: 5px; font-size: 12px; color: #2563eb; font-weight: 500; display: flex; align-items: center; gap: 4px;">
                                    <i data-lucide="lock" style="width: 14px; height: 14px;"></i>
                                    Template assigned by administrator
                                </p>
                            @else
                                <select name="template_id" required>
                                    <option value="">Select Template</option>

                                    @foreach($templates as $template)
                                        <option
                                            value="{{ $template->id }}"
                                            {{ old(
                                                'template_id',
                                                optional(
                                                    $templates->firstWhere('is_default', 1)
                                                )->id
                                            ) == $template->id ? 'selected' : '' }}
                                        >
                                            {{ $template->template_name }}
                                        </option>
                                    @endforeach
                                </select>
                            @endif
                        </div>

                        <div>
                            <label>Invoice Date *</label>

                            <input
                                type="date"
                                name="invoice_date"
                                value="{{ old('invoice_date', now()->format('Y-m-d')) }}"
                                required
                            >
                        </div>

                        <div>
                            <label>Due Date</label>

                            <input
                                type="date"
                                name="due_date"
                                value="{{ old('due_date', now()->addDays(30)->format('Y-m-d')) }}"
                            >
                        </div>

                        <div>
                            <label>Reference</label>

                            <input
                                type="text"
                                name="reference"
                                value="{{ old('reference', $prefillReference ?? '') }}"
                                placeholder="PO / Reference"
                            >
                        </div>

                        <div>
                            <label>Currency</label>
                            <input type="text" value="{{ $currency }}" readonly>
                        </div>

                    </div>

                    <label>Subject</label>

                    <input
                        type="text"
                        name="subject"
                        value="{{ old('subject', $prefillSubject ?? '') }}"
                        placeholder="Invoice subject"
                    >

                </section>


                {{-- OPTIONAL SCHEDULE --}}
                <section class="card">

                    <div class="card-title">
                        <i data-lucide="calendar-sync"></i>

                        <div>
                            <h2>Invoice Schedule</h2>
                            <p>Optional recurring invoice</p>
                        </div>
                    </div>

                    <label class="check-row">
                        <input
                            type="checkbox"
                            name="schedule_enabled"
                            id="scheduleEnabled"
                            value="1"
                            {{ old('schedule_enabled') ? 'checked' : '' }}
                        >
                        Enable recurring invoice
                    </label>

                    <div id="scheduleFields">

                        <label>Frequency</label>

                        <select name="schedule_frequency">
                            <option value="WEEKLY">Weekly</option>
                            <option value="MONTHLY" selected>Monthly</option>
                            <option value="QUARTERLY">Quarterly</option>
                            <option value="YEARLY">Yearly</option>
                        </select>

                        <div class="form-grid">

                            <div>
                                <label>Next Invoice Date</label>

                                <input
                                    type="date"
                                    name="schedule_start_date"
                                    value="{{ old('schedule_start_date', now()->addMonth()->format('Y-m-d')) }}"
                                >
                            </div>

                            <div>
                                <label>End Date</label>

                                <input
                                    type="date"
                                    name="schedule_end_date"
                                    value="{{ old('schedule_end_date') }}"
                                >
                            </div>

                        </div>

                    </div>

                </section>

            </div>


            {{-- ITEMS --}}
            <section class="card items-card">

                <div class="items-heading">

                    <div class="card-title">
                        <i data-lucide="list"></i>

                        <div>
                            <h2>Invoice Items</h2>
                            <p>Add products or services</p>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="primary-btn"
                        onclick="addItem()"
                    >
                        <i data-lucide="plus"></i>
                        Add Item
                    </button>

                </div>

                <div class="table-responsive">

                    <table class="invoice-items-table" id="itemsTable">

                        <thead>
                        <tr>
                            <th>#</th>
                            <th>Item / Description</th>
                            <th>Qty</th>
                            <th>Unit</th>
                            <th>Unit Price</th>
                            <th>Discount</th>
                            <th>Tax %</th>
                            <th>Total</th>
                            <th></th>
                        </tr>
                        </thead>

                        <tbody id="itemsBody">

                        @foreach($oldItems as $index => $item)

                            <tr class="item-row">

                                <td class="row-number">
                                    {{ $index + 1 }}
                                </td>

                                <td>
                                    <input
                                        type="text"
                                        name="items[{{ $index }}][item_name]"
                                        value="{{ $item['item_name'] ?? '' }}"
                                        placeholder="Item name"
                                        class="item-name"
                                        required
                                    >

                                    <input
                                        type="text"
                                        name="items[{{ $index }}][description]"
                                        value="{{ $item['description'] ?? '' }}"
                                        placeholder="Description"
                                        class="description"
                                    >
                                </td>

                                <td>
                                    <input
                                        type="number"
                                        name="items[{{ $index }}][quantity]"
                                        value="{{ $item['quantity'] ?? 1 }}"
                                        min="0.01"
                                        step="0.01"
                                        class="calc quantity"
                                        required
                                    >
                                </td>

                                <td>
                                    <input
                                        type="text"
                                        name="items[{{ $index }}][unit]"
                                        value="{{ $item['unit'] ?? '' }}"
                                        placeholder="pcs"
                                        class="unit"
                                    >
                                </td>

                                <td>
                                    <input
                                        type="number"
                                        name="items[{{ $index }}][unit_price]"
                                        value="{{ $item['unit_price'] ?? 0 }}"
                                        min="0"
                                        step="0.01"
                                        class="calc price unit-price"
                                        required
                                    >
                                </td>

                                <td>
                                    <div class="discount discount-box">
                                        <select
                                            name="items[{{ $index }}][discount_type]"
                                            class="calc discount-type"
                                        >
                                            <option value="NONE" {{ ($item['discount_type'] ?? 'NONE') === 'NONE' ? 'selected' : '' }}>None</option>
                                            <option value="PERCENTAGE" {{ ($item['discount_type'] ?? '') === 'PERCENTAGE' ? 'selected' : '' }}>%</option>
                                            <option value="FIXED" {{ ($item['discount_type'] ?? '') === 'FIXED' ? 'selected' : '' }}>Fixed</option>
                                        </select>

                                        <input
                                            type="number"
                                            name="items[{{ $index }}][discount_value]"
                                            value="{{ $item['discount_value'] ?? 0 }}"
                                            min="0"
                                            step="0.01"
                                            class="calc discount-value"
                                        >
                                    </div>
                                </td>

                                <td>
                                    <input
                                        type="number"
                                        name="items[{{ $index }}][tax_percentage]"
                                        value="{{ $item['tax_percentage'] ?? $defaultTax }}"
                                        min="0"
                                        max="100"
                                        step="0.01"
                                        class="calc vat tax"
                                    >
                                </td>

                                <td class="line-total total">
                                    0.00
                                </td>

                                <td>
                                    <button
                                        type="button"
                                        class="delete-btn"
                                        onclick="removeItem(this)"
                                    >
                                        <i data-lucide="trash-2"></i>
                                    </button>
                                </td>

                            </tr>

                        @endforeach

                        </tbody>

                    </table>

                </div>

            </section>


            <div class="bottom-grid summary-grid">

                {{-- REQUIRED PAYMENT --}}
                <section class="card">

                    <div class="card-title">
                        <i data-lucide="credit-card"></i>

                        <div>
                            <h2>Payment Details <small style="font-size: 13px; font-weight: normal; color: #64748b;"></small></h2>
                            <p>Record payment for this invoice</p>
                        </div>
                    </div>


                    <div class="form-grid">

                        <div>
                            <label>Payment Method <small style="color: #64748b; font-weight: normal;"></small></label>

                            <select
                                name="payment_method"
                            >
                                <option value="">Select Method </option>
                                <option value="BANK_TRANSFER" {{ old('payment_method') === 'BANK_TRANSFER' ? 'selected' : '' }}>Bank Transfer</option>
                                <option value="CASH" {{ old('payment_method') === 'CASH' ? 'selected' : '' }}>Cash</option>
                                <option value="CARD" {{ old('payment_method') === 'CARD' ? 'selected' : '' }}>Card</option>
                                <option value="CHEQUE" {{ old('payment_method') === 'CHEQUE' ? 'selected' : '' }}>Cheque</option>
                                <option value="OTHER" {{ old('payment_method') === 'OTHER' ? 'selected' : '' }}>Other</option>
                            </select>
                        </div>

                        <div>
                            <label>Payment Date <small style="color: #64748b; font-weight: normal;"></small></label>

                            <input
                                type="date"
                                name="payment_date"
                                value="{{ old('payment_date', now()->format('Y-m-d')) }}"
                            >
                        </div>

                        <div>
                            <label>Payment Amount ({{ $currency }}) <small style="color: #64748b; font-weight: normal;"></small></label>

                            <input
                                type="number"
                                name="payment_amount"
                                id="paymentAmount"
                                value="{{ old('payment_amount') }}"
                                min="0"
                                step="0.01"
                                class="calc"
                                placeholder="0.00"
                            >
                        </div>

                        <div>
                            <label>Reference / Transaction ID</label>

                            <input
                                type="text"
                                name="payment_reference"
                                value="{{ old('payment_reference') }}"
                                placeholder="Transaction reference"
                            >
                        </div>

                    </div>

                    <label>Payment Notes</label>

                    <textarea
                        name="payment_notes"
                        placeholder="Payment notes"
                    >{{ old('payment_notes') }}</textarea>

                </section>


                {{-- NOTES --}}
                <section class="card">

                    <div class="card-title">
                        <i data-lucide="notebook-pen"></i>

                        <div>
                            <h2>Additional Information</h2>
                            <p>Notes and terms</p>
                        </div>
                    </div>

                    <label>Terms & Conditions</label>

                    <textarea name="terms_conditions">{{ old('terms_conditions', $prefillTerms ?? '') }}</textarea>

                    <label>Notes</label>

                    <textarea name="notes">{{ old('notes', $prefillNotes ?? '') }}</textarea>

                </section>


                {{-- SUMMARY --}}
                <section class="summary-card">

                    <div class="card-title">
                        <i data-lucide="calculator"></i>

                        <div>
                            <h2>Invoice Summary</h2>
                            <p>Calculated totals</p>
                        </div>
                    </div>

                    <div class="summary-row">
                        <span>Subtotal</span>
                        <strong>{{ $currency }} <span id="subtotal">0.00</span></strong>
                    </div>

                    <div class="summary-row">
                        <span>Discount</span>
                        <strong>{{ $currency }} <span id="discountTotal">0.00</span></strong>
                    </div>

                    @if($isVatEnabled)
                    <div class="summary-row">
                        <span>VAT Amount ({{ $defaultTax }}%)</span>
                        <strong>{{ $currency }} <span id="taxTotal">0.00</span></strong>
                    </div>
                    @else
                    <span id="taxTotal" style="display: none;">0.00</span>
                    @endif

                    <div class="summary-row">
                        <span>Additional Charges</span>

                        <input
                            type="number"
                            name="additional_charges"
                            id="additionalCharges"
                            value="{{ old('additional_charges', $prefillAddCharges ?? 0) }}"
                            min="0"
                            step="0.01"
                            class="calc summary-input"
                        >
                    </div>

                    <div class="summary-row paid-row">
                        <span>Amount Paid</span>
                        <strong>{{ $currency }} <span id="amountPaid">0.00</span></strong>
                    </div>

                    <div class="grand-total">
                        <span>Total Amount</span>
                        <strong>{{ $currency }} <span id="grandTotal">0.00</span></strong>
                    </div>

                    <div class="balance-total">
                        <span>Balance</span>
                        <strong>{{ $currency }} <span id="balanceAmount">0.00</span></strong>
                    </div>

                </section>

            </div>


            <div class="form-actions">

                <a
                    href="{{ route('invoices.index', ['company_id' => $companyId]) }}"
                    class="cancel-btn"
                >
                    Cancel
                </a>

                <button
                    type="submit"
                    formaction="{{ route('invoices.preview') }}"
                    formmethod="POST"
                    formtarget="_blank"
                    class="preview-btn"
                >
                    <i data-lucide="eye"></i>
                    Preview
                </button>

                <button
                    type="submit"
                    class="save-btn"
                >
                    <i data-lucide="save"></i>
                    Save Invoice
                </button>

            </div>
        </form>
@endsection

@section('scripts')
<script>

let itemIndex = {{ count($oldItems) }};
const defaultTax = @json((float) $defaultTax);


function addItem()
{
    const body = document.getElementById('itemsBody');
    const row = document.createElement('tr');

    row.className = 'item-row';

    row.innerHTML = `
        <td class="row-number">${itemIndex + 1}</td>

        <td>
            <input
                type="text"
                name="items[${itemIndex}][item_name]"
                placeholder="Item name"
                class="item-name"
                required
            >

            <input
                type="text"
                name="items[${itemIndex}][description]"
                placeholder="Description"
                class="description"
            >
        </td>

        <td>
            <input
                type="number"
                name="items[${itemIndex}][quantity]"
                value="1"
                min="0.01"
                step="0.01"
                class="calc quantity"
                required
            >
        </td>

        <td>
            <input
                type="text"
                name="items[${itemIndex}][unit]"
                placeholder="pcs"
                class="unit"
            >
        </td>

        <td>
            <input
                type="number"
                name="items[${itemIndex}][unit_price]"
                value="0"
                min="0"
                step="0.01"
                class="calc price unit-price"
                required
            >
        </td>

        <td>
            <div class="discount discount-box">
                <select
                    name="items[${itemIndex}][discount_type]"
                    class="calc discount-type"
                >
                    <option value="NONE">None</option>
                    <option value="PERCENTAGE">%</option>
                    <option value="FIXED">Fixed</option>
                </select>

                <input
                    type="number"
                    name="items[${itemIndex}][discount_value]"
                    value="0"
                    min="0"
                    step="0.01"
                    class="calc discount-value"
                >
            </div>
        </td>

        <td>
            <input
                type="number"
                name="items[${itemIndex}][tax_percentage]"
                value="${defaultTax}"
                min="0"
                max="100"
                step="0.01"
                class="calc vat tax"
            >
        </td>

        <td class="line-total total">0.00</td>

        <td>
            <button
                type="button"
                class="delete-btn"
                onclick="removeItem(this)"
            >
                <i data-lucide="trash-2"></i>
            </button>
        </td>
    `;

    body.appendChild(row);

    itemIndex++;

    lucide.createIcons();
    calculateTotals();
}


function removeItem(button)
{
    const rows = document.querySelectorAll('.item-row');

    if (rows.length <= 1) {
        return;
    }

    button.closest('tr').remove();

    updateRows();
    calculateTotals();
}


function updateRows()
{
    document
        .querySelectorAll('.item-row')
        .forEach((row, index) => {

            row.querySelector('.row-number')
                .textContent = index + 1;

        });
}


function calculateTotals()
{
    let subtotal = 0;
    let discountTotal = 0;
    let taxTotal = 0;

    document.querySelectorAll('.item-row')
        .forEach(row => {

            const qty =
                parseFloat(
                    row.querySelector('.quantity').value
                ) || 0;

            const price =
                parseFloat(
                    row.querySelector('.unit-price').value
                ) || 0;

            const type =
                row.querySelector('.discount-type').value;

            const discountValue =
                parseFloat(
                    row.querySelector('.discount-value').value
                ) || 0;

            const taxRate =
                parseFloat(
                    row.querySelector('.tax').value
                ) || 0;


            const lineSubtotal =
                qty * price;


            let discount = 0;

            if (type === 'PERCENTAGE') {

                discount =
                    lineSubtotal *
                    Math.min(discountValue, 100) /
                    100;

            } else if (type === 'FIXED') {

                discount =
                    Math.min(
                        discountValue,
                        lineSubtotal
                    );
            }


            const taxable =
                lineSubtotal - discount;

            const tax =
                taxable * taxRate / 100;

            const lineTotal =
                taxable + tax;


            subtotal += lineSubtotal;
            discountTotal += discount;
            taxTotal += tax;


            row.querySelector('.line-total')
                .textContent =
                    money(lineTotal);

        });


    const additional =
        parseFloat(
            document.getElementById(
                'additionalCharges'
            ).value
        ) || 0;


    const total =
        subtotal
        - discountTotal
        + taxTotal
        + additional;


    const payment =
        parseFloat(
            document.getElementById(
                'paymentAmount'
            ).value
        ) || 0;


    const balance =
        Math.max(
            total - payment,
            0
        );


    document.getElementById('paymentAmount').max =
        Math.max(total, 0).toFixed(2);


    document.getElementById('subtotal').textContent =
        money(subtotal);

    document.getElementById('discountTotal').textContent =
        money(discountTotal);

    document.getElementById('taxTotal').textContent =
        money(taxTotal);

    document.getElementById('grandTotal').textContent =
        money(total);

    document.getElementById('amountPaid').textContent =
        money(payment);

    document.getElementById('balanceAmount').textContent =
        money(balance);
}


function money(value)
{
    return Number(value).toLocaleString(
        undefined,
        {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }
    );
}


document.addEventListener('input', event => {

    if (event.target.classList.contains('calc')) {
        calculateTotals();
    }

});


document.addEventListener('change', event => {

    if (event.target.classList.contains('calc')) {
        calculateTotals();
    }

});


const customerSelect =
    document.getElementById('customerSelect');


function updateCustomer()
{
    const option =
        customerSelect.options[
            customerSelect.selectedIndex
        ];


    document.getElementById('previewBusiness').textContent =
        option?.dataset.business || 'Select a customer';

    document.getElementById('previewName').textContent =
        option?.dataset.name || '';

    document.getElementById('previewAddress').textContent =
        [
            option?.dataset.address,
            option?.dataset.city
        ]
        .filter(Boolean)
        .join(', ');

    document.getElementById('previewContact').textContent =
        [
            option?.dataset.phone,
            option?.dataset.email
        ]
        .filter(Boolean)
        .join(' • ');
}


customerSelect.addEventListener(
    'change',
    updateCustomer
);


const scheduleEnabled =
    document.getElementById('scheduleEnabled');

const scheduleFields =
    document.getElementById('scheduleFields');


function updateSchedule()
{
    scheduleFields.style.display =
        scheduleEnabled.checked
            ? 'block'
            : 'none';

    scheduleFields
        .querySelectorAll('input, select')
        .forEach(field => {

            field.disabled =
                !scheduleEnabled.checked;

        });
}


scheduleEnabled.addEventListener(
    'change',
    updateSchedule
);


updateCustomer();
updateSchedule();
calculateTotals();
</script>
@endsection