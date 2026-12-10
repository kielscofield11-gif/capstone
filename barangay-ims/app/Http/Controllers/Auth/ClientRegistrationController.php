<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ClientProfile;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\PasswordPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Public self-registration for resident (client) accounts. The account is
 * created inactive and cannot sign in until a secretary links it to a
 * resident record and activates it.
 */
class ClientRegistrationController extends Controller
{
    public function __construct()
    {
        $this->middleware('throttle:3,1')->only('store');
    }

    public function create(): View
    {
        return view('auth.register-client');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:100',
            'middle_name' => 'nullable|string|max:100',
            'last_name' => 'required|string|max:100',
            'suffix' => 'nullable|string|max:20',
            'gender' => 'required|in:male,female,other',
            'birth_date' => 'required|date|after_or_equal:1900-01-01|before_or_equal:today',
            // Important identity/document fields — required so the secretary
            // can verify the application against a resident record and so
            // official documents (e.g. Barangay Clearance) print complete
            // information instead of blanks.
            'birthplace' => 'required|string|max:255',
            'civil_status' => 'required|in:single,married,widowed,separated',
            'nationality' => 'required|string|max:100',
            'occupation' => 'required|string|max:255',
            'height' => 'required|string|max:20',
            'weight' => 'required|string|max:20',
            'phone' => 'required|string|max:30',
            'purok' => 'required|string|max:255',
            'street_address' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users',
            'password' => ['required', 'string', 'confirmed', PasswordPolicy::rule()],
        ]);

        // Account + profile are one unit: a failed profile insert must not
        // leave an orphan account holding the email, and a duplicate-email
        // race past validation must surface as an email error, not a 500.
        try {
            $user = DB::transaction(function () use ($validated) {
                $user = User::create([
                    'name' => trim($validated['first_name'].' '.$validated['last_name']),
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                    'role' => User::ROLE_CLIENT,
                    'is_active' => false,
                ]);

                ClientProfile::create([
                    'user_id' => $user->id,
                    'first_name' => $validated['first_name'],
                    'middle_name' => $validated['middle_name'] ?? null,
                    'last_name' => $validated['last_name'],
                    'suffix' => $validated['suffix'] ?? null,
                    'gender' => $validated['gender'],
                    'birth_date' => $validated['birth_date'],
                    'birthplace' => $validated['birthplace'],
                    'civil_status' => $validated['civil_status'],
                    'nationality' => $validated['nationality'],
                    'occupation' => $validated['occupation'],
                    'height' => $validated['height'],
                    'weight' => $validated['weight'],
                    'phone' => $validated['phone'],
                    'purok' => $validated['purok'] ?? null,
                    'street_address' => $validated['street_address'] ?? null,
                ]);

                return $user;
            });
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->getCode() === '23000' || str_contains(strtolower($e->getMessage()), 'unique')) {
                return back()->withInput()->withErrors([
                    'email' => 'This email address is already registered.',
                ]);
            }

            throw $e;
        }

        try {
            app(AuditLogger::class)->event('client_registered', $user, "Resident {$user->name} applied for a client account");
        } catch (\Throwable) {
            // Audit must never block registration.
        }

        return redirect()->route('login')
            ->with('success', 'Your application has been submitted. A barangay secretary will review it and activate your account before you can sign in.');
    }
}
