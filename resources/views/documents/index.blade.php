@extends('layouts.app')

@section('title', 'Documents - ' . ($selectedCompany->name ?? 'Company Documents'))

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/documents.css') }}">
@endsection

@section('content')
<div class="documents-wrapper">

    {{-- 1. BREADCRUMB --}}
    <div class="doc-breadcrumb">
        <a href="{{ route('dashboard') }}">Dashboard</a>
        <span class="doc-breadcrumb-sep">›</span>
        <span class="doc-breadcrumb-curr">Documents</span>
    </div>

    {{-- 2. HEADER --}}
    <div class="doc-header">
        <div class="doc-header-titles">
            <h1>
                <i data-lucide="folder" style="color: #1f73df; width: 28px; height: 28px;"></i>
                Company Documents
                <span class="doc-company-badge">
                    <i data-lucide="building-2" style="width: 13px; height: 13px;"></i>
                    {{ $selectedCompany->name ?? 'Active Company' }}
                </span>
            </h1>
            <p>Secure repository for company files, PDFs, spreadsheets, Word documents, and images</p>
        </div>

        <div class="doc-header-actions">
            @if(count($companies) > 1)
                <form method="GET" action="{{ route('documents.index') }}" style="display: inline-block;">
                    <select name="company_id" onchange="this.form.submit()" style="height: 38px; padding: 0 12px; border-radius: 8px; border: 1px solid var(--doc-slate-200); background: #fff; font-size: 13px; font-weight: 600; color: var(--doc-slate-800);">
                        @foreach($companies as $comp)
                            <option value="{{ $comp->id }}" {{ $companyId == $comp->id ? 'selected' : '' }}>
                                {{ $comp->name }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif

            @if(auth()->user()->hasPermission('documents.upload'))
                <button type="button" class="doc-btn doc-btn-primary" onclick="openUploadModal()">
                    <i data-lucide="upload-cloud"></i>
                    Upload Document
                </button>
            @endif
        </div>
    </div>

    {{-- 3. KPI STATS GRID (5 CARDS) --}}
    <section class="doc-kpi-grid">
        {{-- Total Documents --}}
        <div class="doc-kpi-card blue">
            <div class="doc-kpi-head">
                <span class="doc-kpi-label">Total Documents</span>
                <div class="doc-kpi-icon blue">
                    <i data-lucide="files"></i>
                </div>
            </div>
            <div class="doc-kpi-value">{{ number_format($stats['total_documents']) }}</div>
            <div class="doc-kpi-sub">Total company files</div>
        </div>

        {{-- PDF Files --}}
        <div class="doc-kpi-card red">
            <div class="doc-kpi-head">
                <span class="doc-kpi-label">PDF Files</span>
                <div class="doc-kpi-icon red">
                    <i data-lucide="file-text"></i>
                </div>
            </div>
            <div class="doc-kpi-value">{{ number_format($stats['pdf_count']) }}</div>
            <div class="doc-kpi-sub">Portable documents</div>
        </div>

        {{-- Word Files --}}
        <div class="doc-kpi-card blue-word">
            <div class="doc-kpi-head">
                <span class="doc-kpi-label">Word Files</span>
                <div class="doc-kpi-icon blue-word">
                    <i data-lucide="file-type-2"></i>
                </div>
            </div>
            <div class="doc-kpi-value">{{ number_format($stats['word_count']) }}</div>
            <div class="doc-kpi-sub">DOC &amp; DOCX files</div>
        </div>

        {{-- Excel Spreadsheets --}}
        <div class="doc-kpi-card emerald">
            <div class="doc-kpi-head">
                <span class="doc-kpi-label">Excel Spreadsheets</span>
                <div class="doc-kpi-icon emerald">
                    <i data-lucide="sheet"></i>
                </div>
            </div>
            <div class="doc-kpi-value">{{ number_format($stats['excel_count']) }}</div>
            <div class="doc-kpi-sub">XLS &amp; XLSX sheets</div>
        </div>

        {{-- Images --}}
        <div class="doc-kpi-card amber">
            <div class="doc-kpi-head">
                <span class="doc-kpi-label">Image Files</span>
                <div class="doc-kpi-icon amber">
                    <i data-lucide="image"></i>
                </div>
            </div>
            <div class="doc-kpi-value">{{ number_format($stats['image_count']) }}</div>
            <div class="doc-kpi-sub">JPG, JPEG &amp; PNG</div>
        </div>
    </section>

    {{-- 4. FILTER BAR --}}
    <section class="doc-filter-card">
        <form method="GET" action="{{ route('documents.index') }}" class="doc-filter-grid">
            <input type="hidden" name="company_id" value="{{ $companyId }}">

            <div class="doc-filter-group">
                <label for="search">Search Document</label>
                <input
                    type="text"
                    id="search"
                    name="search"
                    placeholder="Search by name, file, or description..."
                    value="{{ request('search') }}"
                >
            </div>

            <div class="doc-filter-group">
                <label for="file_type">File Type</label>
                <select id="file_type" name="file_type">
                    <option value="">All Supported Types</option>
                    <option value="pdf" {{ request('file_type') === 'pdf' ? 'selected' : '' }}>PDF Document (.pdf)</option>
                    <option value="word" {{ request('file_type') === 'word' ? 'selected' : '' }}>Word Document (.doc, .docx)</option>
                    <option value="excel" {{ request('file_type') === 'excel' ? 'selected' : '' }}>Excel Spreadsheet (.xls, .xlsx)</option>
                    <option value="image" {{ request('file_type') === 'image' ? 'selected' : '' }}>Images (.jpg, .jpeg, .png)</option>
                </select>
            </div>

            <div class="doc-filter-actions">
                <button type="submit" class="doc-btn doc-btn-primary">
                    <i data-lucide="search"></i>
                    Filter
                </button>

                <a href="{{ route('documents.index', ['company_id' => $companyId]) }}" class="doc-btn doc-btn-secondary">
                    <i data-lucide="rotate-ccw"></i>
                    Reset
                </a>
            </div>
        </form>
    </section>

    {{-- 5. DOCUMENTS TABLE CARD --}}
    <section class="doc-table-card">
        <div class="doc-table-card-head">
            <h2>
                <i data-lucide="folder-open" style="width: 18px; height: 18px; color: var(--doc-primary);"></i>
                Document Files ({{ $selectedCompany->name ?? 'All' }})
            </h2>
            <span style="font-size: 12.5px; color: var(--doc-slate-500);">
                Showing {{ $documents->firstItem() ?? 0 }} to {{ $documents->lastItem() ?? 0 }} of {{ $documents->total() }} files
            </span>
        </div>

        <div class="doc-table-wrap">
            <table class="doc-table">
                <thead>
                    <tr>
                        <th>Document Name</th>
                        <th>Original File</th>
                        <th style="text-align: center;">Type</th>
                        <th style="text-align: right;">Size</th>
                        <th>Uploaded By</th>
                        <th>Date Uploaded</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($documents as $doc)
                        @php
                            $ext = strtolower($doc->file_type);
                            $iconClass = match(true) {
                                $ext === 'pdf' => 'pdf',
                                in_array($ext, ['doc', 'docx']) => 'word',
                                in_array($ext, ['xls', 'xlsx']) => 'excel',
                                in_array($ext, ['jpg', 'jpeg', 'png']) => 'image',
                                default => 'generic',
                            };
                            $iconName = match($iconClass) {
                                'pdf' => 'file-text',
                                'word' => 'file-type-2',
                                'excel' => 'sheet',
                                'image' => 'image',
                                default => 'file',
                            };
                        @endphp
                        <tr>
                            <td>
                                <div class="doc-file-cell">
                                    <div class="doc-file-icon {{ $iconClass }}">
                                        <i data-lucide="{{ $iconName }}"></i>
                                    </div>
                                    <div class="doc-file-meta">
                                        <strong>{{ $doc->name }}</strong>
                                        @if($doc->description)
                                            <small title="{{ $doc->description }}">{{ Str::limit($doc->description, 55) }}</small>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span style="font-weight: 500; color: var(--doc-slate-600);" title="{{ $doc->original_filename }}">
                                    {{ Str::limit($doc->original_filename, 35) }}
                                </span>
                            </td>
                            <td style="text-align: center;">
                                <span class="doc-type-badge {{ $ext }}">
                                    {{ $ext }}
                                </span>
                            </td>
                            <td style="text-align: right; font-variant-numeric: tabular-nums; font-weight: 600; color: var(--doc-slate-600);">
                                {{ $doc->formatted_file_size }}
                            </td>
                            <td>
                                {{ $doc->creator?->name ?? 'System' }}
                            </td>
                            <td>
                                {{ $doc->created_at ? $doc->created_at->format('d M Y, h:i A') : '—' }}
                            </td>
                            <td>
                                <div class="doc-actions">
                                    @if(auth()->user()->hasPermission('documents.download'))
                                        <a
                                            href="{{ route('documents.download', $doc) }}"
                                            class="doc-action-btn download"
                                            title="Download {{ $doc->original_filename }}"
                                        >
                                            <i data-lucide="download"></i>
                                        </a>
                                    @endif

                                    @if(auth()->user()->hasPermission('documents.delete'))
                                        <form
                                            action="{{ route('documents.destroy', $doc) }}"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to delete this document ({{ addslashes($doc->name) }})? This action cannot be undone.');"
                                            style="display: inline-block; margin: 0;"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="doc-action-btn delete"
                                                title="Delete document"
                                            >
                                                <i data-lucide="trash-2"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="doc-empty-state">
                                <i data-lucide="folder-x"></i>
                                <p>No documents uploaded for this company yet</p>
                                <small style="display: block; margin-top: 4px; color: var(--doc-slate-400);">
                                    Upload PDFs, Excel sheets, Word files, or images to keep company records organized.
                                </small>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($documents->hasPages())
            <div class="doc-table-footer">
                <div>
                    Showing {{ $documents->firstItem() ?? 0 }}
                    to {{ $documents->lastItem() ?? 0 }}
                    of {{ $documents->total() }} documents
                </div>
                <div>
                    {{ $documents->links() }}
                </div>
            </div>
        @endif
    </section>

</div>

{{-- 6. UPLOAD MODAL DIALOG --}}
<div class="doc-modal-overlay" id="uploadModal" onclick="handleModalBackdropClick(event)">
    <div class="doc-modal" onclick="event.stopPropagation()">
        <div class="doc-modal-head">
            <h3>
                <i data-lucide="upload-cloud" style="color: var(--doc-primary);"></i>
                Upload New Document
            </h3>
            <button type="button" class="doc-modal-close" onclick="closeUploadModal()" aria-label="Close">
                <i data-lucide="x"></i>
            </button>
        </div>

        <form action="{{ route('documents.store') }}" method="POST" enctype="multipart/form-data" id="uploadForm">
            @csrf
            <input type="hidden" name="company_id" value="{{ $companyId }}">

            <div class="doc-modal-body">
                <div class="doc-form-group">
                    <label for="docName">Document Name <span class="req">*</span></label>
                    <input
                        type="text"
                        id="docName"
                        name="name"
                        placeholder="e.g. Business Registration, Tax Clearance 2026, Agreement"
                        required
                        maxlength="255"
                        value="{{ old('name') }}"
                    >
                </div>

                <div class="doc-form-group">
                    <label>Choose File <span class="req">*</span></label>
                    <div class="doc-dropzone" id="dropzone" onclick="document.getElementById('fileInput').click()">
                        <div class="doc-dropzone-icon">
                            <i data-lucide="file-up"></i>
                        </div>
                        <p>Click to select or drag &amp; drop file here</p>
                        <small>Allowed formats: PDF, Word (DOC, DOCX), Excel (XLS, XLSX), JPG, PNG (Max 40MB)</small>
                    </div>

                    <input
                        type="file"
                        id="fileInput"
                        name="document_file"
                        accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png"
                        required
                        style="display: none;"
                        onchange="handleFileSelected(this)"
                    >

                    <div class="doc-file-selected" id="fileSelectedInfo">
                        <i data-lucide="check-circle" style="color: var(--doc-emerald); width: 16px; height: 16px;"></i>
                        <span id="fileNameDisplay">No file chosen</span>
                        <span id="fileSizeDisplay" style="color: var(--doc-slate-500); font-size: 11.5px; margin-left: auto;"></span>
                    </div>
                </div>

                <div class="doc-form-group">
                    <label for="docDescription">Description (Optional)</label>
                    <textarea
                        id="docDescription"
                        name="description"
                        rows="3"
                        placeholder="Optional notes or context for this document..."
                    >{{ old('description') }}</textarea>
                </div>
            </div>

            <div class="doc-modal-footer">
                <button type="button" class="doc-btn doc-btn-secondary" onclick="closeUploadModal()">
                    Cancel
                </button>
                <button type="submit" class="doc-btn doc-btn-primary" id="uploadSubmitBtn">
                    <i data-lucide="check"></i>
                    Upload Document
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const MAX_FILE_SIZE_BYTES = 40 * 1024 * 1024; // 40MB
    const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];

    function openUploadModal() {
        const modal = document.getElementById('uploadModal');
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
            setTimeout(() => {
                const nameInput = document.getElementById('docName');
                if (nameInput) nameInput.focus();
            }, 100);
            if (window.lucide) {
                window.lucide.createIcons();
            }
        }
    }

    function closeUploadModal() {
        const modal = document.getElementById('uploadModal');
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }
    }

    function handleModalBackdropClick(event) {
        if (event.target.id === 'uploadModal') {
            closeUploadModal();
        }
    }

    function handleFileSelected(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            const nameDisplay = document.getElementById('fileNameDisplay');
            const sizeDisplay = document.getElementById('fileSizeDisplay');
            const infoBox = document.getElementById('fileSelectedInfo');
            const nameInput = document.getElementById('docName');

            // Format extension check
            const extension = file.name.split('.').pop().toLowerCase();
            if (!ALLOWED_EXTENSIONS.includes(extension)) {
                input.value = '';
                if (infoBox) infoBox.classList.remove('active');
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Invalid File Format',
                        text: `The selected file type (.${extension}) is not supported. Please upload a PDF, Word, Excel, JPG, or PNG document.`,
                        confirmButtonColor: '#dc2626'
                    });
                } else {
                    alert('Invalid file format. Allowed formats: PDF, Word, Excel, JPG, PNG.');
                }
                return;
            }

            // 40MB file size check
            if (file.size > MAX_FILE_SIZE_BYTES) {
                const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
                input.value = '';
                if (infoBox) infoBox.classList.remove('active');
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'File Too Large',
                        html: `Selected file is <strong>${sizeMb} MB</strong>.<br>The maximum allowed upload size is <strong>40 MB</strong>.`,
                        confirmButtonColor: '#dc2626'
                    });
                } else {
                    alert(`The file is ${sizeMb} MB, which exceeds the 40MB limit.`);
                }
                return;
            }

            if (nameDisplay) nameDisplay.textContent = file.name;
            if (sizeDisplay) {
                const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
                sizeDisplay.textContent = `${sizeMb} MB`;
            }
            if (infoBox) infoBox.classList.add('active');

            // Auto-fill document name if empty
            if (nameInput && !nameInput.value.trim()) {
                const cleanName = file.name.replace(/\.[^/.]+$/, "");
                nameInput.value = cleanName;
            }

            if (window.lucide) {
                window.lucide.createIcons();
            }
        }
    }

    // Drag and drop handlers
    document.addEventListener('DOMContentLoaded', function () {
        const dropzone = document.getElementById('dropzone');
        const fileInput = document.getElementById('fileInput');
        const uploadForm = document.getElementById('uploadForm');

        if (dropzone && fileInput) {
            ['dragenter', 'dragover'].forEach(eventName => {
                dropzone.addEventListener(eventName, (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    dropzone.classList.add('dragover');
                }, false);
            });

            ['dragleave', 'drop'].forEach(eventName => {
                dropzone.addEventListener(eventName, (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    dropzone.classList.remove('dragover');
                }, false);
            });

            dropzone.addEventListener('drop', (e) => {
                const dt = e.dataTransfer;
                const files = dt.files;
                if (files && files.length > 0) {
                    fileInput.files = files;
                    handleFileSelected(fileInput);
                }
            });
        }

        // Form submit validation
        if (uploadForm) {
            uploadForm.addEventListener('submit', function (e) {
                const file = fileInput.files ? fileInput.files[0] : null;
                if (!file) {
                    e.preventDefault();
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'warning',
                            title: 'No File Chosen',
                            text: 'Please select a document file to upload.',
                            confirmButtonColor: '#1f73df'
                        });
                    }
                    return false;
                }

                if (file.size > MAX_FILE_SIZE_BYTES) {
                    e.preventDefault();
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'File Size Exceeded',
                            text: 'The file exceeds 40MB. Please choose a smaller file.',
                            confirmButtonColor: '#dc2626'
                        });
                    }
                    return false;
                }
            });
        }

        // Auto open modal if validation errors exist
        @if($errors->any())
            openUploadModal();
        @endif
    });
</script>
@endsection
