@extends('layouts.app')

@section('title', 'Edit User')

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

            Edit

        </div>


        <div class="page-heading">

            <div>

                <h1>
                    {{ $user->name }}
                </h1>

                <p>
                    Manage this user's access and account status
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

                        <li>
                            {{ $error }}
                        </li>

                    @endforeach

                </ul>

            </div>

        @endif


        <form
            method="POST"
            action="{{ route(
                'users.update',
                $user->id
            ) }}"
        >

            @csrf
            @method('PUT')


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

                    <i data-lucide="save"></i>

                    Save Changes

                </button>

            </div>

        </form>
@endsection