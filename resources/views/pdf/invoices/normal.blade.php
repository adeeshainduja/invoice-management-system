<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Invoice - {{ $invoice->invoice_number }}</title>

    @php
        $config = [];
        if (is_object($template)) {
            if (isset($template->template_config)) {
                if (is_array($template->template_config)) {
                    $config = $template->template_config;
                } elseif (is_object($template->template_config)) {
                    $config = (array) $template->template_config;
                } elseif (is_string($template->template_config)) {
                    $config = json_decode($template->template_config, true) ?: [];
                }
            }
        } elseif (is_array($template)) {
            $rawConfig = $template['template_config'] ?? null;
            if (is_array($rawConfig)) {
                $config = $rawConfig;
            } elseif (is_object($rawConfig)) {
                $config = (array) $rawConfig;
            } elseif (is_string($rawConfig)) {
                $config = json_decode($rawConfig, true) ?: [];
            }
        }

        $primaryColor = $config['primary_color'] ?? '#163B65';
        $secondaryColor = $config['secondary_color'] ?? '#EAF2FB';
        $textColor = $config['text_color'] ?? '#0F172A';
        $accentColor = $config['accent_color'] ?? '#1474E8';

        $showLogo = is_object($template) ? ($template->show_logo ?? true) : ($template['show_logo'] ?? true);
        $showLogo = (bool) $showLogo;
        $showBankDetails = is_object($template) ? !empty($template->show_bank_details) : !empty($template['show_bank_details']);
        $showSignature = is_object($template) ? !empty($template->show_signature) : !empty($template['show_signature']);
        $headerText = is_object($template) ? ($template->header_text ?? '') : ($template['header_text'] ?? '');
        $footerText = is_object($template) ? ($template->footer_text ?? '') : ($template['footer_text'] ?? '');
        $templateTerms = is_object($template) ? ($template->terms_conditions ?? '') : ($template['terms_conditions'] ?? '');

        $currency = $company->currency ?? 'LKR';

        $companyLogoPath = is_object($company) ? ($company->logo_path ?? null) : ($company['logo_path'] ?? null);
        if (empty($companyLogoPath)) {
            $companyId = is_object($company) ? ($company->id ?? null) : ($company['id'] ?? null);
            if (empty($companyId) && isset($invoice->company_id)) {
                $companyId = $invoice->company_id;
            }
            if (!empty($companyId)) {
                $companyLogoPath = \Illuminate\Support\Facades\DB::table('companies')->where('id', $companyId)->value('logo_path');
            }
        }

        $logoBase64 = null;
        if ($showLogo && !empty($companyLogoPath)) {
            $logoBase64 = \App\Models\Company::resolveLogoBase64($companyLogoPath);
        }

        $companySignaturePath = is_object($company) ? ($company->signature_path ?? null) : ($company['signature_path'] ?? null);
        if (empty($companySignaturePath)) {
            $companyId = is_object($company) ? ($company->id ?? null) : ($company['id'] ?? null);
            if (empty($companyId) && isset($invoice->company_id)) {
                $companyId = $invoice->company_id;
            }
            if (!empty($companyId)) {
                $companySignaturePath = \Illuminate\Support\Facades\DB::table('companies')->where('id', $companyId)->value('signature_path');
            }
        }

        $signatureBase64 = null;
        if ($showSignature && !empty($companySignaturePath)) {
            $signatureBase64 = \App\Models\Company::resolveLogoBase64($companySignaturePath);
        }

        $status = strtoupper($invoice->status ?? 'ISSUED');
        $statusBg = '#dbeafe';
        $statusColor = '#1d4ed8';
        if ($status === 'PAID') {
            $statusBg = '#dcfce7';
            $statusColor = '#15803d';
        } elseif ($status === 'PARTIALLY_PAID' || $status === 'PARTIAL') {
            $statusBg = '#fef3c7';
            $statusColor = '#b45309';
        } elseif ($status === 'CANCELLED') {
            $statusBg = '#fee2e2';
            $statusColor = '#b91c1c';
        } elseif ($status === 'DRAFT') {
            $statusBg = '#f1f5f9';
            $statusColor = '#475569';
        }
    @endphp

    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            color: {{ $textColor }};
            font-size: 10px;
            margin: 25px 30px;
            line-height: 1.4;
        }

        table {
            border-collapse: collapse;
        }

        .header-table {
            width: 100%;
            margin-bottom: 18px;
            border-bottom: 2px solid {{ $primaryColor }};
            padding-bottom: 12px;
        }

        .company-name {
            font-size: 16px;
            font-weight: bold;
            color: {{ $primaryColor }};
            line-height: 1.2;
            margin-bottom: 3px;
        }

        .company-header-text {
            font-size: 9.5px;
            color: #64748b;
            margin-bottom: 4px;
            font-style: italic;
        }

        .company-details {
            font-size: 9px;
            color: #475569;
            line-height: 1.35;
        }

        .invoice-title {
            font-size: 28px;
            font-weight: 800;
            color: {{ $primaryColor }};
            text-align: right;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin: 0 0 6px 0;
            line-height: 1;
        }

        .meta-table {
            width: 100%;
            font-size: 9.5px;
        }

        .meta-table td {
            padding: 2px 0;
        }

        .meta-label {
            color: #64748b;
            font-weight: 600;
            text-align: right;
            padding-right: 8px;
            width: 50%;
        }

        .meta-val {
            text-align: right;
            font-weight: bold;
            color: {{ $textColor }};
            width: 50%;
        }

        .badge-status {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 3px;
            font-size: 8.5px;
            font-weight: bold;
            background: {{ $statusBg }};
            color: {{ $statusColor }};
            text-transform: uppercase;
        }

        .cards-table {
            width: 100%;
            margin-bottom: 16px;
        }

        .info-card {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            background: #ffffff;
        }

        .card-header {
            background: {{ $secondaryColor }};
            border-bottom: 1px solid #cbd5e1;
            padding: 5px 8px;
            font-weight: bold;
            font-size: 9.5px;
            color: {{ $primaryColor }};
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .card-body {
            padding: 8px;
            font-size: 9px;
            line-height: 1.4;
            color: #334155;
            min-height: 70px;
        }

        .items-table {
            width: 100%;
            margin-bottom: 14px;
        }

        .items-table th {
            background: {{ $primaryColor }};
            color: #ffffff;
            padding: 7px 6px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: 1px solid {{ $primaryColor }};
        }

        .items-table td {
            padding: 6px;
            border: 1px solid #e2e8f0;
            font-size: 9px;
            vertical-align: top;
        }

        .items-table tr:nth-child(even) td {
            background: #f8fafc;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .words-card {
            background: {{ $secondaryColor }};
            border: 1px solid #cbd5e1;
            border-left: 3px solid {{ $primaryColor }};
            border-radius: 3px;
            padding: 7px 10px;
            margin-bottom: 10px;
        }

        .words-label {
            font-size: 8.5px;
            font-weight: bold;
            color: {{ $primaryColor }};
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }

        .words-value {
            font-size: 9.5px;
            font-weight: bold;
            font-style: italic;
            color: {{ $textColor }};
        }

        .totals-table {
            width: 100%;
            border: 1px solid #cbd5e1;
            font-size: 9.5px;
        }

        .totals-table td {
            padding: 4px 8px;
            border-bottom: 1px solid #e2e8f0;
        }

        .total-row {
            background: {{ $primaryColor }};
            font-weight: bold;
            font-size: 11.5px;
        }

        .total-row td {
            color: #ffffff !important;
            border: none !important;
            padding: 6px 8px !important;
        }

        .paid-text {
            color: #16a34a;
            font-weight: bold;
        }

        .balance-text {
            color: #dc2626;
            font-weight: bold;
        }

        .section-box {
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            margin-bottom: 10px;
            page-break-inside: avoid;
        }

        .section-box-header {
            background: #f1f5f9;
            border-bottom: 1px solid #cbd5e1;
            padding: 5px 8px;
            font-size: 9px;
            font-weight: bold;
            color: #1e293b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .section-box-body {
            padding: 7px 8px;
            font-size: 9px;
            line-height: 1.4;
        }

        .payment-table {
            width: 100%;
            font-size: 8.5px;
        }

        .payment-table th {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            padding: 4px 6px;
            text-align: left;
            font-size: 8.5px;
        }

        .payment-table td {
            border: 1px solid #e2e8f0;
            padding: 4px 6px;
        }

        .sig-container {
            text-align: center;
            padding: 6px 8px;
        }

        .sig-line {
            border-bottom: 1px solid #64748b;
            width: 130px;
            margin: 2px auto 4px auto;
        }

        .footer {
            margin-top: 18px;
            padding-top: 8px;
            border-top: 2px solid {{ $secondaryColor }};
            text-align: center;
            color: #64748b;
            font-size: 8.5px;
            line-height: 1.4;
            page-break-inside: avoid;
        }
    </style>
</head>

<body>

{{-- 1. HEADER --}}
<table class="header-table">
    <tr>
        {{-- LEFT COLUMN: Logo at TOP, Company Information BELOW the Logo --}}
        <td style="width: 55%; vertical-align: top;">
            @if($logoBase64)
                <div style="margin-bottom: 8px;">
                    <img src="{{ $logoBase64 }}" style="max-width: 140px; max-height: 55px; width: auto; height: auto; display: block;" alt="Company Logo">
                </div>
            @endif

            <div class="company-name" style="clear: both; margin-top: 4px;">
                {{ $company->name ?? '' }}
            </div>

            @if(!empty($headerText))
                <div class="company-header-text">
                    {!! nl2br(e($headerText)) !!}
                </div>
            @endif

            <div class="company-details">
                @if(!empty($company->address_line_1))
                    {{ $company->address_line_1 }}{{ !empty($company->address_line_2) ? ', ' . $company->address_line_2 : '' }}<br>
                @endif

                @if(!empty($company->city) || !empty($company->country))
                    {{ $company->city ?? '' }}{{ !empty($company->country) ? ', ' . $company->country : '' }}<br>
                @endif

                @if(!empty($company->phone))
                    {{ $company->phone }}<br>
                @endif

                @if(!empty($company->email))
                    {{ $company->email }}<br>
                @endif

                @if(!empty($company->website))
                    {{ $company->website }}
                @endif
            </div>
        </td>

        {{-- RIGHT COLUMN: INVOICE Heading + Meta Info --}}
        <td style="width: 45%; vertical-align: top; text-align: right;">
            <div class="invoice-title">
                INVOICE
            </div>

            <table class="meta-table">
                <tr>
                    <td class="meta-label">Invoice No:</td>
                    <td class="meta-val">{{ $invoice->invoice_number }}</td>
                </tr>
                <tr>
                    <td class="meta-label">Invoice Date:</td>
                    <td class="meta-val">{{ \Carbon\Carbon::parse($invoice->invoice_date)->format('d M Y') }}</td>
                </tr>
                <tr>
                    <td class="meta-label">Due Date:</td>
                    <td class="meta-val">
                        {{ $invoice->due_date ? \Carbon\Carbon::parse($invoice->due_date)->format('d M Y') : '-' }}
                    </td>
                </tr>
                <tr>
                    <td class="meta-label">Currency:</td>
                    <td class="meta-val">{{ $currency }}</td>
                </tr>
                <tr>
                    <td class="meta-label">Status:</td>
                    <td class="meta-val">
                        <span class="badge-status">{{ str_replace('_', ' ', $status) }}</span>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>

{{-- 2. CUSTOMER / ADDITIONAL INFORMATION --}}
@php
    $termsLine = !empty($invoice->terms_conditions)
        ? \Illuminate\Support\Str::limit($invoice->terms_conditions, 60)
        : (!empty($templateTerms) ? \Illuminate\Support\Str::limit($templateTerms, 60) : null);
    $hasTaxId = !empty($customer->tin_number) || !empty($customer->vat_number) || !empty($customer->registration_number);
    $hasQuotationRef = !empty($invoice->quotation_id);
    $hasReference = !empty($invoice->reference);
    $hasSubject = !empty($invoice->subject);
    $hasAdditionalInfo = $hasReference || $hasSubject || $hasTaxId || !empty($termsLine) || $hasQuotationRef;
@endphp
<table class="cards-table">
    <tr>
        <td style="width: {{ $hasAdditionalInfo ? '49%' : '100%' }}; vertical-align: top; {{ $hasAdditionalInfo ? 'padding-right: 8px;' : '' }}">
            <div class="info-card">
                <div class="card-header">
                    BILL TO
                </div>
                <div class="card-body">
                    <div style="font-size: 11px; font-weight: bold; color: {{ $textColor }}; margin-bottom: 3px;">
                        {{ $customer->business_name ?? ($customer->customer_name ?? '') }}
                    </div>

                    @if(!empty($customer->business_name) && !empty($customer->customer_name) && $customer->business_name !== $customer->customer_name)
                        <div style="color: #475569; margin-bottom: 2px;">
                            Attn: {{ $customer->customer_name }}
                        </div>
                    @endif

                    @if(!empty($customer->address_line_1))
                        <div>
                            {{ $customer->address_line_1 }}{{ !empty($customer->address_line_2) ? ', ' . $customer->address_line_2 : '' }}
                        </div>
                    @endif

                    @if(!empty($customer->city) || !empty($customer->country))
                        <div>
                            {{ $customer->city ?? '' }}{{ !empty($customer->country) ? ', ' . $customer->country : '' }}
                        </div>
                    @endif

                    @if(!empty($customer->phone))
                        <div>Phone: {{ $customer->phone }}</div>
                    @endif

                    @if(!empty($customer->email))
                        <div>Email: {{ $customer->email }}</div>
                    @endif

                    @if(!empty($customer->tin_number))
                        <div style="margin-top: 3px; font-weight: 600;">
                            TIN: {{ $customer->tin_number }}
                        </div>
                    @endif
                    @if(!empty($customer->vat_number))
                        <div style="margin-top: 3px; font-weight: 600;">
                            VAT No: {{ $customer->vat_number }}
                        </div>
                    @elseif(!empty($customer->registration_number))
                        <div style="margin-top: 3px; font-weight: 600;">
                            Reg No: {{ $customer->registration_number }}
                        </div>
                    @endif
                </div>
            </div>
        </td>

        @if($hasAdditionalInfo)
        <td style="width: 49%; vertical-align: top; padding-left: 8px;">
            <div class="info-card">
                <div class="card-header">
                    ADDITIONAL INFORMATION
                </div>
                <div class="card-body">
                    <table style="width: 100%; border-collapse: collapse; font-size: 9px;">
                        @if($hasReference)
                        <tr>
                            <td style="width: 40%; color: #64748b; font-weight: 600; padding: 2px 0;">Reference:</td>
                            <td style="width: 60%; font-weight: bold; padding: 2px 0;">{{ $invoice->reference }}</td>
                        </tr>
                        @endif
                        @if($hasSubject)
                        <tr>
                            <td style="color: #64748b; font-weight: 600; padding: 2px 0;">Subject:</td>
                            <td style="padding: 2px 0;">{{ $invoice->subject }}</td>
                        </tr>
                        @endif
                        @if(!empty($customer->tin_number))
                            <tr>
                                <td style="color: #64748b; font-weight: 600; padding: 2px 0;">Customer TIN:</td>
                                <td style="padding: 2px 0;">{{ $customer->tin_number }}</td>
                            </tr>
                        @endif
                        @if(!empty($customer->vat_number))
                            <tr>
                                <td style="color: #64748b; font-weight: 600; padding: 2px 0;">Customer VAT:</td>
                                <td style="padding: 2px 0;">{{ $customer->vat_number }}</td>
                            </tr>
                        @elseif(!empty($customer->registration_number))
                            <tr>
                                <td style="color: #64748b; font-weight: 600; padding: 2px 0;">Customer Reg:</td>
                                <td style="padding: 2px 0;">{{ $customer->registration_number }}</td>
                            </tr>
                        @endif
                        @if($termsLine)
                            <tr>
                                <td style="color: #64748b; font-weight: 600; padding: 2px 0;">Payment Terms:</td>
                                <td style="padding: 2px 0;">{{ $termsLine }}</td>
                            </tr>
                        @endif
                        @if($hasQuotationRef)
                            <tr>
                                <td style="color: #64748b; font-weight: 600; padding: 2px 0;">Quotation Ref:</td>
                                <td style="padding: 2px 0;">{{ $invoice->quotation_number ?? 'Quotation #' . $invoice->quotation_id }}</td>
                            </tr>
                        @endif
                    </table>
                </div>
            </div>
        </td>
        @endif
    </tr>
</table>

{{-- 3. INVOICE ITEMS --}}
<table class="items-table">
    <thead>
    <tr>
        <th style="width: 4%;" class="text-center">#</th>
        <th style="width: 36%;">Item / Description</th>
        <th style="width: 8%;" class="text-center">Qty</th>
        <th style="width: 8%;" class="text-center">Unit</th>
        <th style="width: 12%;" class="text-right">Unit Price</th>
        <th style="width: 10%;" class="text-right">Discount</th>
        <th style="width: 8%;" class="text-right">Tax %</th>
        <th style="width: 14%;" class="text-right">Total</th>
    </tr>
    </thead>
    <tbody>
    @foreach($items as $index => $item)
        <tr>
            <td class="text-center">
                {{ $index + 1 }}
            </td>
            <td>
                <strong style="color: {{ $textColor }};">{{ $item->item_name }}</strong>
                @if(!empty($item->description))
                    <div style="color: #64748b; font-size: 8.5px; margin-top: 1px;">
                        {{ $item->description }}
                    </div>
                @endif
            </td>
            <td class="text-center">
                {{ number_format($item->quantity, 2) }}
            </td>
            <td class="text-center">
                {{ $item->unit ?? '-' }}
            </td>
            <td class="text-right">
                {{ number_format($item->unit_price, 2) }}
            </td>
            <td class="text-right">
                {{ number_format($item->discount_amount ?? 0, 2) }}
            </td>
            <td class="text-right">
                {{ number_format($item->tax_percentage ?? 0, 2) }}%
            </td>
            <td class="text-right" style="font-weight: bold;">
                {{ number_format($item->line_total, 2) }}
            </td>
        </tr>
    @endforeach
    </tbody>
</table>

{{-- 4. TOTALS & AMOUNT IN WORDS --}}
<table style="width: 100%; margin-bottom: 12px; page-break-inside: avoid;">
    <tr>
        <td style="width: 54%; vertical-align: top; padding-right: 12px;">
            <div class="words-card">
                <div class="words-label">
                    Amount in Words
                </div>
                <div class="words-value">
                    {{ \App\Services\NumberToWordsHelper::spell((float) $invoice->grand_total, $currency) }}
                </div>
            </div>

            @if(!empty($invoice->notes))
                <div class="section-box">
                    <div class="section-box-header">
                        Notes
                    </div>
                    <div class="section-box-body">
                        {!! nl2br(e($invoice->notes)) !!}
                    </div>
                </div>
            @endif
        </td>

        <td style="width: 46%; vertical-align: top;">
            <table class="totals-table">
                <tr>
                    <td style="color: #475569; font-weight: 600;">Subtotal</td>
                    <td class="text-right" style="font-weight: 600;">
                        {{ $currency }} {{ number_format($invoice->subtotal, 2) }}
                    </td>
                </tr>

                @if((float) ($invoice->discount_amount ?? 0) > 0)
                    <tr>
                        <td style="color: #475569;">Discount</td>
                        <td class="text-right" style="color: #dc2626;">
                            - {{ $currency }} {{ number_format($invoice->discount_amount, 2) }}
                        </td>
                    </tr>
                @endif

                @if((float) ($invoice->tax_amount ?? 0) > 0 || !empty($invoice->vat_enabled))
                    <tr>
                        <td style="color: #475569;">Tax</td>
                        <td class="text-right">
                            {{ $currency }} {{ number_format($invoice->tax_amount ?? 0, 2) }}
                        </td>
                    </tr>
                @endif

                @if((float) ($invoice->additional_charges ?? 0) > 0)
                    <tr>
                        <td style="color: #475569;">Additional Charges</td>
                        <td class="text-right">
                            {{ $currency }} {{ number_format($invoice->additional_charges, 2) }}
                        </td>
                    </tr>
                @endif

                <tr class="total-row">
                    <td>TOTAL</td>
                    <td class="text-right">
                        {{ $currency }} {{ number_format($invoice->grand_total, 2) }}
                    </td>
                </tr>

                <tr>
                    <td class="paid-text">Amount Paid</td>
                    <td class="text-right paid-text">
                        {{ $currency }} {{ number_format($invoice->amount_paid ?? 0, 2) }}
                    </td>
                </tr>

                <tr>
                    <td class="balance-text">Balance Due</td>
                    <td class="text-right balance-text">
                        {{ $currency }} {{ number_format($invoice->balance_amount ?? 0, 2) }}
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>

{{-- 5. PAYMENT INFORMATION & BANK DETAILS --}}
@php
    $hasPayments = isset($payments) && count($payments) > 0;
    $hasPaymentFields = ((float) ($invoice->amount_paid ?? 0) > 0) || !empty($invoice->payment_method) || !empty($invoice->payment_date) || !empty($invoice->payment_reference);
    $hasPaymentData = $hasPayments || $hasPaymentFields;
    $showPaymentInfo = is_object($template) ? ($template->show_payment_info ?? true) : ($template['show_payment_info'] ?? true);
    if (isset($config['show_payment_info'])) {
        $showPaymentInfo = (bool) $config['show_payment_info'];
    }
    $displayPaymentInfo = $showPaymentInfo && $hasPaymentData;

    $hasBankData = isset($bank) && $bank && (!empty($bank->bank_name) || !empty($bank->bank_account_number) || !empty($bank->bank_account_name));
    $displayBankDetails = $showBankDetails && $hasBankData;
@endphp

@if($displayPaymentInfo && $displayBankDetails)
<table style="width: 100%; margin-bottom: 10px; page-break-inside: avoid;">
    <tr>
        <td style="width: 50%; vertical-align: top; padding-right: 6px;">
            <div class="section-box">
                <div class="section-box-header">
                    Payment Information
                </div>
                <div class="section-box-body">
                    @if($hasPayments)
                        <table class="payment-table">
                            <thead>
                            <tr>
                                <th>Date</th>
                                <th>Method</th>
                                <th>Ref</th>
                                <th class="text-right">Amount</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($payments as $payment)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($payment->payment_date)->format('d M Y') }}</td>
                                    <td>{{ str_replace('_', ' ', $payment->payment_method) }}</td>
                                    <td>{{ $payment->reference ?: '-' }}</td>
                                    <td class="text-right">{{ $currency }} {{ number_format($payment->amount, 2) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    @elseif($hasPaymentFields)
                        <div><strong>Amount Paid:</strong> {{ $currency }} {{ number_format($invoice->amount_paid ?? 0, 2) }}</div>
                        @if(!empty($invoice->payment_method))
                            <div><strong>Method:</strong> {{ str_replace('_', ' ', $invoice->payment_method) }}</div>
                        @endif
                        @if(!empty($invoice->payment_date))
                            <div><strong>Date:</strong> {{ \Carbon\Carbon::parse($invoice->payment_date)->format('d M Y') }}</div>
                        @endif
                        @if(!empty($invoice->payment_reference))
                            <div><strong>Reference:</strong> {{ $invoice->payment_reference }}</div>
                        @endif
                    @endif
                </div>
            </div>
        </td>

        <td style="width: 50%; vertical-align: top; padding-left: 6px;">
            <div class="section-box">
                <div class="section-box-header">
                    Bank Details
                </div>
                <div class="section-box-body">
                    @if(!empty($bank->bank_name))
                        <div><strong>Bank Name:</strong> {{ $bank->bank_name }}</div>
                    @endif
                    @if(!empty($bank->bank_branch))
                        <div><strong>Branch:</strong> {{ $bank->bank_branch }}</div>
                    @endif
                    @if(!empty($bank->bank_account_name))
                        <div><strong>Account Name:</strong> {{ $bank->bank_account_name }}</div>
                    @endif
                    @if(!empty($bank->bank_account_number))
                        <div><strong>Account Number:</strong> {{ $bank->bank_account_number }}</div>
                    @endif
                    @if(!empty($bank->swift_code))
                        <div><strong>SWIFT / BIC:</strong> {{ $bank->swift_code }}</div>
                    @endif
                </div>
            </div>
        </td>
    </tr>
</table>
@elseif($displayPaymentInfo)
<table style="width: 100%; margin-bottom: 10px; page-break-inside: avoid;">
    <tr>
        <td style="width: 100%; vertical-align: top;">
            <div class="section-box">
                <div class="section-box-header">
                    Payment Information
                </div>
                <div class="section-box-body">
                    @if($hasPayments)
                        <table class="payment-table">
                            <thead>
                            <tr>
                                <th>Date</th>
                                <th>Method</th>
                                <th>Ref</th>
                                <th class="text-right">Amount</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($payments as $payment)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($payment->payment_date)->format('d M Y') }}</td>
                                    <td>{{ str_replace('_', ' ', $payment->payment_method) }}</td>
                                    <td>{{ $payment->reference ?: '-' }}</td>
                                    <td class="text-right">{{ $currency }} {{ number_format($payment->amount, 2) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    @elseif($hasPaymentFields)
                        <div><strong>Amount Paid:</strong> {{ $currency }} {{ number_format($invoice->amount_paid ?? 0, 2) }}</div>
                        @if(!empty($invoice->payment_method))
                            <div><strong>Method:</strong> {{ str_replace('_', ' ', $invoice->payment_method) }}</div>
                        @endif
                        @if(!empty($invoice->payment_date))
                            <div><strong>Date:</strong> {{ \Carbon\Carbon::parse($invoice->payment_date)->format('d M Y') }}</div>
                        @endif
                        @if(!empty($invoice->payment_reference))
                            <div><strong>Reference:</strong> {{ $invoice->payment_reference }}</div>
                        @endif
                    @endif
                </div>
            </div>
        </td>
    </tr>
</table>
@elseif($displayBankDetails)
<table style="width: 100%; margin-bottom: 10px; page-break-inside: avoid;">
    <tr>
        <td style="width: 100%; vertical-align: top;">
            <div class="section-box">
                <div class="section-box-header">
                    Bank Details
                </div>
                <div class="section-box-body">
                    @if(!empty($bank->bank_name))
                        <div><strong>Bank Name:</strong> {{ $bank->bank_name }}</div>
                    @endif
                    @if(!empty($bank->bank_branch))
                        <div><strong>Branch:</strong> {{ $bank->bank_branch }}</div>
                    @endif
                    @if(!empty($bank->bank_account_name))
                        <div><strong>Account Name:</strong> {{ $bank->bank_account_name }}</div>
                    @endif
                    @if(!empty($bank->bank_account_number))
                        <div><strong>Account Number:</strong> {{ $bank->bank_account_number }}</div>
                    @endif
                    @if(!empty($bank->swift_code))
                        <div><strong>SWIFT / BIC:</strong> {{ $bank->swift_code }}</div>
                    @endif
                </div>
            </div>
        </td>
    </tr>
</table>
@endif

{{-- 6. TERMS & CONDITIONS (LEFT ~68%) + AUTHORIZED SIGNATURE (RIGHT ~32%) --}}
@php
    $termsToDisplay = trim(!empty($invoice->terms_conditions) ? $invoice->terms_conditions : ($templateTerms ?? ''));
    $displayTerms = !empty($termsToDisplay);

    $hasSignatureData = !empty($signatureBase64);
    $displaySignature = $showSignature && $hasSignatureData;
@endphp

@if($displayTerms && $displaySignature)
<table style="width: 100%; border-collapse: collapse; margin-bottom: 10px; page-break-inside: avoid;">
    <tr>
        <td style="width: 68%; vertical-align: top; padding-right: 8px;">
            <div class="section-box" style="min-height: 85px;">
                <div class="section-box-header">
                    TERMS & CONDITIONS
                </div>
                <div class="section-box-body" style="padding: 8px 10px; font-size: 8.5px; line-height: 1.4;">
                    {!! nl2br(e($termsToDisplay)) !!}
                </div>
            </div>
        </td>

        <td style="width: 32%; vertical-align: top; padding-left: 8px;">
            <div class="section-box" style="min-height: 85px;">
                <div class="section-box-header">
                    AUTHORIZED SIGNATURE
                </div>
                <div class="section-box-body sig-container" style="padding: 8px 10px; text-align: center;">
                    <div style="height: 35px; margin-bottom: 2px;">
                        <img src="{{ $signatureBase64 }}" style="max-height: 35px; max-width: 130px; display: block; margin: 0 auto;" alt="Signature">
                    </div>
                    <div class="sig-line" style="margin: 2px auto 4px auto; width: 130px; border-bottom: 1px solid #64748b;"></div>
                    <div style="font-weight: bold; color: #334155; font-size: 8.5px;">Authorized Signatory</div>
                    <div style="font-size: 8px; color: #64748b;">{{ $company->name ?? '' }}</div>
                </div>
            </div>
        </td>
    </tr>
</table>
@elseif($displayTerms)
<table style="width: 100%; border-collapse: collapse; margin-bottom: 10px; page-break-inside: avoid;">
    <tr>
        <td style="width: 100%; vertical-align: top;">
            <div class="section-box">
                <div class="section-box-header">
                    TERMS & CONDITIONS
                </div>
                <div class="section-box-body" style="padding: 8px 10px; font-size: 8.5px; line-height: 1.4;">
                    {!! nl2br(e($termsToDisplay)) !!}
                </div>
            </div>
        </td>
    </tr>
</table>
@elseif($displaySignature)
<table style="width: 100%; border-collapse: collapse; margin-bottom: 10px; page-break-inside: avoid;">
    <tr>
        <td style="width: 68%;"></td>
        <td style="width: 32%; vertical-align: top;">
            <div class="section-box" style="min-height: 85px;">
                <div class="section-box-header">
                    AUTHORIZED SIGNATURE
                </div>
                <div class="section-box-body sig-container" style="padding: 8px 10px; text-align: center;">
                    <div style="height: 35px; margin-bottom: 2px;">
                        <img src="{{ $signatureBase64 }}" style="max-height: 35px; max-width: 130px; display: block; margin: 0 auto;" alt="Signature">
                    </div>
                    <div class="sig-line" style="margin: 2px auto 4px auto; width: 130px; border-bottom: 1px solid #64748b;"></div>
                    <div style="font-weight: bold; color: #334155; font-size: 8.5px;">Authorized Signatory</div>
                    <div style="font-size: 8px; color: #64748b;">{{ $company->name ?? '' }}</div>
                </div>
            </div>
        </td>
    </tr>
</table>
@endif

{{-- 7. FOOTER --}}
@php
    $hasFooterText = !empty(trim($footerText ?? ''));
    $hasCompanyContact = !empty($company->name) || !empty($company->website) || !empty($company->phone) || !empty($company->email);
    $displayFooter = $hasFooterText || $hasCompanyContact;
@endphp
@if($displayFooter)
<div class="footer">
    @if($hasFooterText)
        <div style="margin-bottom: 4px; color: #475569;">
            {!! nl2br(e($footerText)) !!}
        </div>
    @endif

    <div style="font-weight: bold; color: {{ $primaryColor }}; font-size: 9.5px; margin-bottom: 2px;">
        Thank you for your business!
    </div>

    @if($hasCompanyContact)
    <div>
        {{ $company->name ?? '' }}
        @if(!empty($company->website))
            • {{ $company->website }}
        @endif
        @if(!empty($company->phone))
            • {{ $company->phone }}
        @endif
        @if(!empty($company->email))
            • {{ $company->email }}
        @endif
    </div>
    @endif
</div>
@endif

</body>
</html>
