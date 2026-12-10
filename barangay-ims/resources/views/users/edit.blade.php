@extends('layouts.app')
@section('title', 'Edit User')
@section('header', 'Edit User')

@section('content')
<div class="max-w-lg mx-auto space-y-6">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
        <form method="POST" action="{{ route('users.update', $user) }}" class="p-6 md:p-8 space-y-5">
            @csrf @method('PUT')
            <x-input-field name="name" label="Name" :required="true" value="{{ old('name', $user->name) }}" />
            <x-input-field name="email" label="Email" type="email" :required="true" value="{{ old('email', $user->email) }}" />
            <x-input-field name="password" label="New Password" type="password" placeholder="Leave blank to keep current" />
            <p class="text-xs text-gray-500 -mt-3">If changed: at least 10 characters with upper and lower case letters, a number, and a symbol.</p>
            <x-input-field name="password_confirmation" label="Confirm Password" type="password" />
            <x-input-field name="role" label="Role" type="select" :required="true" value="{{ old('role', $user->role) }}" :options="['secretary' => 'Secretary', 'captain' => 'Barangay Captain', 'client' => 'Client (Resident)']" />
            @if($user->isClient() && ! $user->resident_id)
                <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
                    This client account is <strong>not linked to a resident record</strong> yet. It cannot be activated with the toggle above until a resident is linked below — or use <strong>Verify application &amp; activate account</strong> below to do both in one step.
                </div>
            @endif
            <div class="flex items-center gap-3">
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $user->is_active) ? 'checked' : '' }} class="sr-only peer">
                    <div class="w-9 h-5 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-brand-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-500"></div>
                </label>
                <span class="text-sm font-medium text-gray-700">Active</span>
            </div>
            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 pt-4 border-t border-gray-100 [&>*]:w-full sm:[&>*]:w-auto [&>*]:min-h-11">
                <a href="{{ route('users.index') }}" class="px-5 py-2.5 text-sm font-medium text-gray-700 hover:text-gray-900 rounded-lg border border-gray-300 hover:bg-gray-50 transition-colors">Cancel</a>
                <button type="submit" class="px-5 py-2.5 text-sm font-medium bg-brand-800 text-white rounded-lg hover:bg-brand-900 focus:ring-4 focus:ring-brand-200 transition-all">Update User</button>
            </div>
        </form>
    </div>

    @if($user->isClient())
        @php($profile = $user->clientProfile)
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 md:p-8">
            <h2 class="text-base font-semibold text-gray-900">Resident link</h2>
            <p class="text-xs text-gray-500 mt-1">Clients can only see their own document requests after being linked to a resident record.</p>

            @if($profile)
                <div class="mt-4 rounded-lg bg-gray-50 border border-gray-100 p-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 mb-2">Application details</p>
                    <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
                        <div><dt class="text-xs text-gray-500">Full name</dt><dd class="font-medium text-gray-900">{{ $profile->full_name }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Birth date</dt><dd class="font-medium text-gray-900">{{ $profile->birth_date?->format('M d, Y') }} ({{ $profile->birth_date?->age }} y/o)</dd></div>
                        <div><dt class="text-xs text-gray-500">Gender</dt><dd class="font-medium text-gray-900 capitalize">{{ $profile->gender }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Civil status</dt><dd class="font-medium text-gray-900 capitalize">{{ $profile->civil_status }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Birthplace</dt><dd class="font-medium text-gray-900">{{ $profile->birthplace ?? '—' }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Nationality</dt><dd class="font-medium text-gray-900">{{ $profile->nationality ?? '—' }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Occupation</dt><dd class="font-medium text-gray-900">{{ $profile->occupation ?? '—' }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Height / Weight</dt><dd class="font-medium text-gray-900">{{ collect([$profile->height, $profile->weight])->filter()->implode(' · ') ?: '—' }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Phone</dt><dd class="font-medium text-gray-900">{{ $profile->phone ?? '—' }}</dd></div>
                        <div><dt class="text-xs text-gray-500">Purok</dt><dd class="font-medium text-gray-900">{{ $profile->purok ?? '—' }}</dd></div>
                        @if($profile->street_address)
                            <div class="col-span-2"><dt class="text-xs text-gray-500">Address</dt><dd class="font-medium text-gray-900">{{ $profile->street_address }}</dd></div>
                        @endif
                    </dl>
                </div>
            @else
                <p class="mt-4 text-sm text-gray-500">No application details on file for this account.</p>
            @endif

            <div class="mt-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 mb-2">Linked resident record</p>
                @if($user->resident)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-emerald-900 break-anywhere">{{ $user->resident->full_name }}</p>
                            <a href="{{ route('residents.show', $user->resident) }}" class="text-xs text-emerald-700 hover:underline">View resident record →</a>
                        </div>
                        @if(! $user->is_active)
                            <div class="flex flex-col items-end gap-1.5">
                                <form method="POST" action="{{ route('users.verify-activate', $user) }}" onsubmit="return confirm('Activate this client account? The resident can then sign in to the portal.');">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 text-xs font-medium text-white bg-emerald-600 rounded-lg hover:bg-emerald-700">Activate account</button>
                                </form>
                                <form method="POST" action="{{ route('users.unlink-resident', $user) }}" onsubmit="return confirm('Unlink the resident record from this account?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-red-600 hover:underline">Unlink</button>
                                </form>
                            </div>
                        @endif
                    </div>
                @else
                    @if($profile && ! $user->is_active)
                        <form method="POST" action="{{ route('users.verify-activate', $user) }}" class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3" onsubmit="return confirm('Create the resident record from this application, link it to the account, and activate it? The resident can then sign in.');">
                            @csrf
                            <button type="submit" class="w-full px-4 py-2.5 text-sm font-medium text-white bg-emerald-600 rounded-lg hover:bg-emerald-700">Verify application &amp; activate account</button>
                            <p class="mt-2 text-xs text-emerald-800">One step: creates the resident record from the application above, links it, and activates the account so the resident can sign in.</p>
                        </form>
                    @endif
                    <div id="resident-link-widget" class="space-y-3{{ $profile && ! $user->is_active ? ' mt-4' : '' }}">
                        <div class="relative">
                            <label for="resident-search" class="sr-only">Search resident</label>
                            <input type="text" id="resident-search" autocomplete="off" placeholder="Search residents by first or last name…" class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500">
                            <ul id="resident-results" class="absolute z-20 mt-1 w-full bg-white border border-gray-200 rounded-lg shadow-lg max-h-56 overflow-y-auto hidden"></ul>
                        </div>
                        <form method="POST" action="{{ route('users.link-resident', $user) }}" class="flex flex-wrap items-center gap-2">
                            @csrf @method('PATCH')
                            <input type="hidden" name="resident_id" id="resident-id" value="">
                            <button type="submit" id="link-resident-btn" disabled class="px-4 py-2.5 text-sm font-medium bg-brand-800 text-white rounded-lg hover:bg-brand-900 disabled:opacity-40 disabled:cursor-not-allowed">Link selected resident</button>
                        </form>
                        @if($profile)
                            <div class="flex items-center gap-3 text-xs text-gray-400"><span class="h-px flex-1 bg-gray-200"></span>or<span class="h-px flex-1 bg-gray-200"></span></div>
                            <form method="POST" action="{{ route('users.resident-from-application', $user) }}" onsubmit="return confirm('Create a new resident record from this application and link it to the account?');">
                                @csrf
                                <button type="submit" class="px-4 py-2.5 text-sm font-medium text-brand-800 border border-brand-300 rounded-lg hover:bg-brand-50">Create resident record from application</button>
                            </form>
                        @endif
                    </div>

                    @push('scripts')
                    <script>
                        (function () {
                            var searchInput = document.getElementById('resident-search');
                            var results = document.getElementById('resident-results');
                            var hiddenId = document.getElementById('resident-id');
                            var linkBtn = document.getElementById('link-resident-btn');
                            var timer = null;

                            if (!searchInput) return;

                            function render(items) {
                                results.innerHTML = '';
                                if (!items.length) {
                                    var li = document.createElement('li');
                                    li.className = 'px-4 py-2 text-sm text-gray-500';
                                    li.textContent = 'No matching residents';
                                    results.appendChild(li);
                                    results.classList.remove('hidden');
                                    return;
                                }
                                items.forEach(function (item) {
                                    var li = document.createElement('li');
                                    var btn = document.createElement('button');
                                    btn.type = 'button';
                                    btn.className = 'w-full text-left px-4 py-2 text-sm hover:bg-gray-50';
                                    btn.textContent = item.label;
                                    btn.addEventListener('click', function () {
                                        hiddenId.value = item.id;
                                        searchInput.value = item.label;
                                        linkBtn.disabled = false;
                                        results.classList.add('hidden');
                                    });
                                    li.appendChild(btn);
                                    results.appendChild(li);
                                });
                                results.classList.remove('hidden');
                            }

                            searchInput.addEventListener('input', function () {
                                hiddenId.value = '';
                                linkBtn.disabled = true;
                                clearTimeout(timer);
                                var q = searchInput.value.trim();
                                if (q.length < 2) { results.classList.add('hidden'); return; }
                                timer = setTimeout(function () {
                                    fetch(@json(route('users.residents.search')) + '?q=' + encodeURIComponent(q), {
                                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                                    })
                                        .then(function (r) { return r.json(); })
                                        .then(render)
                                        .catch(function () { results.classList.add('hidden'); });
                                }, 250);
                            });

                            document.addEventListener('click', function (e) {
                                if (!results.contains(e.target) && e.target !== searchInput) {
                                    results.classList.add('hidden');
                                }
                            });
                        })();
                    </script>
                    @endpush
                @endif
            </div>
        </div>
    @endif
</div>
@endsection
