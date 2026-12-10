<?php

namespace Tests\Feature;

use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ResidentAccountCreationTest extends TestCase
{
    use RefreshDatabase;

    private function secretary(): User
    {
        return User::create([
            'name' => 'Secretary User',
            'email' => 'secretary'.uniqid().'@example.com',
            'password' => bcrypt('Password123!'),
            'role' => 'secretary',
            'is_active' => true,
        ]);
    }

    private function captain(): User
    {
        return User::create([
            'name' => 'Captain User',
            'email' => 'captain'.uniqid().'@example.com',
            'password' => bcrypt('Password123!'),
            'role' => 'captain',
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

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'email' => 'juan.portal@example.com',
            'password' => 'ValidPass1!',
            'password_confirmation' => 'ValidPass1!',
        ], $overrides);
    }

    public function test_secretary_sees_create_account_button_on_resident_without_account(): void
    {
        $resident = $this->resident();

        $this->actingAs($this->secretary())
            ->get(route('residents.show', $resident))
            ->assertOk()
            ->assertSee('Create Portal Account')
            ->assertSee('No portal account yet.');
    }

    public function test_create_account_page_renders_and_prefills_resident_email(): void
    {
        $resident = $this->resident();

        $this->actingAs($this->secretary())
            ->get(route('residents.account.create', $resident))
            ->assertOk()
            ->assertSee('Create Resident Account')
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('value="juan@example.com"', false)
            ->assertSee('at least 10 characters', false);
    }

    public function test_secretary_can_create_active_linked_account_that_can_sign_in(): void
    {
        $secretary = $this->secretary();
        $resident = $this->resident();

        $this->actingAs($secretary)
            ->post(route('residents.account.store', $resident), $this->payload())
            ->assertRedirect(route('residents.show', $resident))
            ->assertSessionHas('success');

        $user = User::where('email', 'juan.portal@example.com')->firstOrFail();
        $this->assertSame('client', $user->role);
        $this->assertTrue((bool) $user->is_active);
        $this->assertSame($resident->id, $user->resident_id);
        $this->assertSame('Juan Dela Cruz', $user->name);
        $this->assertTrue(Hash::check('ValidPass1!', $user->password));

        // Account is active immediately: signing in lands on the portal.
        auth()->logout();
        $this->post('/login', ['email' => 'juan.portal@example.com', 'password' => 'ValidPass1!'])
            ->assertRedirect(route('portal.dashboard'));

        $this->actingAs($user)->get('/portal')->assertOk();

        // Resident profile now shows the linked account instead of the button.
        $this->actingAs($secretary)
            ->get(route('residents.show', $resident))
            ->assertOk()
            ->assertSee('juan.portal@example.com')
            ->assertDontSee('Create Portal Account');
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::create([
            'name' => 'Existing', 'email' => 'juan.portal@example.com',
            'password' => bcrypt('Password123!'), 'role' => 'client', 'is_active' => true,
        ]);

        $this->actingAs($this->secretary())
            ->post(route('residents.account.store', $this->resident()), $this->payload())
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 2); // secretary + existing only
    }

    public function test_weak_and_mismatched_passwords_are_rejected(): void
    {
        $secretary = $this->secretary();
        $resident = $this->resident();

        $this->actingAs($secretary)
            ->post(route('residents.account.store', $resident), $this->payload([
                'password' => 'weak', 'password_confirmation' => 'weak',
            ]))
            ->assertSessionHasErrors('password');

        $this->actingAs($secretary)
            ->post(route('residents.account.store', $resident), $this->payload([
                'password_confirmation' => 'ValidPass2!',
            ]))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'juan.portal@example.com']);
    }

    public function test_cannot_create_a_second_account_for_a_resident(): void
    {
        $secretary = $this->secretary();
        $resident = $this->resident();
        User::create([
            'name' => 'Juan Dela Cruz', 'email' => 'first@example.com',
            'password' => bcrypt('Password123!'), 'role' => 'client',
            'is_active' => true, 'resident_id' => $resident->id,
        ]);

        $this->actingAs($secretary)
            ->get(route('residents.account.create', $resident))
            ->assertForbidden();

        $this->actingAs($secretary)
            ->post(route('residents.account.store', $resident), $this->payload())
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'juan.portal@example.com']);
    }

    public function test_captain_cannot_create_an_account(): void
    {
        $captain = $this->captain();
        $resident = $this->resident();

        // Captain can view the resident, but the button is hidden...
        $this->actingAs($captain)
            ->get(route('residents.show', $resident))
            ->assertOk()
            ->assertDontSee('Create Portal Account');

        // ...and both endpoints are forbidden.
        $this->actingAs($captain)
            ->get(route('residents.account.create', $resident))
            ->assertForbidden();

        $this->actingAs($captain)
            ->post(route('residents.account.store', $resident), $this->payload())
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'juan.portal@example.com']);
    }

    public function test_client_and_guest_cannot_create_an_account(): void
    {
        $resident = $this->resident();
        $client = User::create([
            'name' => 'Other Client', 'email' => 'other@example.com',
            'password' => bcrypt('Password123!'), 'role' => 'client',
            'is_active' => true, 'resident_id' => $this->resident(['email' => 'other-resident@example.com'])->id,
        ]);

        $this->actingAs($client)
            ->get(route('residents.account.create', $resident))
            ->assertForbidden();

        $this->actingAs($client)
            ->post(route('residents.account.store', $resident), $this->payload())
            ->assertForbidden();

        auth()->logout();

        $this->get(route('residents.account.create', $resident))
            ->assertRedirect(route('login'));

        $this->assertDatabaseMissing('users', ['email' => 'juan.portal@example.com']);
    }
}
