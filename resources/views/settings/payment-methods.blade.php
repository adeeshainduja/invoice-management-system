@extends('layouts.app')

@section('title', 'Payment Methods Settings')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/settings.css') }}">
    <style>
        .pm-card {
            background: #fff;
            border: 1px solid var(--border, #e2e8f0);
            border-radius: 12px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, .03);
            overflow: hidden;
            margin-top: 18px;
        }
        .pm-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 20px;
            border-bottom: 1px solid var(--border, #e2e8f0);
        }
        .pm-header h2 {
            margin: 0;
            font-size: 17px;
            font-weight: 600;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .pm-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .pm-table th {
            background: #f8fafc;
            padding: 12px 18px;
            text-align: left;
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            text-transform: uppercase;
            border-bottom: 1px solid #e2e8f0;
        }
        .pm-table td {
            padding: 14px 18px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        .pm-table tr:hover {
            background: #fbfcfe;
        }
        .badge-active {
            background: #dcfce7;
            color: #15803d;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-inactive {
            background: #fee2e2;
            color: #b91c1c;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
        }
        .badge-system {
            background: #eff6ff;
            color: #1d4ed8;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 10.5px;
            font-weight: 600;
        }
        .badge-custom {
            background: #f3e8ff;
            color: #7e22ce;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 10.5px;
            font-weight: 600;
        }
        .btn-add {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            background: #1f73df;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-add:hover {
            background: #175bb5;
        }
        .action-btns {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .action-btn {
            padding: 4px 8px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: #fff;
            color: #475569;
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .action-btn:hover {
            background: #f8fafc;
            color: #1e293b;
        }
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.45);
            display: none;
            place-items: center;
            z-index: 1000;
        }
        .modal-overlay.active {
            display: grid;
        }
        .modal-content {
            background: #fff;
            width: 100%;
            max-width: 440px;
            border-radius: 12px;
            padding: 22px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
    </style>
@endsection

@section('content')
    {{-- BREADCRUMB --}}
    <div class="breadcrumb">
        <a href="{{ route('dashboard') }}">Home</a>
        <span>›</span>
        <a href="{{ route('settings.index') }}">Settings</a>
        <span>›</span>
        <span>Payment Methods</span>
    </div>

    {{-- HEADING --}}
    <div class="settings-heading" style="display: flex; justify-content: space-between; align-items: flex-start;">
        <div>
            <h1>Payment Methods</h1>
            <p>Configure available payment channels (Cash, Bank Transfer, Cards, Custom gateways) used across Billing, Payments, Income, and Expenses</p>
        </div>
        @if(auth()->user()->hasPermission('payment_methods.manage'))
            <button type="button" class="btn-add" id="openAddModalBtn">
                <i data-lucide="plus-circle"></i>
                Add Payment Method
            </button>
        @endif
    </div>

    @if(session('success'))
        <div class="success-message">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="error-message">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- TABLE CARD --}}
    <div class="pm-card">
        <div class="pm-header">
            <h2>
                <i data-lucide="credit-card"></i>
                Active & Configured Payment Methods
            </h2>
            <small style="color: #64748b;">{{ $paymentMethods->count() }} methods total</small>
        </div>

        <table class="pm-table">
            <thead>
                <tr>
                    <th>Method Name</th>
                    <th>Code Key</th>
                    <th>Description</th>
                    <th>Type</th>
                    <th>Status</th>
                    @if(auth()->user()->hasPermission('payment_methods.manage'))
                        <th style="text-align: right;">Actions</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($paymentMethods as $method)
                    <tr>
                        <td>
                            <strong style="color: #0f172a;">{{ $method->name }}</strong>
                        </td>
                        <td>
                            <code style="background: #f1f5f9; padding: 2px 6px; border-radius: 4px; font-size: 11px; color: #334155;">
                                {{ $method->code }}
                            </code>
                        </td>
                        <td>
                            <span style="color: #64748b;">{{ $method->description ?? 'No description' }}</span>
                        </td>
                        <td>
                            @if($method->is_system)
                                <span class="badge-system">System Default</span>
                            @else
                                <span class="badge-custom">Custom</span>
                            @endif
                        </td>
                        <td>
                            @if($method->is_active)
                                <span class="badge-active">Active</span>
                            @else
                                <span class="badge-inactive">Inactive</span>
                            @endif
                        </td>
                        @if(auth()->user()->hasPermission('payment_methods.manage'))
                            <td style="text-align: right;">
                                <div class="action-btns" style="justify-content: flex-end;">
                                    {{-- Toggle Status --}}
                                    <form action="{{ route('settings.payment-methods.toggle-status', $method->id) }}" method="POST" style="display: inline;">
                                        @csrf
                                        <button type="submit" class="action-btn" title="{{ $method->is_active ? 'Deactivate' : 'Activate' }}">
                                            @if($method->is_active)
                                                <i data-lucide="power-off" style="width: 14px; color: #ea580c;"></i>
                                                Disable
                                            @else
                                                <i data-lucide="power" style="width: 14px; color: #16a34a;"></i>
                                                Enable
                                            @endif
                                        </button>
                                    </form>

                                    {{-- Edit Button --}}
                                    <button
                                        type="button"
                                        class="action-btn editMethodBtn"
                                        data-id="{{ $method->id }}"
                                        data-name="{{ $method->name }}"
                                        data-desc="{{ $method->description }}"
                                    >
                                        <i data-lucide="pencil" style="width: 14px;"></i>
                                        Edit
                                    </button>

                                    {{-- Delete Button (custom only) --}}
                                    @if(! $method->is_system)
                                        <form
                                            action="{{ route('settings.payment-methods.destroy', $method->id) }}"
                                            method="POST"
                                            onsubmit="return confirm('Delete payment method {{ $method->name }}?');"
                                            style="display: inline;"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="action-btn" style="color: #dc2626;" title="Delete">
                                                <i data-lucide="trash-2" style="width: 14px;"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 30px; color: #64748b;">
                            No payment methods configured.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- ADD MODAL --}}
    <div class="modal-overlay" id="addModal">
        <div class="modal-content">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                <h3 style="margin: 0; font-size: 16px;">Add New Payment Method</h3>
                <button type="button" id="closeAddModalBtn" style="background: none; border: none; font-size: 20px; cursor: pointer; color: #94a3b8;">&times;</button>
            </div>
            <form action="{{ route('settings.payment-methods.store') }}" method="POST">
                @csrf
                <div style="margin-bottom: 14px;">
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px;">Method Name <span style="color: #dc2626;">*</span></label>
                    <input type="text" name="name" placeholder="e.g. PayPal, Online Payment Gateway, Crypto" required style="width: 100%; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 8px;">
                </div>
                <div style="margin-bottom: 18px;">
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px;">Description (Optional)</label>
                    <input type="text" name="description" placeholder="Brief note about this method" style="width: 100%; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 8px;">
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" class="action-btn" id="cancelAddModalBtn" style="padding: 8px 14px;">Cancel</button>
                    <button type="submit" class="btn-add">Save Payment Method</button>
                </div>
            </form>
        </div>
    </div>

    {{-- EDIT MODAL --}}
    <div class="modal-overlay" id="editModal">
        <div class="modal-content">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
                <h3 style="margin: 0; font-size: 16px;">Edit Payment Method</h3>
                <button type="button" id="closeEditModalBtn" style="background: none; border: none; font-size: 20px; cursor: pointer; color: #94a3b8;">&times;</button>
            </div>
            <form id="editForm" method="POST">
                @csrf
                @method('PUT')
                <div style="margin-bottom: 14px;">
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px;">Method Name <span style="color: #dc2626;">*</span></label>
                    <input type="text" name="name" id="edit_name" required style="width: 100%; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 8px;">
                </div>
                <div style="margin-bottom: 18px;">
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px;">Description</label>
                    <input type="text" name="description" id="edit_description" style="width: 100%; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 8px;">
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" class="action-btn" id="cancelEditModalBtn" style="padding: 8px 14px;">Cancel</button>
                    <button type="submit" class="btn-add">Update Method</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const addModal = document.getElementById('addModal');
        const openAddBtn = document.getElementById('openAddModalBtn');
        const closeAddBtn = document.getElementById('closeAddModalBtn');
        const cancelAddBtn = document.getElementById('cancelAddModalBtn');

        if (openAddBtn) {
            openAddBtn.addEventListener('click', () => addModal.classList.add('active'));
            closeAddBtn.addEventListener('click', () => addModal.classList.remove('active'));
            cancelAddBtn.addEventListener('click', () => addModal.classList.remove('active'));
        }

        const editModal = document.getElementById('editModal');
        const editForm = document.getElementById('editForm');
        const editName = document.getElementById('edit_name');
        const editDesc = document.getElementById('edit_description');
        const closeEditBtn = document.getElementById('closeEditModalBtn');
        const cancelEditBtn = document.getElementById('cancelEditModalBtn');

        document.querySelectorAll('.editMethodBtn').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.dataset.id;
                editName.value = btn.dataset.name;
                editDesc.value = btn.dataset.desc || '';
                editForm.action = "/settings/payment-methods/" + id;
                editModal.classList.add('active');
            });
        });

        closeEditBtn.addEventListener('click', () => editModal.classList.remove('active'));
        cancelEditBtn.addEventListener('click', () => editModal.classList.remove('active'));
    });
</script>
@endsection
