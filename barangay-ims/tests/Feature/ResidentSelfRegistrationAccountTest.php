<?php

namespace Tests\Feature;

use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Residents create their own user (client) accounts via self-registration.
 * The secretary (and any staff) must never create a client account for a
 * resident — the secretary only reviews, links, and activates accounts
 * that residents registered themselves.
 */
class ResidentSelfRegistrationAccountTest extends TestCase
{
    use RefreshDatabase;

    private function staff(string $role): User
    {
        return User::create([
            'name' => ucfirst($role).' User',
            'email' => $role.uniqid().'@example.com',
            'password' => bcrypt('Password123!'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function resident(array $overrides = []): Resident
    {
        return Resident::create(array_merge([
            'first_name' => 'Juan',
            'middle_name' => 'Santos',
            'last_name' => 'Dela Cruz',
            'birth_date' => '1990-01-01',
            'gender' => 'male',
            'civil_status' => 'single',
            'phone' => '09171234567',
            'email' => 'juan@example.com',
            'purok' => 'Purok 1',
            'street_address' => '123 Mabini St',
        ], $overrides));
    }

    private function registrationPayload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Juan',
            'middle_name' => 'Santos',
            'last_name' => 'Dela Cruz',
            'gender' => 'male',
            'birth_date' => '1990-01-01',
            'birthplace' => 'Vigan City, Ilocos Sur',
            'civil_status' => 'single',
            'nationality' => 'Filipino',
            'occupation' => 'Teacher',
            'height' => '168 cm',
            'weight' => '62 kg',
            'phone' => '09171234567',
            'purok' => 'Purok 1',
            'street_address' => '123 Mabini St',
            'email' => 'juan.self@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ], $overrides);
    }

    public function test_secretary_sees_no_create_account_action_for_resident_without_account(): void
    {
        $resident = $this->resident();

        $this->actingAs($this->staff('secretary'))
            ->get(route('residents.show', $resident))
            ->assertOk()
            ->assertSee('No portal account yet.')
            ->assertSee('Residents create their own accounts through self-registration')
            ->assertDontSee('Create Portal Account')
            ->assertDontSee(route('portal.register'));
    }

    public function test_staff_cannot_create_a_client_account_via_the_removed_resident_account_routes(): void
    {
        $resident = $this->resident();

        // The named routes are gone entirely...
        $this->assertFalse(Route::has('residents.account.create'));
        $this->assertFalse(Route::has('residents.account.store'));

        // ...so neither secretary nor captain (nor a client/guest) can use
        // the old endpoints to mint an account for this resident.
        $payload = [
            'email' => 'juan.portal@example.com',
            'password' => 'ValidPass1!',
            'password_confirmation' => 'ValidPass1!',
        ];

        foreach (['secretary', 'captain'] as $role) {
            $this->actingAs($this->staff($role))
                ->get("/residents/{$resident->id}/account/create")
                ->assertNotFound();

            $this->actingAs($this->staff($role))
                ->post("/residents/{$resident->id}/account", $payload)
                ->assertNotFound();
        }

        $client = User::create([
            'name' => 'Other Client', 'email' => 'other@example.com',
            'password' => bcrypt('Password123!'), 'role' => 'client',
            'is_active' => true,
            'resident_id' => $this->resident(['email' => 'other-resident@example.com'])->id,
        ]);
        $this->actingAs($client)
            ->post("/residents/{$resident->id}/account", $payload)
            ->assertNotFound();

        auth()->logout();
        $this->post("/residents/{$resident->id}/account", $payload)->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'juan.portal@example.com']);
    }

    public function test_resident_creates_own_account_then_secretary_links_and_activates_it(): void
    {
        $secretary = $this->staff('secretary');
        $resident = $this->resident();

        // 1. The resident registers themselves — account starts inactive
        //    and unlinked, with the resident's own chosen password.
        $this->post('/portal/register', $this->registrationPayload())
            ->assertRedirect(route('login'));

        $user = User::where('email', 'juan.self@example.com')->firstOrFail();
        $this->assertSame(User::ROLE_CLIENT, $user->role);
        $this->assertFalse((bool) $user->is_active);
        $this->assertNull($user->resident_id);
        $this->assertDatabaseHas('client_profiles', ['user_id' => $user->id]);

        // 2. The secretary does not create the account — they only link
        //    the resident's self-registration to the resident record...
        $this->actingAs($secretary)
            ->patch(route('users.link-resident', $user), ['resident_id' => $resident->id])
            ->assertRedirect();
        $this->assertSame($resident->id, $user->fresh()->resident_id);

        // 3. ...and then activate it.
        $this->actingAs($secretary)
            ->put(route('users.update', $user), [
                'name' => $user->name,
                'email' => $user->email,
                'role' => 'client',
                'is_active' => '1',
            ])
            ->assertRedirect(route('users.index'));
        $this->assertTrue((bool) $user->fresh()->is_active);

        // The resident can now sign in with the password they chose.
        auth()->logout();
        $this->post('/login', ['email' => 'juan.self@example.com', 'password' => 'Password123!'])
            ->assertRedirect(route('portal.dashboard'));
    }

    public function test_login_page_points_residents_to_self_registration(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Register for a resident account')
            ->assertSee(route('portal.register'), false);
    }
}
