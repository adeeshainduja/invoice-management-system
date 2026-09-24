<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Templates</title>


    <link
        rel="stylesheet"
        href="{{ asset('css/dashboard.css') }}"
    >

    <link
        rel="stylesheet"
        href="{{ asset('css/templates.css') }}"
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

            Templates

        </div>



        {{-- PAGE HEADING --}}
        <div class="templates-heading">


            <div>

                <h1>
                    Templates
                </h1>

                <p>
                    Manage quotation and invoice document templates
                </p>

            </div>


            <a
                href="{{ $companyId
                    ? route(
                        'templates.create',
                        ['company_id' => $companyId]
                    )
                    : route('templates.create') }}"
                class="new-template-btn"
            >

                <i data-lucide="plus"></i>

                New Template

            </a>

        </div>



        {{-- SUCCESS --}}
        @if(session('success'))

            <div class="alert-success">

                {{ session('success') }}

            </div>

        @endif



        {{-- FILTER --}}
        <form
            method="GET"
            action="{{ route('templates.index') }}"
            class="template-filter"
        >


            @if($companyId)

                <input
                    type="hidden"
                    name="company_id"
                    value="{{ $companyId }}"
                >

            @endif


            <select name="document_type">

                <option value="">
                    All Document Types
                </option>


                <option
                    value="QUOTATION"
                    {{ request('document_type') === 'QUOTATION'
                        ? 'selected'
                        : '' }}
                >
                    Quotation
                </option>


                <option
                    value="INVOICE"
                    {{ request('document_type') === 'INVOICE'
                        ? 'selected'
                        : '' }}
                >
                    Invoice
                </option>

            </select>


            <button
                type="submit"
                class="filter-btn"
            >

                <i data-lucide="filter"></i>

                Filter

            </button>


            <a
                href="{{ $companyId
                    ? route(
                        'templates.index',
                        ['company_id' => $companyId]
                    )
                    : route('templates.index') }}"
                class="clear-btn"
            >
                Clear
            </a>

        </form>



        {{-- TEMPLATE TABLE --}}
        <section class="templates-table-card">


            <div class="table-wrap">


                <table>


                    <thead>

                    <tr>

                        <th>#</th>

                        <th>
                            Template Name
                        </th>

                        <th>
                            Document
                        </th>

                        <th>
                            Type
                        </th>

                        <th>
                            Logo
                        </th>

                        <th>
                            Bank
                        </th>

                        <th>
                            VAT
                        </th>

                        <th>
                            Signature
                        </th>

                        <th>
                            Default / Rule
                        </th>

                        <th>
                            Actions
                        </th>

                    </tr>

                    </thead>



                    <tbody>


                    @forelse($templates as $template)


                        <tr
                            class="clickable-template-row"
                            onclick="window.location='{{ route(
                                'templates.show',
                                $template->id
                            ) }}'"
                        >


                            <td>

                                {{
                                    $templates->firstItem()
                                    + $loop->index
                                }}

                            </td>



                            {{-- TEMPLATE NAME --}}
                            <td>

                                <a
                                    href="{{ route(
                                        'templates.show',
                                        $template->id
                                    ) }}"
                                    class="template-name-link"
                                    onclick="event.stopPropagation()"
                                >

                                    {{ $template->template_name }}

                                </a>

                            </td>



                            {{-- DOCUMENT TYPE --}}
                            <td>
                                @if($template->document_type === 'BOTH')
                                    <span class="document-type quotation">Quotation</span> / <span class="document-type invoice">Invoice</span>
                                @else
                                    <span class="document-type {{ strtolower($template->document_type) }}">
                                        {{ ucfirst(strtolower($template->document_type)) }}
                                    </span>
                                @endif
                            </td>

                            {{-- TYPE --}}
                            <td>
                                @if($template->is_system)
                                    <span style="display: inline-block; padding: 3px 9px; border-radius: 6px; font-size: 12px; font-weight: 700; background: #e0f2fe; color: #0284c7; letter-spacing: 0.3px;">
                                        System
                                    </span>
                                @else
                                    <span style="display: inline-block; padding: 3px 9px; border-radius: 6px; font-size: 12px; font-weight: 700; background: #f1f5f9; color: #475569; letter-spacing: 0.3px;">
                                        Custom
                                    </span>
                                @endif
                            </td>

                            {{-- LOGO --}}
                            <td>
                                @if($template->show_logo)
                                    <i data-lucide="check" class="yes-icon"></i>
                                @else
                                    <span class="no-value">-</span>
                                @endif
                            </td>

                            {{-- BANK --}}
                            <td>
                                @if($template->show_bank_details)
                                    <i data-lucide="check" class="yes-icon"></i>
                                @else
                                    <span class="no-value">-</span>
                                @endif
                            </td>

                            {{-- VAT --}}
                            <td>
                                @if($template->show_vat)
                                    <i data-lucide="check" class="yes-icon"></i>
                                @else
                                    <span class="no-value">-</span>
                                @endif
                            </td>

                            {{-- SIGNATURE --}}
                            <td>
                                @if($template->show_signature)
                                    <i data-lucide="check" class="yes-icon"></i>
                                @else
                                    <span class="no-value">-</span>
                                @endif
                            </td>

                            {{-- DEFAULT / RULE --}}
                            <td>
                                @if($template->system_key === 'STANDARD')
                                    <span style="display: inline-block; padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 600; background: #f8fafc; color: #334155; border: 1px solid #cbd5e1;">
                                        Fallback
                                    </span>
                                @elseif($template->system_key === 'VAT_TAX')
                                    <span style="display: inline-block; padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 600; background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;">
                                        VAT Priority
                                    </span>
                                @elseif($template->is_default)
                                    <span class="default-badge">
                                        Default
                                    </span>
                                @else
                                    <span class="not-default">
                                        -
                                    </span>
                                @endif
                            </td>

                            {{-- ACTION --}}
                            <td>
                                <div class="template-actions-cell">
                                    <a
                                        href="{{ route('templates.show', $template->id) }}"
                                        class="preview-template-btn"
                                        onclick="event.stopPropagation()"
                                        title="Preview Template"
                                    >
                                        <i data-lucide="eye"></i>
                                        Preview
                                    </a>

                                    @php
                                        $isSystemTemplate = $template->is_system
                                            || $template->system_key !== null
                                            || in_array($template->template_name, ['Standard Template', 'VAT Registered Company - Tax Template']);
                                    @endphp

                                    @if(!$isSystemTemplate)
                                        <a
                                            href="{{ route('templates.edit', $template->id) }}"
                                            class="edit-template-btn"
                                            onclick="event.stopPropagation()"
                                            title="Edit Template"
                                        >
                                            <i data-lucide="edit-3"></i>
                                            Edit
                                        </a>

                                        <button
                                            type="button"
                                            class="delete-template-btn"
                                            onclick="event.stopPropagation(); openDeactivateModal({{ $template->id }}, '{{ addslashes($template->template_name) }}')"
                                            title="Deactivate Template"
                                        >
                                            <i data-lucide="trash-2"></i>
                                            Delete
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>



                    @empty


                        <tr>

                            <td
                                colspan="9"
                                class="empty"
                            >

                                @if(!$companyId)

                                    Select a company to view templates.

                                @else

                                    No templates found.

                                @endif

                            </td>

                        </tr>


                    @endforelse


                    </tbody>

                </table>

            </div>



            {{-- PAGINATION --}}
            <div class="table-footer">


                <span>

                    Showing

                    {{
                        $templates->firstItem()
                        ?? 0
                    }}

                    to

                    {{
                        $templates->lastItem()
                        ?? 0
                    }}

                    of

                    {{ $templates->total() }}

                    templates

                </span>

            </div>

        </section>

    </main>

