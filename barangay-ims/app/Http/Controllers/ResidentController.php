<?php

namespace App\Http\Controllers;

use App\Models\Household;
use App\Models\Resident;
use App\Models\User;
use App\Notifications\ClientAccountApprovedNotification;
use App\Support\PasswordPolicy;
use App\Traits\LogsAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ResidentController extends Controller
{
    use LogsAudit;
    public function index(Request $request)
    {
        $this->authorize('viewAny', Resident::class);
        $request->validate([
            'search' => 'nullable|string|max:255',
            'purok' => 'nullable|string|max:100',
            'gender' => 'nullable|in:male,female,other',
            'civil_status' => 'nullable|in:single,married,widowed,separated',
            'household_id' => 'nullable|integer',
            'senior' => 'nullable|boolean',
            'pwd' => 'nullable|boolean',
            'voter' => 'nullable|boolean',
        ]);
        $query = Resident::query();

        if ($request->filled('search')) {
            $search = $this->escapeLike($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('middle_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('purok')) {
            $query->where('purok', $request->input('purok'));
        }

        if ($request->filled('gender')) {
            $query->where('gender', $request->input('gender'));
        }

        if ($request->filled('civil_status')) {
            $query->where('civil_status', $request->input('civil_status'));
        }

        if ($request->boolean('senior')) {
            $query->where('is_senior', true);
        }

        if ($request->boolean('pwd')) {
            $query->where('is_pwd', true);
        }

        if ($request->boolean('voter')) {
            $query->where('is_voter', true);
        }

        if ($request->filled('household_id')) {
            $query->where('household_id', $request->input('household_id'));
        }

        $residents = $query->with('household')->latest()->paginate(15)->withQueryString();
        $puroks = Resident::whereNotNull('purok')->distinct()->pluck('purok')->sort();

        return view('residents.index', compact('residents', 'puroks'));
    }

    public function create(Request $request)
    {
        $this->authorize('create', Resident::class);
        $households = Household::where('is_active', true)->select('id', 'household_number', 'purok', 'street_address')->with(['residents:id,household_id,first_name,middle_name,last_name,suffix,is_household_head'])->orderBy('household_number')->get();
        $preselectedHouseholdId = $request->query('household_id');
        return view('residents.create', compact('households', 'preselectedHouseholdId'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Resident::class);
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'last_name' => 'required|string|max:255',
            'suffix' => 'nullable|string|max:50',
            'birth_date' => 'required|date|after_or_equal:1900-01-01|before_or_equal:today',
            'birthplace' => 'nullable|string|max:255',
            'gender' => 'required|in:male,female,other',
            'civil_status' => 'required|in:single,married,widowed,separated',
            'occupation' => 'nullable|string|max:255',
            'nationality' => 'nullable|string|max:100',
            'blood_type' => 'nullable|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'height' => 'nullable|string|max:20',
            'weight' => 'nullable|string|max:20',
            'phone' => 'required|string|max:20|regex:/^[0-9+\-\s()]*$/',
            'email' => ['nullable', 'email', 'max:255', Rule::unique('residents', 'email')->whereNull('deleted_at')],
            'purok' => 'required|string|max:100',
            'street_address' => 'required|string|max:255',
            'is_voter' => 'boolean',
            'is_pwd' => 'boolean',
            'is_senior' => 'boolean',
            'is_4ps' => 'boolean',
            'household_id' => [
                'nullable',
                Rule::requiredIf(fn () => $request->boolean('is_household_head')),
                Rule::exists('households', 'id')->where('is_active', true),
            ],
            'is_household_head' => 'boolean',
        ]);
        $validated = $this->normalizeBooleanFields($request, $validated);
        $validated['nationality'] = $validated['nationality'] ?? 'Filipino';

        $validated['created_by'] = Auth::id();

        try {
            $resident = \Illuminate\Support\Facades\DB::transaction(function () use ($validated) {
                if ($this->householdAlreadyHasHead($validated)) {
                    throw new \App\Exceptions\HouseholdHeadExistsException;
                }

                return Resident::create($validated);
            });
        } catch (\App\Exceptions\HouseholdHeadExistsException) {
            return back()->withInput()->withErrors([
                'is_household_head' => 'This household already has a head. Unassign the current head first.',
            ]);
        }

        $this->auditCreated($resident, "Created resident {$resident->full_name}");

        return redirect()->route('residents.index')->with('success', 'Resident added successfully.');
    }

    public function show(Resident $resident)
    {
        $this->authorize('view', $resident);
        $resident->load(['account', 'household.residents', 'complaints' => function ($q) {
            $q->latest();
        }, 'responses' => function ($q) {
            $q->latest();
        }, 'documentRequests' => function ($q) {
            $q->latest();
        }, 'documentRequests.documentType']);

        return view('residents.show', compact('resident'));
    }

    /**
     * Form for the secretary to create a portal (client) login for this
     * resident. Shown from the resident record so the resident is already
     * verified — unlike the public self-registration flow, the account is
     * linked and active immediately.
     */
    public function createAccount(Resident $resident)
    {
        $this->authorize('createAccount', $resident);

        return view('residents.account-create', compact('resident'));
    }

    public function storeAccount(Request $request, Resident $resident)
    {
        $this->authorize('createAccount', $resident);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'confirmed', PasswordPolicy::rule()],
        ]);

        // users.resident_id is unique, but check first so a double submit
        // gets a friendly message instead of a database error.
        if (User::where('resident_id', $resident->id)->exists()) {
            return back()->with('error', 'This resident already has a portal account.');
        }

        try {
            $user = DB::transaction(function () use ($validated, $resident) {
                return User::create([
                    'name' => trim($resident->first_name.' '.$resident->last_name),
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                    'role' => User::ROLE_CLIENT,
                    'is_active' => true,
                    'resident_id' => $resident->id,
                ]);
            });
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->getCode() === '23000' || str_contains(strtolower($e->getMessage()), 'unique')) {
                return back()->withInput()->withErrors([
                    'email' => 'This email address is already registered, or this resident already has an account.',
                ]);
            }

            throw $e;
        }

        $this->auditCreated($user, "Created resident portal account {$user->email} for {$resident->full_name}");

        try {
            $user->notify(new ClientAccountApprovedNotification());
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('residents.show', $resident)
            ->with('success', "Portal account created for {$resident->full_name}. They can now sign in with {$user->email}.");
    }

    public function edit(Resident $resident)
    {
        $this->authorize('update', $resident);
        $households = Household::where('is_active', true)
            ->when($resident->household_id, fn ($query) => $query->orWhere('id', $resident->household_id))
            ->select('id', 'household_number', 'purok', 'street_address', 'is_active')
            ->with(['residents:id,household_id,first_name,middle_name,last_name,suffix,is_household_head'])
            ->orderBy('household_number')
            ->get();
        return view('residents.edit', compact('resident', 'households'));
    }

    public function update(Request $request, Resident $resident)
    {
        $this->authorize('update', $resident);
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'last_name' => 'required|string|max:255',
            'suffix' => 'nullable|string|max:50',
            'birth_date' => 'required|date|after_or_equal:1900-01-01|before_or_equal:today',
            'birthplace' => 'nullable|string|max:255',
            'gender' => 'required|in:male,female,other',
            'civil_status' => 'required|in:single,married,widowed,separated',
            'occupation' => 'nullable|string|max:255',
            'nationality' => 'nullable|string|max:100',
            'blood_type' => 'nullable|in:A+,A-,B+,B-,AB+,AB-,O+,O-',
            'height' => 'nullable|string|max:20',
            'weight' => 'nullable|string|max:20',
            'phone' => 'required|string|max:20|regex:/^[0-9+\-\s()]*$/',
            'email' => ['nullable', 'email', 'max:255', Rule::unique('residents', 'email')->ignore($resident->id)->whereNull('deleted_at')],
            'purok' => 'required|string|max:100',
            'street_address' => 'required|string|max:255',
            'is_voter' => 'boolean',
            'is_pwd' => 'boolean',
            'is_senior' => 'boolean',
            'is_4ps' => 'boolean',
            'household_id' => [
                'nullable',
                Rule::requiredIf(fn () => $request->boolean('is_household_head')),
                Rule::exists('households', 'id')->where(function ($query) use ($resident) {
                    $query->where('is_active', true)->orWhere('id', $resident->household_id);
                }),
            ],
            'is_household_head' => 'boolean',
        ]);
        $validated = $this->normalizeBooleanFields($request, $validated);
        if (! isset($validated['nationality']) || $validated['nationality'] === null || $validated['nationality'] === '') {
            unset($validated['nationality']);
            if ($resident->nationality === null || $resident->nationality === '') {
                $validated['nationality'] = 'Filipino';
            }
        }

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $resident) {
                if ($this->householdAlreadyHasHead($validated, $resident->id)) {
                    throw new \App\Exceptions\HouseholdHeadExistsException;
                }

                $before = $this->auditSnapshot($resident);
                $resident->update($validated);

                $this->auditUpdated($resident, $before, "Updated resident {$resident->full_name}");
            });
        } catch (\App\Exceptions\HouseholdHeadExistsException) {
            return back()->withInput()->withErrors([
                'is_household_head' => 'This household already has a head. Unassign the current head first.',
            ]);
        }

        return redirect()->route('residents.index')->with('success', 'Resident updated successfully.');
    }

    public function destroy(Resident $resident)
    {
        $this->authorize('delete', $resident);

        if (User::where('resident_id', $resident->id)->exists()) {
            return back()->with('error', 'Cannot delete a resident linked to a user account. Deactivate and unlink the account first.');
        }

        if ($resident->complaints()->exists() || $resident->responses()->exists() || $resident->documentRequests()->exists()) {
            return back()->with('error', 'Cannot delete resident with blotter or document history. Deactivate or archive instead.');
        }

        $name = $resident->full_name;
        $before = $this->auditSnapshot($resident);
        try {
            $resident->delete();
        } catch (\Illuminate\Database\QueryException) {
            return back()->with('error', 'Cannot delete resident with existing records. Remove linked records first.');
        }

        $this->auditDeleted($resident, $before, "Soft-deleted resident {$name}");

        return redirect()->route('residents.index')->with('success', 'Resident deleted successfully.');
    }

    private function householdAlreadyHasHead(array $validated, ?int $exceptId = null): bool
    {
        if (!($validated['is_household_head'] ?? false) || empty($validated['household_id'])) {
            return false;
        }

        // Lock the household row to prevent concurrent head assignments
        $household = Household::whereKey($validated['household_id'])
            ->lockForUpdate()
            ->first();

        if (! $household) {
            return false;
        }

        // A resident who is already the head of a *different* household cannot be
        // assigned as head of another household — that would leave the old
        // household headless and put one resident in charge of two households.
        if ($exceptId) {
            $alreadyHeadElsewhere = Resident::where('id', $exceptId)
                ->where('household_id', '!=', $validated['household_id'])
                ->where('is_household_head', true)
                ->exists();

            if ($alreadyHeadElsewhere) {
                return true;
            }
        }

        return Resident::where('household_id', $validated['household_id'])
            ->where('is_household_head', true)
            ->when($exceptId, fn ($query) => $query->where('id', '<>', $exceptId))
            ->exists();
    }

    private function normalizeBooleanFields(Request $request, array $validated): array
    {
        foreach (['is_voter', 'is_pwd', 'is_senior', 'is_4ps', 'is_household_head'] as $field) {
            $validated[$field] = $request->boolean($field);
        }

        return $validated;
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
