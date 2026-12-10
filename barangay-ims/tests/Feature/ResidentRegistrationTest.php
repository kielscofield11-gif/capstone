<?php

namespace Tests\Feature;

use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ResidentRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Juan',
            'middle_name' => 'Santos',
            'last_name' => 'Dela Cruz',
            'suffix' => null,
            'gender' => 'male',
            'birth_date' => '1990-05-10',
            'birthplace' => 'Vigan City, Ilocos Sur',
            'civil_status' => 'single',
            'nationality' => 'Filipino',
            'occupation' => 'Teacher',
            'height' => '168 cm',
            'weight' => '62 kg',
            'phone' => '09171234567',
            'purok' => 'Purok 2',
            'street_address' => '123 Mabini St',
            'email' => 'resident-register@example.com',
            'password' => 'ValidPass1!',
            'password_confirmation' => 'ValidPass1!',
        ], $overrides);
    }

    private function secretary(): User
    {
        return User::create([
            'name' => 'Secretary', 'email' => 'secretary-reg@example.com',
            'password' => bcrypt('Password123!'), 'role' => 'secretary', 'is_active' => true,
        ]);
    }

    public function test_registration_page_renders_all_fields_for_guests(): void
    {
        $this->get('/portal/register')
            ->assertOk()
            ->assertSee('Resident Registration')
            ->assertSee('name="first_name"', false)
            ->assertSee('name="middle_name"', false)
            ->assertSee('name="last_name"', false)
            ->assertSee('name="suffix"', false)
            ->assertSee('name="gender"', false)
            ->assertSee('name="birth_date"', false)
            ->assertSee('name="birthplace"', false)
            ->assertSee('name="civil_status"', false)
            ->assertSee('name="nationality"', false)
            ->assertSee('name="occupation"', false)
            ->assertSee('name="height"', false)
            ->assertSee('name="weight"', false)
            ->assertSee('name="phone"', false)
            ->assertSee('name="purok"', false)
            ->assertSee('name="street_address"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('Create Account')
            ->assertSee('at least 10 characters', false);
    }

    public function test_valid_registration_creates_inactive_client_with_profile_but_no_resident_record(): void
    {
        $this->post('/portal/register', $this->payload())
            ->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $user = User::where('email', 'resident-register@example.com')->firstOrFail();
        $this->assertSame('client', $user->role);
        $this->assertFalse((bool) $user->is_active);
        $this->assertNull($user->resident_id);
        $this->assertSame('Juan Dela Cruz', $user->name);
        $this->assertTrue(Hash::check('ValidPass1!', $user->password));

        $this->assertDatabaseHas('client_profiles', [
            'user_id' => $user->id,
            'first_name' => 'Juan', 'middle_name' => 'Santos', 'last_name' => 'Dela Cruz',
            'gender' => 'male', 'birth_date' => '1990-05-10 00:00:00', 'birthplace' => 'Vigan City, Ilocos Sur',
            'civil_status' => 'single', 'nationality' => 'Filipino', 'occupation' => 'Teacher',
            'height' => '168 cm', 'weight' => '62 kg',
            'phone' => '09171234567', 'purok' => 'Purok 2', 'street_address' => '123 Mabini St',
        ]);

        // Registration alone must not create a verified resident record.
        $this->assertDatabaseCount('residents', 0);

        // The new account cannot sign in until approved.
        $this->post('/login', ['email' => 'resident-register@example.com', 'password' => 'ValidPass1!'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_success_message_is_shown_on_the_login_page(): void
    {
        $this->post('/portal/register', $this->payload())->assertRedirect(route('login'));

        $this->get('/login')
            ->assertOk()
            ->assertSee('application has been submitted');
    }

    public function test_optional_name_fields_may_be_omitted(): void
    {
        $payload = $this->payload();
        unset($payload['middle_name'], $payload['suffix']);

        $this->post('/portal/register', $payload)->assertRedirect(route('login'));

        $this->assertDatabaseHas('client_profiles', [
            'first_name' => 'Juan', 'last_name' => 'Dela Cruz', 'middle_name' => null, 'suffix' => null,
        ]);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::create([
            'name' => 'Existing', 'email' => 'resident-register@example.com',
            'password' => bcrypt('Password123!'), 'role' => 'client', 'is_active' => false,
        ]);

        $this->post('/portal/register', $this->payload())
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('client_profiles', 0);
    }

    public function test_required_fields_are_enforced(): void
    {
        $this->post('/portal/register', [])
            ->assertSessionHasErrors([
                'first_name', 'last_name', 'gender', 'birth_date', 'birthplace', 'civil_status',
                'nationality', 'occupation', 'height', 'weight',
                'phone', 'purok', 'street_address', 'email', 'password',
            ]);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_invalid_gender_and_civil_status_are_rejected(): void
    {
        $this->post('/portal/register', $this->payload(['gender' => 'alien', 'civil_status' => 'complicated']))
            ->assertSessionHasErrors(['gender', 'civil_status']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_future_and_pre_1900_birth_dates_are_rejected(): void
    {
        $this->post('/portal/register', $this->payload(['birth_date' => now()->addDay()->toDateString()]))
            ->assertSessionHasErrors('birth_date');

        $this->post('/portal/register', $this->payload(['birth_date' => '0999-01-01']))
            ->assertSessionHasErrors('birth_date');

        $this->assertDatabaseCount('users', 0);
    }

    #[DataProvider('weakPasswords')]
    public function test_weak_passwords_are_rejected(string $password): void
    {
        $this->post('/portal/register', $this->payload([
            'password' => $password, 'password_confirmation' => $password,
        ]))->assertSessionHasErrors('password');

        $this->assertDatabaseCount('users', 0);
    }

    public static function weakPasswords(): array
    {
        return [
            'too short' => ['Short1!'],
            'no uppercase' => ['alllowercase1!'],
            'no lowercase' => ['ALLUPPERCASE1!'],
            'no number' => ['NoNumbersHere!'],
            'no symbol' => ['NoSymbol1234'],
        ];
    }

    public function test_password_confirmation_mismatch_is_rejected(): void
    {
        $this->post('/portal/register', $this->payload(['password_confirmation' => 'ValidPass2!']))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_overlong_fields_are_rejected(): void
    {
        $this->post('/portal/register', $this->payload([
            'first_name' => str_repeat('a', 101),
            'phone' => str_repeat('1', 31),
        ]))->assertSessionHasErrors(['first_name', 'phone']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_array_inputs_are_validation_errors_and_form_redisplays(): void
    {
        $this->post('/portal/register', $this->payload([
            'first_name' => ['x'], 'gender' => ['x'], 'email' => ['x'],
        ]))->assertSessionHasErrors(['first_name', 'gender', 'email']);

        $this->assertDatabaseCount('users', 0);

        $this->get('/portal/register')->assertOk()->assertSee('Registration failed');
    }

    public function test_redisplayed_input_is_escaped(): void
    {
        // Force a redisplay with a weak password while carrying a script payload.
        $this->post('/portal/register', $this->payload([
            'last_name' => '"><script>alert(1)</script>',
            'password' => 'weak', 'password_confirmation' => 'weak',
        ]))->assertSessionHasErrors('password');

        $this->get('/portal/register')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_registrations_are_throttled(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->post('/portal/register', [])->assertSessionHasErrors();
        }

        $this->post('/portal/register', $this->payload())->assertStatus(429);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_authenticated_user_visiting_registration_is_redirected_home(): void
    {
        $this->actingAs($this->secretary())
            ->get('/portal/register')
            ->assertRedirect(route('dashboard'));
    }

    public function test_full_flow_from_registration_to_approved_client_login(): void
    {
        $secretary = $this->secretary();

        $this->post('/portal/register', $this->payload(['suffix' => 'Jr.']))
            ->assertRedirect(route('login'));

        $user = User::where('email', 'resident-register@example.com')->firstOrFail();

        // Secretary builds the resident record from the application (links it).
        $this->actingAs($secretary)
            ->post(route('users.resident-from-application', $user))
            ->assertRedirect();

        $resident = Resident::where('last_name', 'Dela Cruz')->firstOrFail();
        $this->assertSame($resident->id, $user->fresh()->resident_id);
        $this->assertSame('Santos', $resident->middle_name);
        $this->assertSame('Jr.', $resident->suffix);
        $this->assertSame('1990-05-10', $resident->birth_date->toDateString());
        $this->assertSame('male', $resident->gender);
        $this->assertSame('single', $resident->civil_status);
        $this->assertSame('09171234567', $resident->phone);
        $this->assertSame('Purok 2', $resident->purok);
        $this->assertSame('123 Mabini St', $resident->street_address);

        // Secretary activates; only now can the resident sign in.
        $this->actingAs($secretary)->put(route('users.update', $user), [
            'name' => $user->name, 'email' => $user->email, 'role' => 'client', 'is_active' => '1',
        ])->assertRedirect(route('users.index'));

        auth()->logout();
        $this->post('/login', ['email' => 'resident-register@example.com', 'password' => 'ValidPass1!'])
            ->assertRedirect(route('portal.dashboard'));

        $this->actingAs($user->fresh())->get('/portal')->assertOk();
    }
}
