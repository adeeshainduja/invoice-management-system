<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        {{ $template->template_name }} - Preview
    </title>


    <link
        rel="stylesheet"
        href="{{ asset('css/dashboard.css') }}"
    >

    <link
        rel="stylesheet"
        href="{{ asset('css/template-preview.css') }}"
    >


    <script src="https://unpkg.com/lucide@latest"></script>

</head>


<body>


@include('partials.sidebar')


<div class="page content-wrapper">


    @include('partials.topbar')



    <main>


        {{-- BREADCRUMB --}}
        <div class="breadcrumb">

            <a href="{{ route('dashboard') }}">
                Home
            </a>

            <span>›</span>


            <a
                href="{{ route(
                    'templates.index',
                    [
                        'company_id' =>
                            $template->company_id
                    ]
                ) }}"
            >
                Templates
            </a>

            <span>›</span>

            Preview

        </div>



        {{-- HEADER --}}
        <div class="preview-page-heading">


            <div>

                <div class="preview-title-row">

                    <h1>
                        {{ $template->template_name }}
                    </h1>


                    @if($template->is_system)
                        <span class="system-badge" style="background:#e0e7ff; color:#3730a3; padding:2px 8px; border-radius:4px; font-size:12px; font-weight:600;">
                            System
                        </span>
                    @elseif($template->is_default)
                        <span class="default-badge">
                            Default
                        </span>
                    @endif

                </div>


                <p>
                    {{
                        ucfirst(
                            strtolower(
                                $template->document_type
                            )
                        )
                    }}
                    Template Preview
                </p>

            </div>


            <div style="display: flex; gap: 10px; align-items: center;">
                @if(!$template->is_system)
                    <a
                        href="{{ route('templates.edit', $template->id) }}"
                        class="edit-template-btn"
                        style="background:#1474e8; color:#ffffff; border:1px solid #1474e8; padding:8px 16px; border-radius:6px; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:6px; box-shadow:0 1px 2px rgba(0,0,0,0.05);"
                    >
                        <i data-lucide="edit-3"></i>
                        Edit Template
                    </a>
                @endif

                <a
                    href="{{ $template->company_id
                        ? route(
                            'templates.index',
                            [
                                'company_id' =>
                                    $template->company_id
                            ]
                        )
                        : route('templates.index') }}"
                    class="back-btn"
                >
                    <i data-lucide="arrow-left"></i>
                    Back to Templates
                </a>
            </div>

        </div>




        {{-- SETTINGS --}}
        <div class="template-settings">

            <div>

                <span>
                    Company
                </span>

                <strong>
                    {{ $company->name }}
                </strong>

            </div>


            <div>

                <span>
                    Type
                </span>

                <strong>
                    {{
                        ucfirst(
                            strtolower(
                                $template->document_type
                            )
                        )
                    }}
                </strong>

            </div>


            <div>

                <span>
                    Logo
                </span>

                <strong>
                    {{ $template->show_logo
                        ? 'Shown'
                        : 'Hidden' }}
                </strong>

            </div>


            <div>

                <span>
                    Bank Details
                </span>

                <strong>
                    {{ $template->show_bank_details
                        ? 'Shown'
                        : 'Hidden' }}
                </strong>

            </div>


            <div>

                <span>
                    VAT
                </span>

                <strong>
                    {{ $template->show_vat
                        ? 'Shown'
                        : 'Hidden' }}
                </strong>

            </div>


            <div>

                <span>
                    Signature
                </span>

                <strong>
                    {{ $template->show_signature
                        ? 'Shown'
                        : 'Hidden' }}
                </strong>

            </div>

        </div>



        {{-- DOCUMENT PREVIEW --}}
        <div class="preview-background">


            <div class="preview-label">

                <i data-lucide="eye"></i>

                Template Preview

            </div>



            <article
                class="template-document"
                style="
                    --primary: {{ $colors['primary'] }};
                    --secondary: {{ $colors['secondary'] }};
                    --text: {{ $colors['text'] }};
                    --accent: {{ $colors['accent'] }};
                "
            >
                <div class="top-color"></div>

                {{-- DOCUMENT HEADER --}}
                <div class="document-header">

                    <div class="company-info">
                        @if($template->show_logo)
                            @php
                                $logoData = !empty($company->logo_path) ? \App\Models\Company::resolveLogoBase64($company->logo_path) : null;
                            @endphp
                            @if($logoData)
                                <img
                                    src="{{ $logoData }}"
                                    class="company-logo"
                                    alt="Company Logo"
                                >
                            @elseif(!empty($company->logo_path))
                                <img
                                    src="{{ asset('storage/' . ltrim($company->logo_path, '/')) }}"
                                    class="company-logo"
                                    alt="Company Logo"
                                    onerror="this.style.display='none'"
                                >
                            @else
                                <div style="width: 58px; height: 58px; border-radius: 8px; background: var(--secondary); border: 1.5px solid var(--accent); display: flex; align-items: center; justify-content: center; color: var(--primary); font-weight: 800; font-size: 18px; flex-shrink: 0;">
                                    {{ strtoupper(substr($company->name ?? 'CO', 0, 2)) }}
                                </div>
                            @endif
                        @endif

                        <div>
                            <h2>{{ $company->name }}</h2>
                            <p>{{ $company->address_line_1 }}</p>
                            @if($company->address_line_2)
                                <p>{{ $company->address_line_2 }}</p>
                            @endif
                            <p>
                                {{ $company->city }}@if($company->country), {{ $company->country }}@endif
                            </p>
                            <p><strong>Tel:</strong> {{ $company->phone }} | <strong>Email:</strong> {{ $company->email }}</p>
                            @if(!empty($company->tin_number))
                                <p><strong>Supplier TIN:</strong> {{ $company->tin_number }}</p>
                            @else
                                <p><strong>Supplier TIN:</strong> 102938475</p>
                            @endif
                            @if($template->show_vat)
                                <p><strong>VAT Reg No:</strong> {{ $company->vat_number ?? 'VAT-102938475-7000' }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="document-title">
                        <h1>
                            @if($template->document_type === 'INVOICE')
                                {{ $template->show_vat ? 'TAX INVOICE' : 'INVOICE' }}
                            @else
                                {{ $template->show_vat ? 'TAX QUOTATION' : 'QUOTATION' }}
                            @endif
                        </h1>

                        <strong>
                            @if($template->document_type === 'INVOICE')
                                INV-2026-0001
                            @else
                                QT-2026-0001
                            @endif
                        </strong>

                        <span>Date: 24 Sep 2026</span>
                        <span>Valid Until: 24 Oct 2026</span>
                    </div>

                </div>

                {{-- HEADER TEXT --}}
                @if($template->header_text)
                    <div class="template-header-text">
                        {!! nl2br(e($template->header_text)) !!}
                    </div>
                @endif

                {{-- CUSTOMER / PURCHASER --}}
                <div class="customer-section">
                    <div>
                        <span class="small-title">
                            {{ $template->document_type === 'INVOICE' ? 'BILL TO' : 'QUOTATION FOR' }}
                        </span>

                        <h3>Lanka Technologies & Logistics (Pvt) Ltd</h3>
                        <p>Attn: John Perera (Procurement Manager)</p>
                        <p>78 Lotus Road, Fort</p>
                        <p>Colombo 01, Sri Lanka</p>
                        <p>john@lankatech.lk | +94 77 123 4567</p>
                        <p style="margin-top: 5px;"><strong>Purchaser TIN:</strong> 987654321</p>
                        @if($template->show_vat)
                            <p><strong>Purchaser VAT:</strong> VAT-987654321-7000</p>
                        @endif
                    </div>

                    <div class="meta">
                        <p><span>Reference</span> <strong>REF-2026-PRJ</strong></p>
                        <p><span>Payment Terms</span> <strong>Net 30 Days</strong></p>
                        <p><span>Currency</span> <strong>{{ $company->currency ?? 'LKR' }}</strong></p>
                    </div>
                </div>

                {{-- ITEMS --}}
                <div class="items">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Description</th>
                                <th class="number">Qty</th>
                                <th class="number">Unit Price</th>
                                <th class="number">Total</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr>
                                <td>1</td>
                                <td>
                                    <strong>Enterprise Web Application & System Development</strong>
                                    <small>Custom quotation & invoice management workflow, API integration, and reporting</small>
                                </td>
                                <td class="number">1</td>
                                <td class="number">100,000.00</td>
                                <td class="number">100,000.00</td>
                            </tr>

                            <tr>
                                <td>2</td>
                                <td>
                                    <strong>Cloud Infrastructure Hardening & Automated Deployment</strong>
                                    <small>Database clustering, automated backup scheduling, SSL certificates and monitoring</small>
                                </td>
                                <td class="number">1</td>
                                <td class="number">25,000.00</td>
                                <td class="number">25,000.00</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {{-- TOTALS --}}
                <div class="totals-container">
                    <div></div>

                    <div class="totals">
                        <div>
                            <span>Subtotal</span>
                            <strong>
                                {{ $company->currency ?? 'LKR' }} 125,000.00
                            </strong>
                        </div>

                        @if($template->show_vat)
                            <div>
                                <span>VAT (18%)</span>
                                <strong>
                                    {{ $company->currency ?? 'LKR' }} 22,500.00
                                </strong>
                            </div>

                            <div class="grand-total">
                                <span>Total</span>
                                <strong>
                                    {{ $company->currency ?? 'LKR' }} 147,500.00
                                </strong>
                            </div>
                        @else
                            <div class="grand-total">
                                <span>Total</span>
                                <strong>
                                    {{ $company->currency ?? 'LKR' }} 125,000.00
                                </strong>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- AMOUNT IN WORDS --}}
                <div style="margin: 0 42px 20px; padding: 12px 18px; background: var(--secondary); border-left: 4px solid var(--accent); border-radius: 6px; font-size: 12px; color: var(--text);">
                    <strong>Amount in Words:</strong>
                    <span>
                        {{ $template->show_vat ? 'One Hundred Forty-Seven Thousand Five Hundred ' . ($company->currency ?? 'LKR') . ' Only' : 'One Hundred Twenty-Five Thousand ' . ($company->currency ?? 'LKR') . ' Only' }}
                    </span>
                </div>

                {{-- BANK DETAILS --}}
                @if($template->show_bank_details)
                    <div class="bank-details">
                        <h4>
                            <i data-lucide="building-2" style="width:14px; height:14px; vertical-align:middle; margin-right:4px;"></i>
                            Payment & Bank Details
                        </h4>

                        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px;">
                            <p><strong>Bank:</strong> {{ $bank->bank_name ?? 'Commercial Bank of Ceylon PLC' }}</p>
                            <p><strong>Branch:</strong> {{ $bank->branch_name ?? 'Corporate Banking Branch' }}</p>
                            <p><strong>Account Name:</strong> {{ $bank->bank_account_name ?? ($company->name ?? 'Demo Enterprise') }}</p>
                            <p><strong>Account No:</strong> {{ $bank->bank_account_number ?? '100029384752' }}</p>
                            <p><strong>SWIFT:</strong> {{ $bank->swift_code ?? 'CCBCLKX' }}</p>
                        </div>
                        <p style="margin-top: 8px; color: #64748b;"><em>Please include {{ $template->document_type === 'INVOICE' ? 'INV-2026-0001' : 'QT-2026-0001' }} as the reference for electronic funds transfer.</em></p>
                    </div>
                @endif

                {{-- TERMS & CONDITIONS --}}
                @if($template->terms_conditions)
                    <div class="terms">
                        <h4>
                            <i data-lucide="file-check" style="width:14px; height:14px; vertical-align:middle; margin-right:4px;"></i>
                            Terms & Conditions
                        </h4>
                        <p>{!! nl2br(e($template->terms_conditions)) !!}</p>
                    </div>
                @endif

                {{-- SIGNATURE --}}
                @if($template->show_signature)
                    <div class="signature-container">
                        <div></div>

                        <div class="signature">
                            @php
                                $sigData = !empty($company->signature_path) ? \App\Models\Company::resolveLogoBase64($company->signature_path) : null;
                            @endphp

                            @if($sigData)
                                <img
                                    src="{{ $sigData }}"
                                    alt="Signature"
                                    style="max-width:130px; max-height:55px;"
                                >
                            @elseif(!empty($company->signature_path))
                                <img
                                    src="{{ asset('storage/' . ltrim($company->signature_path, '/')) }}"
                                    alt="Signature"
                                    onerror="this.style.display='none'"
                                >
                            @else
                                <div style="height: 40px; font-family: 'Brush Script MT', cursive, sans-serif; font-size: 24px; color: var(--primary); display: flex; align-items: flex-end; justify-content: center;">
                                    {{ $company->name ?? 'Authorized Signatory' }}
                                </div>
                            @endif

                            <div class="signature-line"></div>
                            <strong>Authorized Signature</strong>
                            <small style="color: #64748b; font-size: 11px;">For and on behalf of {{ $company->name }}</small>
                        </div>
                    </div>
                @endif

                {{-- FOOTER --}}
                <div class="document-footer">
                    @if($template->footer_text)
                        {!! nl2br(e($template->footer_text)) !!}
                    @else
                        Thank you for your business.
                    @endif
                </div>

            </article>


        </div>

    </main>

</div>


<script>

    lucide.createIcons();

</script>


</body>

</html>