<?php

namespace App\Http\Controllers;

use App\Models\ClientProfile;
use App\Models\Resident;
use App\Models\User;
use App\Notifications\ClientAccountApprovedNotification;
use App\Traits\LogsAudit;
use Illuminate\Http\Request;
use App\Support\PasswordPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    use LogsAudit;
    public function index(Request $request)
    {
        $this->authorize('viewAny', User::class);
        $request->validate([
            'role' => 'nullable|in:secretary,captain,client',
            'is_active' => 'nullable|in:0,1',
        ]);

        $query = User::latest();

        if ($request->filled('role')) {
            $query->where('role', $request->string('role'));
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $users = $query->paginate(10)->withQueryString();
        $pendingClients = User::where('role', User::ROLE_CLIENT)->where('is_active', false)->count();
        $roles = ['secretary' => 'Secretary', 'captain' => 'Barangay Captain', 'client' => 'Client (Resident)'];

        return view('users.index', compact('users', 'pendingClients', 'roles'));
    }

    public function edit(User $user)
    {
        $this->authorize('update', $user);
        $user->load(['clientProfile', 'resident']);
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $this->authorize('update', $user);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in([...User::ROLES, User::ROLE_CLIENT])],
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', $user->is_active);

        // A client account must be tied to a resident record before it can
        // sign in, otherwise it could see another resident's requests.
        if ($validated['role'] === User::ROLE_CLIENT && $validated['is_active'] && ! $user->resident_id) {
            return back()->with('error', 'Link a resident record to this client account before activating it.');
        }

        if ($user->id === $request->user()->id && !$validated['is_active']) {
            return back()->with('error', 'You cannot deactivate your own account while signed in.');
        }

        $wasActive = $user->is_active;

        if ($user->id === $request->user()->id && $validated['role'] !== $user->role) {
            return back()->with('error', 'You cannot change your own role. Ask another secretary to do it.');
        }

        if ($request->filled('password')) {
            $request->validate(['password' => ['string', 'confirmed', PasswordPolicy::rule()]]);
            $validated['password'] = $request->password;
        }

        // The secretary is the senior role: the last one must stay active and
        // keep it, otherwise nobody can manage accounts or audit logs.
        $result = DB::transaction(function () use ($user, $validated) {
            if ($user->role === User::ROLE_SECRETARY
                && User::where('role', User::ROLE_SECRETARY)->lockForUpdate()->count() <= 1
                && ($validated['role'] !== User::ROLE_SECRETARY || ! $validated['is_active'])) {
                return false;
            }

            $before = $this->auditSnapshot($user);
            $user->update($validated);

            $changes = $user->getChanges();
            $action = match (true) {
                array_key_exists('role', $changes) => 'role_changed',
                array_key_exists('is_active', $changes) => $user->is_active ? 'activated' : 'deactivated',
                array_key_exists('password', $changes) => 'password_changed',
                default => 'updated',
            };
            $this->auditUpdated($user, $before, "Updated user account {$user->name}", $action);

            return true;
        });

        if (! $result) {
            return back()->with('error', 'The last secretary must remain active and keep the Secretary role.');
        }

        if (! $wasActive && $user->is_active && $user->isClient()) {
            try {
                $user->notify(new ClientAccountApprovedNotification());
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()->route('users.index')->with('success', 'User account updated successfully.');
    }

    public function destroy(User $user)
    {
        $this->authorize('delete', $user);
        if ($user->id === request()->user()->id) {
            return back()->with('error', 'You cannot delete your own account while signed in.');
        }

        $deleted = DB::transaction(function () use ($user) {
            if ($user->role === User::ROLE_SECRETARY
                && User::where('role', User::ROLE_SECRETARY)->lockForUpdate()->count() <= 1) {
                return false;
            }

            $name = $user->name;
            $before = $this->auditSnapshot($user);
            $user->delete();

            $this->auditDeleted($user, $before, "Deleted user account {$name}");

            return true;
        });

        if (! $deleted) {
            return back()->with('error', 'Cannot delete the last secretary account.');
        }

        return redirect()->route('users.index')->with('success', 'User account deleted successfully.');
    }

    /**
     * JSON search of residents not yet linked to a client account.
     * Used by the resident-link picker on the client edit screen.
     */
    public function searchResidents(Request $request)
    {
        $this->authorize('viewAny', User::class);

        $validated = $request->validate(['q' => 'nullable|string|max:100']);
        $q = trim((string) ($validated['q'] ?? ''));

        $linkedIds = User::whereNotNull('resident_id')->pluck('resident_id');

        $residents = Resident::query()
            ->whereNotIn('id', $linkedIds)
            ->when($q !== '', function ($query) use ($q) {
                $tokens = array_filter(preg_split('/\s+/', $q));
                foreach ($tokens as $token) {
                    $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $token);
                    $query->where(function ($inner) use ($escaped) {
                        $inner->where('first_name', 'like', "%{$escaped}%")
                            ->orWhere('last_name', 'like', "%{$escaped}%")
                            ->orWhere('middle_name', 'like', "%{$escaped}%");
                    });
                }
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(10)
            ->get(['id', 'first_name', 'middle_name', 'last_name', 'suffix', 'birth_date', 'purok']);

        return response()->json($residents->map(fn (Resident $resident) => [
            'id' => $resident->id,
            'label' => $resident->full_name . ' — b. ' . ($resident->birth_date?->format('Y') ?? 'unknown') . ($resident->purok ? ' · ' . $resident->purok : ''),
        ]));
    }

    public function linkResident(Request $request, User $user)
    {
        $this->authorize('update', $user);

        if (! $user->isClient()) {
            return back()->with('error', 'Only client accounts can be linked to a resident record.');
        }

        $validated = $request->validate([
            'resident_id' => ['required', Rule::exists('residents', 'id')->whereNull('deleted_at')],
        ]);

        $alreadyLinked = User::where('resident_id', $validated['resident_id'])
            ->where('id', '!=', $user->id)
            ->exists();

        if ($alreadyLinked) {
            return back()->with('error', 'That resident is already linked to another account.');
        }

        $before = $this->auditSnapshot($user);

        try {
            $user->update(['resident_id' => $validated['resident_id']]);
        } catch (\Illuminate\Database\QueryException $e) {
            // Concurrent link of the same resident to another account: the
            // unique constraint on resident_id is the backstop for the
            // check above, so report it the same friendly way.
            if ($e->getCode() === '23000' || str_contains(strtolower($e->getMessage()), 'unique')) {
                return back()->with('error', 'That resident is already linked to another account.');
            }

            throw $e;
        }

        $resident = Resident::find($validated['resident_id']);
        $this->auditUpdated($user, $before, "Linked client account {$user->email} to resident {$resident?->full_name}", 'resident_linked');

        return back()->with('success', 'Resident record linked to the account.');
    }

    public function unlinkResident(Request $request, User $user)
    {
        $this->authorize('update', $user);

        if (! $user->isClient()) {
            return back()->with('error', 'Only client accounts can be unlinked.');
        }

        if ($user->is_active) {
            return back()->with('error', 'Deactivate the account before unlinking its resident record.');
        }

        $before = $this->auditSnapshot($user);
        $user->update(['resident_id' => null]);
        $this->auditUpdated($user, $before, "Unlinked resident record from client account {$user->email}", 'resident_unlinked');

        return back()->with('success', 'Resident record unlinked.');
    }

    /**
     * One-step verification for the secretary: if the client has no linked
     * resident record yet, create one from their application and link it,
     * then activate the account so they can sign in. This replaces the
     * confusing two-form sequence (create/link below, then toggle Active
     * above) that made activation look broken when the link step was missed.
     */
    public function verifyAndActivate(Request $request, User $user)
    {
        $this->authorize('update', $user);

        if (! $user->isClient()) {
            return back()->with('error', 'Only client accounts can be verified and activated here.');
        }

        if ($user->is_active) {
            return back()->with('error', 'This client account is already active.');
        }

        $result = DB::transaction(function () use ($user, $request) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($locked->is_active) {
                return 'already_active';
            }

            $before = $this->auditSnapshot($locked);
            $createdResident = false;

            if (! $locked->resident_id) {
                $profile = $locked->clientProfile()->first();

                if (! $profile) {
                    return 'no_profile';
                }

                $resident = $this->createResidentFromProfile($locked, $profile, $request->user()->id);
                $locked->update(['resident_id' => $resident->id]);
                $createdResident = true;
            }

            $locked->update(['is_active' => true]);
            $this->auditUpdated($locked, $before, "Verified and activated client account {$locked->email}", 'activated');

            return $createdResident ? 'created_and_activated' : 'activated';
        });

        if ($result === 'no_profile') {
            return back()->with('error', 'No application on file for this account. Link an existing resident record before activating it.');
        }

        if ($result === 'already_active') {
            return back()->with('error', 'This client account is already active.');
        }

        try {
            $user->fresh()->notify(new ClientAccountApprovedNotification());
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('success', $result === 'created_and_activated'
            ? 'Resident record created from the application, linked, and account activated.'
            : 'Client account activated.');
    }

    private function createResidentFromProfile(User $user, ClientProfile $profile, int $actorId): Resident
    {
        $resident = Resident::create([
            'first_name' => $profile->first_name,
            'middle_name' => $profile->middle_name,
            'last_name' => $profile->last_name,
            'suffix' => $profile->suffix,
            'gender' => $profile->gender,
            'birth_date' => $profile->birth_date,
            // Required application fields carry through so the created
            // resident record is complete (null-safe for applications
            // submitted before these fields were required).
            'birthplace' => $profile->birthplace,
            'civil_status' => $profile->civil_status,
            'nationality' => $profile->nationality,
            'occupation' => $profile->occupation,
            'height' => $profile->height,
            'weight' => $profile->weight,
            'phone' => $profile->phone,
            'purok' => $profile->purok,
            'street_address' => $profile->street_address,
            'created_by' => $actorId,
        ]);

        $this->auditCreated($resident, "Created resident record {$resident->full_name} from client application {$user->email}");

        return $resident;
    }

    /**
     * Create a resident record from the client's application and link it to
     * their account. Used when no existing resident record matches.
     */
    public function createResidentFromApplication(Request $request, User $user)
    {
        $this->authorize('update', $user);

        if (! $user->isClient()) {
            return back()->with('error', 'Only client accounts carry an application.');
        }

        if ($user->resident_id) {
            return back()->with('error', 'This account is already linked to a resident record.');
        }

        /** @var ClientProfile|null $profile */
        $profile = $user->clientProfile()->first();

        if (! $profile) {
            return back()->with('error', 'No application on file for this account. Link an existing resident instead.');
        }

        // Lock the user row and re-check inside the transaction: two parallel
        // submissions must not both create a resident from the same profile.
        $result = DB::transaction(function () use ($user, $request) {
            $locked = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($locked->resident_id) {
                return false;
            }

            $profile = $locked->clientProfile()->first();

            if (! $profile) {
                return null;
            }

            $resident = $this->createResidentFromProfile($locked, $profile, $request->user()->id);

            $locked->update(['resident_id' => $resident->id]);

            return $resident;
        });

        if ($result === false) {
            return back()->with('error', 'This account is already linked to a resident record.');
        }

        if ($result === null) {
            return back()->with('error', 'No application on file for this account. Link an existing resident instead.');
        }

        return back()->with('success', 'Resident record created from the application and linked to the account.');
    }
}
