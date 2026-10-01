@extends('layouts.app')

@section('title', 'Customers')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/customers.css') }}">
@endsection

@section('content')

        {{-- BREADCRUMB --}}
        <div class="breadcrumb">

            <a href="{{ route('dashboard') }}">
                Home
            </a>

            <span>›</span>

            Customers

        </div>


        {{-- PAGE HEADER --}}
        <div class="customer-heading">

            <div>
                <h1>Customers</h1>

                <p>
                    Manage your customers for the selected company
                </p>
            </div>


            <a
                href="{{ $companyId
                    ? route('customers.create', ['company_id' => $companyId])
                    : route('customers.create') }}"
                class="add-customer"
            >
                <i data-lucide="plus"></i>

                Add Customer
            </a>

        </div>


        {{-- MESSAGES --}}
        @if(session('success'))

            <div class="alert-success">
                {{ session('success') }}
            </div>

        @endif


        @if(session('error'))

            <div class="alert-error">
                {{ session('error') }}
            </div>

        @endif


        {{-- FILTERS --}}
        <form
            method="GET"
            action="{{ route('customers.index') }}"
            class="customer-filter"
        >

            @if($companyId)

                <input
                    type="hidden"
                    name="company_id"
                    value="{{ $companyId }}"
                >

            @endif


            <div class="search-input">

                <i data-lucide="search"></i>

                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    placeholder="Search customers by name, business name, email or phone..."
                >

            </div>


            <select name="status">

                <option value="">
                    All Status
                </option>

                <option
                    value="ACTIVE"
                    {{ request('status') === 'ACTIVE' ? 'selected' : '' }}
                >
                    Active
                </option>

                <option
                    value="INACTIVE"
                    {{ request('status') === 'INACTIVE' ? 'selected' : '' }}
                >
                    Inactive
                </option>

            </select>


            <select name="city">

                <option value="">
                    All Cities
                </option>

                @foreach($cities as $city)

                    <option
                        value="{{ $city }}"
                        {{ request('city') === $city ? 'selected' : '' }}
                    >
                        {{ $city }}
                    </option>

                @endforeach

            </select>


            <button
                type="submit"
                class="search-btn"
            >
                <i data-lucide="search"></i>
                Search
            </button>


            <a
                href="{{ $companyId
                    ? route('customers.index', ['company_id' => $companyId])
                    : route('customers.index') }}"
                class="clear-btn"
            >
                Clear Filters
            </a>

        </form>


        {{-- CUSTOMER TABLE --}}
        <section class="customer-table-card">

            <div class="table-wrap">

                <table>

                    <thead>

                    <tr>
                        <th>#</th>
                        <th>Customer Name</th>
                        <th>Business Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>City</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>

                    </thead>


                    <tbody>

                    @forelse($customers as $customer)

                        <tr>

                            <td>
                                {{ $customers->firstItem() + $loop->index }}
                            </td>


                            <td>
                                {{ $customer->customer_name }}
                            </td>


                            <td>
                                {{ $customer->business_name }}
                            </td>


                            <td>
                                {{ $customer->email ?: '-' }}
                            </td>


                            <td>
                                {{ $customer->phone ?: '-' }}
                            </td>


                            <td>
                                {{ $customer->city ?: '-' }}
                            </td>


                            <td>

                                <span class="customer-status {{ strtolower($customer->status) }}">
                                    {{ ucfirst(strtolower($customer->status)) }}
                                </span>

                            </td>


                            <td>

                                <div class="actions">

                                    {{-- VIEW --}}
                                    <a
                                        href="{{ route('customers.show', $customer->id) }}"
                                        title="View"
                                    >
                                        <i data-lucide="eye"></i>
                                    </a>


                                    {{-- EDIT --}}
                                    <a
                                        href="{{ route('customers.edit', $customer->id) }}"
                                        title="Edit"
                                    >
                                        <i data-lucide="pencil"></i>
                                    </a>


                                    <button
                                        type="button"
                                        title="More"
                                    >
                                        <i data-lucide="more-horizontal"></i>
                                    </button>

                                </div>

                            </td>

                        </tr>


                    @empty

                        <tr>

                            <td
                                colspan="8"
                                class="empty"
                            >

                                @if(!$companyId)

                                    No company selected.

                                @else

                                    No customers found.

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
                    {{ $customers->firstItem() ?? 0 }}
                    to
                    {{ $customers->lastItem() ?? 0 }}
                    of
                    {{ $customers->total() }}
                    customers
                </span>

            </div>

        </section>

@endsection