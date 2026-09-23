@extends('layouts.app')

@section('title', 'Create New')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/create-new.css') }}">
@endsection

@section('content')
    <div class="heading">
        <div>
            <h1>Create New</h1>
            <p>Select what you want to create</p>
        </div>
    </div>

    <div class="create-grid">
        <a href="{{ route('customers.create') }}" class="create-card">
            <i data-lucide="user-plus"></i>
            <strong>Customer</strong>
            <span>Add a new customer</span>
        </a>

        <a href="{{ route('quotations.create') }}" class="create-card">
            <i data-lucide="file-text"></i>
            <strong>Quotation</strong>
            <span>Create a quotation</span>
        </a>

        <a href="{{ route('invoices.create') }}" class="create-card">
            <i data-lucide="receipt-text"></i>
            <strong>Invoice</strong>
            <span>Create an invoice</span>
        </a>

        <a href="{{ route('templates.create') }}" class="create-card">
            <i data-lucide="notebook-tabs"></i>
            <strong>Template</strong>
            <span>Create a template</span>
        </a>

        <a href="{{ route('companies.create') }}" class="create-card">
            <i data-lucide="building-2"></i>
            <strong>Company</strong>
            <span>Add a company</span>
        </a>
    </div>
@endsection