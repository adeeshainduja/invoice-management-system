@extends('layouts.app')

@section('title', 'Create User')

@section('styles')
    <link rel="stylesheet" href="{{ asset('css/users.css') }}">
@endsection

@section('content')

        <div class="breadcrumb">

            <a href="{{ route('dashboard') }}">
                Home
            </a>

            <span>›</span>

            <a href="{{ route('users.index') }}">
                Users
            </a>

            <span>›</span>

            Create

        </div>


        <div class="page-heading">

            <div>

                <h1>Create User</h1>

                <p>
                    Add a new system user and assign permissions
                </p>

            </div>

        </div>


        @if($errors->any())

            <div class="error-message">

                <strong>
                    Please correct the following:
                </strong>

                <ul>

                    @foreach($errors->all() as $error)

                        <li>{{ $error }}</li>

                    @endforeach

                </ul>

            </div>

        @endif


        <form
            method="POST"
            action="{{ route('users.store') }}"
        >

            @csrf


            @include('users._form')


            <div class="form-actions">

                <a
                    href="{{ route('users.index') }}"
                    class="cancel-btn"
                >
                    Cancel
                </a>


                <button
                    type="submit"
                    class="primary-btn"
                >

                    <i data-lucide="user-plus"></i>

                    Create User

                </button>

            </div>

        </form>
@endsection