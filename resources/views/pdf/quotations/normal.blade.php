<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">

    <title>Quotation - {{ $quotation->quotation_number }}</title>

    @php
        /*
         |--------------------------------------------------------------------------
         | Template Configuration & Colors
         |--------------------------------------------------------------------------
         */
        $templateConfig = [];
        if (is_object($template)) {
            if (isset($template->template_config)) {
                if (is_array($template->template_config)) {
                    $templateConfig = $template->template_config;
                } elseif (is_object($template->template_config)) {
                    $templateConfig = (array) $template->template_config;
                } elseif (is_string($template->template_config)) {
                    $templateConfig = json_decode($template->template_config, true) ?: [];
                }
            }
        } elseif (is_array($template)) {
            $rawConfig = $template['template_config'] ?? null;
            if (is_array($rawConfig)) {
                $templateConfig = $rawConfig;
            } elseif (is_object($rawConfig)) {
                $templateConfig = (array) $rawConfig;
            } elseif (is_string($rawConfig)) {
                $templateConfig = json_decode($rawConfig, true) ?: [];
            }
        }

        $primaryColor = $templateConfig['colors']['primary'] ?? $templateConfig['primary_color'] ?? '#163B65';
        $secondaryColor = $templateConfig['colors']['secondary'] ?? $templateConfig['secondary_color'] ?? '#EAF2FB';
        $textColor = $templateConfig['colors']['text'] ?? $templateConfig['text_color'] ?? '#0F172A';
        $accentColor = $templateConfig['colors']['accent'] ?? $templateConfig['accent_color'] ?? '#1474E8';

        /*
         |--------------------------------------------------------------------------
         | Visibility Toggles
         |--------------------------------------------------------------------------
         */
        $showLogo = true;
        if (is_object($template)) {
            $showLogo = isset($template->show_logo) ? (bool) $template->show_logo : true;
        } elseif (is_array($template)) {
            $showLogo = isset($template['show_logo']) ? (bool) $template['show_logo'] : true;
        }

        $showBankDetails = is_object($template) ? !empty($template->show_bank_details) : !empty($template['show_bank_details']);
        $showVat = is_object($template) ? !empty($template->show_vat) : !empty($template['show_vat']);
        $showSignature = is_object($template) ? !empty($template->show_signature) : !empty($template['show_signature']);

        /*
         |--------------------------------------------------------------------------
         | Logo & Signature Images
         |--------------------------------------------------------------------------
         */
        $companyLogoPath = is_object($company) ? ($company->logo_path ?? null) : ($company['logo_path'] ?? null);
        if (empty($companyLogoPath)) {
            $companyId = is_object($company) ? ($company->id ?? null) : ($company['id'] ?? null);
            if (empty($companyId) && isset($quotation->company_id)) {
                $companyId = $quotation->company_id;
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
            if (empty($companyId) && isset($quotation->company_id)) {
                $companyId = $quotation->company_id;
            }
            if (!empty($companyId)) {
                $companySignaturePath = \Illuminate\Support\Facades\DB::table('companies')->where('id', $companyId)->value('signature_path');
            }
        }

        $signatureBase64 = null;
        if ($showSignature && !empty($companySignaturePath)) {
            $signatureBase64 = \App\Models\Company::resolveLogoBase64($companySignaturePath);
        }

        /*
         |--------------------------------------------------------------------------
         | Customer
         |--------------------------------------------------------------------------
         */
        $customerName = $customer->business_name ?? $customer->customer_name ?? '';

        /*
         |--------------------------------------------------------------------------
         | Amounts & Currency
         |--------------------------------------------------------------------------
         */
        $discountAmount = (float) ($quotation->discount_amount ?? 0);
        $currency = $company->currency ?? 'LKR';

        /*
         |--------------------------------------------------------------------------
         | VAT / Tax Information
         |--------------------------------------------------------------------------
         */
        $hasVat = ((float) ($quotation->tax_amount ?? $quotation->vat_amount ?? 0) > 0)
            || (!empty($quotation->vat_enabled) && (bool) $quotation->vat_enabled);
        $displayVat = $showVat && $hasVat;
        $vatAmount = (float) ($quotation->tax_amount ?? $quotation->vat_amount ?? 0);
        $vatPercentage = $quotation->tax_percentage ?? $quotation->vat_percentage ?? null;

        /*
         |--------------------------------------------------------------------------
         | Bank Details
         |--------------------------------------------------------------------------
         */
        $hasBankData = isset($bank) && $bank && (
            !empty($bank->bank_name) ||
            !empty($bank->bank_account_name) ||
            !empty($bank->bank_account_number) ||
            !empty($bank->bank_branch) ||
            !empty($bank->swift_code)
        );
        $displayBankDetails = $showBankDetails && $hasBankData;

        /*
         |--------------------------------------------------------------------------
         | Terms & Conditions
         |--------------------------------------------------------------------------
         */
        $templateTerms = is_object($template) ? ($template->terms_conditions ?? '') : ($template['terms_conditions'] ?? '');
        $termsToDisplay = !empty(trim((string) ($quotation->terms_conditions ?? '')))
            ? $quotation->terms_conditions
            : (!empty(trim((string) ($templateTerms ?? ''))) ? $templateTerms : null);
        $displayTerms = !empty($termsToDisplay);
    @endphp

    <style>
        @page {
            margin: 28px 30px 30px 30px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            color: {{ $textColor }};
            font-size: 10px;
            margin: 0;
            padding: 0;
        }

        table {
            border-collapse: collapse;
        }

        /* =========================
           COLORS
        ========================= */

        .primary {
            color: {{ $primaryColor }};
        }

        .primary-bg {
            background: {{ $primaryColor }};
            color: #ffffff;
        }

        .light-bg {
            background: {{ $secondaryColor }};
        }

        .border {
            border: 1px solid #9ca3af;
        }

        /* =========================
           HEADER
        ========================= */

        .header {
            width: 100%;
            margin-bottom: 18px;
        }

        .header-left {
            width: 62%;
            vertical-align: top;
        }

        .header-right {
            width: 38%;
            vertical-align: top;
            text-align: right;
        }

        .logo {
            max-width: 80px;
            max-height: 50px;
            margin-bottom: 5px;
        }

        .company-name {
            font-size: 19px;
            color: {{ $primaryColor }};
            font-weight: bold;
            margin-bottom: 6px;
        }

        .company-details {
            line-height: 1.45;
            color: {{ $textColor }};
        }

        .quote-title {
            font-size: 27px;
            font-weight: bold;
            color: {{ $primaryColor }};
            margin-bottom: 9px;
        }

        .meta {
            width: 100%;
            font-size: 9px;
        }

        .meta td {
            padding: 2px 0;
        }

        .meta-label {
            text-align: right;
            font-weight: bold;
            padding-right: 7px !important;
            color: {{ $textColor }};
        }

        .meta-value {
            text-align: left;
            border: 1px solid #9ca3af;
            padding: 2px 5px !important;
            min-width: 90px;
            color: {{ $textColor }};
        }

        .meta-quote-num {
            color: {{ $accentColor }};
            font-weight: bold;
        }

        /* =========================
           CUSTOMER
        ========================= */

        .customer-section {
            margin-top: 13px;
            margin-bottom: 15px;
        }

        .section-title {
            background: {{ $primaryColor }};
            color: #ffffff;
            font-size: 10px;
            font-weight: bold;
            padding: 5px 7px;
            letter-spacing: 0.3px;
        }

        .customer-body {
            border: 1px solid #9ca3af;
            border-top: none;
            padding: 7px;
            min-height: 58px;
            background: {{ $secondaryColor }};
        }

        .customer-name {
            font-weight: bold;
            font-size: 11px;
            color: {{ $textColor }};
            margin-bottom: 3px;
        }

        .customer-line {
            line-height: 1.4;
            color: {{ $textColor }};
        }

        /* =========================
           HEADER TEXT
        ========================= */

        .header-text {
            margin: 8px 0 12px 0;
            line-height: 1.45;
            color: {{ $textColor }};
        }

        /* =========================
           ITEMS
        ========================= */

        .items {
            width: 100%;
            border: 1px solid #9ca3af;
            margin-top: 12px;
        }

        .items th {
            background: {{ $primaryColor }};
            color: #ffffff;
            font-size: 9px;
            font-weight: bold;
            padding: 6px 5px;
            border-right: 1px solid #ffffff;
            text-align: left;
        }

        .items th:last-child {
            border-right: none;
        }

        .items td {
            padding: 5px;
            border-right: 1px solid #9ca3af;
            border-bottom: 1px solid #d1d5db;
            vertical-align: top;
            color: {{ $textColor }};
        }

        .items td:last-child {
            border-right: none;
        }

        .items tr:nth-child(even) td {
            background: {{ $secondaryColor }};
        }

        .description {
            width: 52%;
        }

        .unit-price {
            width: 13%;
            text-align: right;
        }

        .qty {
            width: 9%;
            text-align: center;
        }

        .taxed {
            width: 9%;
            text-align: center;
        }

        .amount {
            width: 17%;
            text-align: right;
        }

        .item-name {
            font-weight: bold;
            color: {{ $textColor }};
        }

        .item-description {
            margin-top: 2px;
            color: #4b5563;
            font-size: 8.5px;
            line-height: 1.35;
        }

        /* =========================
           BOTTOM AREA
        ========================= */

        .bottom-area {
            width: 100%;
            margin-top: 12px;
        }

        .terms-column {
            width: 62%;
            vertical-align: top;
            padding-right: 8px;
        }

        .summary-column {
            width: 38%;
            vertical-align: top;
        }

        /* =========================
           TERMS & SECTIONS
        ========================= */

        .terms-box {
            border: 1px solid #9ca3af;
        }

        .terms-title {
            background: {{ $primaryColor }};
            color: #ffffff;
            font-weight: bold;
            font-size: 9px;
            padding: 5px 7px;
        }

        .terms-content {
            padding: 7px;
            min-height: 65px;
            line-height: 1.45;
            color: {{ $textColor }};
        }

        /* =========================
           SUMMARY
        ========================= */

        .summary {
            width: 100%;
            font-size: 9px;
        }

        .summary td {
            padding: 3px 5px;
            color: {{ $textColor }};
        }

        .summary-label {
            text-align: left;
        }

        .summary-value {
            text-align: right;
            white-space: nowrap;
        }

        .summary-total td {
            border-top: 2px solid {{ $primaryColor }};
            background: {{ $secondaryColor }};
            color: {{ $primaryColor }};
            font-size: 11px;
            font-weight: bold;
            padding-top: 5px;
            padding-bottom: 5px;
        }

        /* =========================
           NOTES
        ========================= */

        .notes {
            margin-top: 10px;
            border: 1px solid #9ca3af;
        }

        .notes-title {
            background: {{ $primaryColor }};
            color: #ffffff;
            font-weight: bold;
            font-size: 9px;
            padding: 5px 7px;
        }

        .notes-content {
            padding: 7px;
            line-height: 1.45;
            color: {{ $textColor }};
        }

        /* =========================
           FOOTER
        ========================= */

        .footer {
            margin-top: 22px;
            border-top: 1px solid #9ca3af;
            padding-top: 8px;
            text-align: center;
            color: #374151;
            font-size: 9px;
            line-height: 1.5;
        }

        .footer-thanks {
            font-size: 11px;
            font-weight: bold;
            color: {{ $textColor }};
            margin-top: 2px;
        }

        /* =========================
           PAGE
        ========================= */

        .page-wrapper {
            width: 100%;
        }

        .no-border {
            border: none !important;
        }
    </style>
</head>

<body>

<div class="page-wrapper">

    {{-- =========================================================
         HEADER
    ========================================================== --}}

    <table class="header">
        <tr>

            {{-- LEFT --}}
            <td class="header-left">

                @if($showLogo && $logoBase64)
                    <img
                        src="{{ $logoBase64 }}"
                        class="logo"
                        alt="Company Logo"
                    >
                @endif

                <div class="company-name">
                    {{ $company->name ?? '' }}
                </div>

                <div class="company-details">

                    @if(!empty($company->address_line_1))
                        <div>
                            {{ $company->address_line_1 }}
                            @if(!empty($company->address_line_2))
                                , {{ $company->address_line_2 }}
                            @endif
                        </div>
                    @endif

                    @if(!empty($company->city) || !empty($company->country))
                        <div>
                            {{ $company->city ?? '' }}
                            @if(!empty($company->country))
                                , {{ $company->country }}
                            @endif
                        </div>
                    @endif

                    @if(!empty($company->website))
                        <div>
                            Website: {{ $company->website }}
                        </div>
                    @endif

                    @if(!empty($company->phone))
                        <div>
                            Phone: {{ $company->phone }}
                        </div>
                    @endif

                    @if(!empty($company->fax))
                        <div>
                            Fax: {{ $company->fax }}
                        </div>
                    @endif

                    @if(!empty($company->email))
                        <div>
                            Email: {{ $company->email }}
                        </div>
                    @endif

                </div>

            </td>


            {{-- RIGHT --}}
            <td class="header-right">

                <div class="quote-title">
                    QUOTE
                </div>

                <table class="meta">

                    <tr>
                        <td class="meta-label">
                            DATE
                        </td>

                        <td class="meta-value">
                            {{ \Carbon\Carbon::parse($quotation->quotation_date)->format('d/m/Y') }}
                        </td>
                    </tr>

                    <tr>
                        <td class="meta-label">
                            QUOTE #
                        </td>

                        <td class="meta-value meta-quote-num">
                            {{ $quotation->quotation_number }}
                        </td>
                    </tr>

                    @if(!empty($customer->id))
                        <tr>
                            <td class="meta-label">
                                CUSTOMER ID
                            </td>

                            <td class="meta-value">
                                {{ $customer->id }}
                            </td>
                        </tr>
                    @endif

                    <tr>
                        <td class="meta-label">
                            VALID UNTIL
                        </td>

                        <td class="meta-value">
                            @if(!empty($quotation->expiry_date))
                                {{ \Carbon\Carbon::parse($quotation->expiry_date)->format('d/m/Y') }}
                            @else
                                -
                            @endif
                        </td>
                    </tr>

                </table>

            </td>

        </tr>
    </table>


    {{-- =========================================================
         TEMPLATE HEADER TEXT
    ========================================================== --}}

    @if(!empty($template->header_text))
        <div class="header-text">
            {!! nl2br(e($template->header_text)) !!}
        </div>
    @endif


    {{-- =========================================================
         CUSTOMER
    ========================================================== --}}

    <div class="customer-section">

        <div class="section-title">
            CUSTOMER
        </div>

        <div class="customer-body">

            @if(!empty($customerName))
                <div class="customer-name">
                    {{ $customerName }}
                </div>
            @endif

            @if(
                !empty($customer->business_name) &&
                !empty($customer->customer_name)
            )
                <div class="customer-line">
                    {{ $customer->customer_name }}
                </div>
            @endif

            @if(!empty($customer->address_line_1))
                <div class="customer-line">
                    {{ $customer->address_line_1 }}

                    @if(!empty($customer->address_line_2))
                        , {{ $customer->address_line_2 }}
                    @endif
                </div>
            @endif

            @if(!empty($customer->city) || !empty($customer->country))
                <div class="customer-line">
                    {{ $customer->city ?? '' }}

                    @if(!empty($customer->country))
                        , {{ $customer->country }}
                    @endif
                </div>
            @endif

            @if(!empty($customer->phone))
                <div class="customer-line">
                    Phone: {{ $customer->phone }}
                </div>
            @endif

            @if(!empty($customer->email))
                <div class="customer-line">
                    Email: {{ $customer->email }}
                </div>
            @endif

            @if(!empty($customer->tin_number))
                <div class="customer-line">
                    TIN: {{ $customer->tin_number }}
                </div>
            @endif

            @if(!empty($customer->vat_number))
                <div class="customer-line">
                    VAT No: {{ $customer->vat_number }}
                </div>
            @elseif(!empty($customer->registration_number))
                <div class="customer-line">
                    Reg No: {{ $customer->registration_number }}
                </div>
            @endif

        </div>

    </div>


    {{-- =========================================================
         ITEMS
    ========================================================== --}}

    <table class="items">

        <thead>
            <tr>

                <th class="description">
                    DESCRIPTION
                </th>

                <th class="unit-price">
                    UNIT PRICE
                </th>

                <th class="qty">
                    QTY
                </th>

                <th class="taxed">
                    TAXED
                </th>

                <th class="amount">
                    AMOUNT
                </th>

            </tr>
        </thead>


        <tbody>

            @foreach($items as $item)

                @php
                    /*
                     * Existing item tax information.
                     * If the project uses either tax_percentage
                     * or tax_rate, use whichever is available.
                     */
                    $itemTax = $item->tax_percentage
                        ?? $item->tax_rate
                        ?? 0;

                    $isTaxed = (float) $itemTax > 0;
                @endphp

                <tr>

                    {{-- DESCRIPTION --}}
                    <td class="description">

                        <div class="item-name">
                            {{ $item->item_name }}
                        </div>

                        @if(!empty($item->description))
                            <div class="item-description">
                                {{ $item->description }}
                            </div>
                        @endif

                    </td>


                    {{-- UNIT PRICE --}}
                    <td class="unit-price">

                        {{ $currency }}
                        {{ number_format((float) $item->unit_price, 2) }}

                    </td>


                    {{-- QTY --}}
                    <td class="qty">

                        {{ number_format((float) $item->quantity, 2) }}

                    </td>


                    {{-- TAXED --}}
                    <td class="taxed">

                        @if($isTaxed)
                            X
                        @endif

                    </td>


                    {{-- AMOUNT --}}
                    <td class="amount">

                        {{ $currency }}
                        {{ number_format((float) $item->line_total, 2) }}

                    </td>

                </tr>

            @endforeach

        </tbody>

    </table>


    {{-- =========================================================
         TERMS, BANK DETAILS, TOTALS, SIGNATURE
    ========================================================== --}}

    <table class="bottom-area">

        <tr>

            {{-- LEFT: BANK DETAILS & TERMS --}}
            <td class="terms-column">

                @if($displayBankDetails)
                    <div class="terms-box" style="margin-bottom: 10px;">
                        <div class="terms-title">
                            BANK DETAILS
                        </div>
                        <div class="terms-content" style="min-height: auto; padding: 6px 8px; font-size: 8.5px; line-height: 1.45;">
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
                @endif

                @if($displayTerms)
                    <div class="terms-box">
                        <div class="terms-title">
                            TERMS AND CONDITIONS
                        </div>
                        <div class="terms-content">
                            {!! nl2br(e($termsToDisplay)) !!}
                        </div>
                    </div>
                @endif

            </td>


            {{-- RIGHT: TOTALS & SIGNATURE --}}
            <td class="summary-column">

                <table class="summary">

                    {{-- SUBTOTAL --}}
                    <tr>
                        <td class="summary-label">
                            Subtotal
                        </td>
                        <td class="summary-value">
                            {{ $currency }}
                            {{ number_format((float) $quotation->subtotal, 2) }}
                        </td>
                    </tr>

                    {{-- DISCOUNT --}}
                    @if($discountAmount > 0)
                        <tr>
                            <td class="summary-label">
                                Discount
                            </td>
                            <td class="summary-value">
                                {{ $currency }}
                                {{ number_format($discountAmount, 2) }}
                            </td>
                        </tr>
                    @endif

                    {{-- VAT / TAX --}}
                    @if($displayVat)
                        <tr>
                            <td class="summary-label">
                                VAT / Tax @if(!empty($vatPercentage) && (float) $vatPercentage > 0)({{ (float) $vatPercentage == (int) $vatPercentage ? (int) $vatPercentage : number_format((float) $vatPercentage, 2) }}%)@endif
                            </td>
                            <td class="summary-value">
                                {{ $currency }}
                                {{ number_format($vatAmount, 2) }}
                            </td>
                        </tr>
                    @endif

                    {{-- TOTAL --}}
                    <tr class="summary-total">
                        <td class="summary-label">
                            TOTAL
                        </td>
                        <td class="summary-value">
                            {{ $currency }}
                            {{ number_format((float) $quotation->grand_total, 2) }}
                        </td>
                    </tr>

                </table>

                {{-- AUTHORIZED SIGNATURE --}}
                @if($showSignature)
                    <div class="terms-box" style="margin-top: 10px; text-align: center;">
                        <div class="terms-title" style="text-align: center;">
                            AUTHORIZED SIGNATURE
                        </div>
                        <div class="terms-content" style="min-height: auto; padding: 8px 6px;">
                            @if($signatureBase64)
                                <div style="height: 38px; margin-bottom: 2px;">
                                    <img src="{{ $signatureBase64 }}" style="max-height: 38px; max-width: 130px; display: block; margin: 0 auto;" alt="Signature">
                                </div>
                            @else
                                <div style="height: 38px;"></div>
                            @endif
                            <div style="margin: 2px auto 4px auto; width: 120px; border-bottom: 1px solid {{ $primaryColor }};"></div>
                            <div style="font-weight: bold; font-size: 8.5px; color: {{ $textColor }};">
                                {{ $company->name ?? 'Authorized Signature' }}
                            </div>
                        </div>
                    </div>
                @endif

            </td>

        </tr>

    </table>


    {{-- =========================================================
         NOTES
    ========================================================== --}}

    @if(!empty($quotation->notes))
        <div class="notes">
            <div class="notes-title">
                NOTES
            </div>
            <div class="notes-content">
                {!! nl2br(e($quotation->notes)) !!}
            </div>
        </div>
    @endif


    {{-- =========================================================
         FOOTER
    ========================================================== --}}

    @if(!empty($template->footer_text))
        <div class="footer">
            {!! nl2br(e($template->footer_text)) !!}
        </div>
    @endif

</div>

</body>
</html>