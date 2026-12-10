@extends('layouts.app')

@section('title', 'Resident Registration')

@push('styles')
<style>
    .login-bg {
        background-image: url('/images/barangay.png');
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
    }
</style>
@endpush

@section('content')
<div class="min-h-screen flex items-center justify-center login-bg relative p-4 py-8">
    <div class="absolute inset-0 bg-gradient-to-br from-black/60 via-black/50 to-brand-900/60"></div>
    <div class="w-full max-w-2xl relative animate-fade-in">
        <div class="bg-white rounded-2xl shadow-2xl p-5 sm:p-8 animate-slide-up">
            <div class="text-center mb-6">
                <img src="/images/logo.png" alt="Barangay Logo" class="w-16 h-16 mx-auto mb-3 object-contain">
                <h1 class="text-xl font-bold text-gray-900">Resident Registration</h1>
                <p class="text-sm text-gray-500 mt-1">Create your resident account to request barangay documents online. Your identity will be verified at the barangay hall before your account is activated.</p>
            </div>
            @if(session('error'))
                <div class="mb-5 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-xl flex items-start gap-3" role="alert">
                    <svg class="w-5 h-5 text-red-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <p class="text-sm font-medium">{{ session('error') }}</p>
                </div>
            @endif
            @if($errors->any())
                <div class="mb-5 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-xl" role="alert">
                    <p class="text-sm font-medium">Registration failed</p>
                    <ul class="text-sm mt-1 list-disc list-inside">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('portal.register.store') }}" novalidate>
                @csrf

                <fieldset class="border border-gray-200 rounded-xl p-4 sm:p-5 mb-5">
                    <legend class="text-xs font-semibold uppercase tracking-wider text-gray-500 px-2">Personal Information</legend>
                    <p class="text-xs text-gray-500 mb-4">Enter your name exactly as it appears in your barangay records. Fields marked <span class="text-red-500">*</span> are required.</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-input-field name="first_name" label="First Name" type="text" :required="true" placeholder="Juan" value="{{ old('first_name') }}" autocomplete="given-name" />
                        <x-input-field name="middle_name" label="Middle Name" type="text" placeholder="Santos" value="{{ old('middle_name') }}" autocomplete="additional-name" />
                        <x-input-field name="last_name" label="Last Name" type="text" :required="true" placeholder="Dela Cruz" value="{{ old('last_name') }}" autocomplete="family-name" />
                        <x-input-field name="suffix" label="Suffix" type="text" placeholder="Jr., Sr., III (optional)" value="{{ old('suffix') }}" />
                        <x-input-field name="gender" label="Gender" type="select" :required="true" :options="['male' => 'Male', 'female' => 'Female', 'other' => 'Other']" value="{{ old('gender') }}" />
                        <x-input-field name="birth_date" label="Birth Date" type="date" :required="true" value="{{ old('birth_date') }}" autocomplete="bday" />
                        <x-input-field name="birthplace" label="Birthplace" type="text" :required="true" placeholder="City/Municipality, Province" value="{{ old('birthplace') }}" />
                        <x-input-field name="civil_status" label="Civil Status" type="select" :required="true" :options="['single' => 'Single', 'married' => 'Married', 'widowed' => 'Widowed', 'separated' => 'Separated']" value="{{ old('civil_status', 'single') }}" />
                        <x-input-field name="nationality" label="Nationality" type="text" :required="true" value="{{ old('nationality', 'Filipino') }}" />
                        <x-input-field name="occupation" label="Occupation" type="text" :required="true" placeholder="e.g. Teacher, Student, Unemployed" value="{{ old('occupation') }}" />
                        <x-input-field name="height" label="Height" type="text" :required="true" placeholder="e.g. 168 cm" value="{{ old('height') }}" />
                        <x-input-field name="weight" label="Weight" type="text" :required="true" placeholder="e.g. 62 kg" value="{{ old('weight') }}" />
                        <x-input-field name="phone" label="Phone" type="tel" :required="true" placeholder="09XX XXX XXXX" value="{{ old('phone') }}" autocomplete="tel" />
                        <x-input-field name="purok" label="Purok" type="text" :required="true" placeholder="e.g. Purok 1" value="{{ old('purok') }}" />
                        <x-input-field name="street_address" label="Street Address" type="text" :required="true" placeholder="House no. / Street" value="{{ old('street_address') }}" autocomplete="street-address" />
                    </div>
                </fieldset>

                <fieldset class="border border-gray-200 rounded-xl p-4 sm:p-5 mb-5">
                    <legend class="text-xs font-semibold uppercase tracking-wider text-gray-500 px-2">Account Credentials</legend>
                    <div class="space-y-4 mt-1">
                        <x-input-field name="email" label="Email" type="email" :required="true" placeholder="you@example.com" value="{{ old('email') }}" autocomplete="email" />
                        <x-input-field name="password" label="Password" type="password" :required="true" placeholder="Enter a password" autocomplete="new-password" />
                        <p class="text-xs text-gray-500 -mt-2">Use at least 10 characters with upper and lower case letters, a number, and a symbol.</p>
                        <x-input-field name="password_confirmation" label="Confirm Password" type="password" :required="true" placeholder="Repeat password" autocomplete="new-password" />
                    </div>
                </fieldset>

                <button type="submit" data-loading-text="Creating..." class="w-full bg-brand-800 text-white py-2.5 rounded-xl font-medium hover:bg-brand-900 focus:ring-4 focus:ring-brand-200 transition-all duration-150">
                    Create Account
                </button>

                <p class="mt-4 text-xs text-center text-gray-500">Your account stays inactive until the barangay verifies your identity. You will not be able to sign in until then.</p>

                <div class="mt-3 text-center">
                    <span class="text-sm text-gray-500">Already have an account?</span>
                    <a href="{{ route('login') }}" class="text-sm text-brand-600 hover:text-brand-800 font-medium ml-1">Sign in</a>
                </div>
            </form>
        </div>

        <p class="text-center mt-6 text-sm text-brand-300 animate-fade-in">
            &copy; {{ date('Y') }} Barangay Concepcion Information Management System
        </p>
    </div>
</div>
@endsection