</div>

{{-- DEACTIVATE TEMPLATE CONFIRMATION MODAL --}}
<div id="deactivateModal" class="deactivate-modal-overlay" style="display: none;">
    <div class="deactivate-modal-card">
        <div class="deactivate-modal-header">
            <div class="deactivate-modal-icon">
                <i data-lucide="alert-triangle"></i>
            </div>
            <div>
                <h3 style="margin: 0; font-size: 18px; font-weight: 700; color: #0f172a;">Deactivate this template?</h3>
                <p id="deactivateTemplateName" style="margin: 4px 0 0; font-size: 13px; color: #64748b; font-weight: 600;"></p>
            </div>
        </div>

        <div class="deactivate-modal-body">
            <p style="margin: 0; font-size: 14px; color: #475569; line-height: 1.5;">
                This template will no longer be available for new documents, but existing documents using it will remain unchanged.
            </p>
        </div>

        <form id="deactivateForm" method="POST" action="">
            @csrf
            @method('DELETE')
            <div class="deactivate-modal-actions">
                <button type="button" class="btn-cancel" onclick="closeDeactivateModal()">
                    Cancel
                </button>
                <button type="submit" class="btn-deactivate">
                    Deactivate
                </button>
            </div>
        </form>
    </div>
</div>

<script>

    lucide.createIcons();

    function openDeactivateModal(id, name) {
        const modal = document.getElementById('deactivateModal');
        const form = document.getElementById('deactivateForm');
        const nameEl = document.getElementById('deactivateTemplateName');

        form.action = '{{ url('templates') }}/' + id;
        if (nameEl) {
            nameEl.textContent = name;
        }
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        if (window.lucide) {
            lucide.createIcons();
        }
    }

    function closeDeactivateModal() {
        const modal = document.getElementById('deactivateModal');
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }

    window.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeDeactivateModal();
        }
    });

    document.getElementById('deactivateModal')?.addEventListener('click', function(e) {
        if (e.target === this) {
            closeDeactivateModal();
        }
    });

</script>


</body>

</html>