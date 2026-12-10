@extends('layouts.app')

@section('title', 'Create Resident Account')
@section('header', 'Create Resident Account')

@section('content')
<div class="max-w-lg mx-auto">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 md:p-8">
        <p class="text-sm text-gray-600">
            Create a portal login for
            <strong class="text-gray-900">{{ $resident->full_name }}</strong>.
            The account will be linked to this resident record and active
            immediately, so they can sign in and request documents online.
        </p>

        @if($errors->any())
            <div class="mt-5 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-xl" role="alert">
                <p class="text-sm font-medium">Account creation failed</p>
                <ul class="text-sm mt-1 list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('residents.account.store', $resident) }}" class="mt-6 space-y-5" novalidate>
            @csrf

            <x-input-field name="email" label="Email" type="email" :required="true" placeholder="you@example.com" value="{{ old('email', $resident->email) }}" autocomplete="email" />

            <x-input-field name="password" label="Password" type="password" :required="true" placeholder="Enter a password" autocomplete="new-password" />
            <p class="text-xs text-gray-500 -mt-3">Use at least 10 characters with upper and lower case letters, a number, and a symbol.</p>

            <x-input-field name="password_confirmation" label="Confirm Password" type="password" :required="true" placeholder="Repeat password" autocomplete="new-password" />

            <p class="text-xs text-gray-500">Give these credentials to the resident privately. They will use this email and password to sign in at the resident portal.</p>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 pt-4 border-t border-gray-100 [&>*]:w-full sm:[&>*]:w-auto [&>*]:min-h-11">
                <a href="{{ route('residents.show', $resident) }}" class="px-5 py-2.5 text-sm font-medium text-gray-700 hover:text-gray-900 rounded-lg border border-gray-300 hover:bg-gray-50 transition-colors">Cancel</a>
                <button type="submit" data-loading-text="Creating..." class="px-5 py-2.5 text-sm font-medium bg-brand-800 text-white rounded-lg hover:bg-brand-900 focus:ring-4 focus:ring-brand-200 transition-all">Create Account</button>
            </div>
        </form>
    </div>
</div>
@endsection
