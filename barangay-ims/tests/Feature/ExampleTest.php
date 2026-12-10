<?php

namespace Tests\Feature;

use App\Models\Household;
use App\Models\Resident;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_dashboard(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_login_page_is_accessible_to_guests(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_seeder_creates_role_users(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'secretary@barangay.gov', 'role' => 'secretary', 'is_active' => true]);
        $this->assertDatabaseHas('users', ['email' => 'captain@barangay.gov', 'role' => 'captain']);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_database_seeder_can_be_run_more_than_once(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('document_types', 7);
    }

    public function test_household_cannot_have_two_heads(): void
    {
        $user = User::create([
            'name' => 'Secretary',
            'email' => 'secretary@example.com',
            'password' => bcrypt('password123'),
            'role' => 'secretary',
            'is_active' => true,
        ]);
        $household = Household::create(['household_number' => 'HH-001']);
        Resident::create([
            'first_name' => 'First',
            'last_name' => 'Head',
            'birth_date' => '1980-01-01',
            'gender' => 'male',
            'household_id' => $household->id,
            'is_household_head' => true,
        ]);

        $this->actingAs($user)->post('/residents', [
            'first_name' => 'Second',
            'last_name' => 'Head',
            'birth_date' => '1985-01-01',
            'gender' => 'female',
            'birthplace' => 'Vigan City, Ilocos Sur',
            'civil_status' => 'single',
            'nationality' => 'Filipino',
            'occupation' => 'Teacher',
            'height' => '168 cm',
            'weight' => '62 kg',
            'phone' => '09171234567',
            'purok' => 'Purok 1',
            'street_address' => '1 Rizal St.',
            'household_id' => $household->id,
            'is_household_head' => '1',
        ])->assertSessionHasErrors('is_household_head');

        $this->assertDatabaseCount('residents', 1);
    }

    public function test_household_head_requires_a_household(): void
    {
        $user = User::create([
            'name' => 'Secretary',
            'email' => 'secretary-headless@example.com',
            'password' => bcrypt('password123'),
            'role' => 'secretary',
            'is_active' => true,
        ]);

        $this->actingAs($user)->post('/residents', [
            'first_name' => 'Headless',
            'last_name' => 'Person',
            'birth_date' => '1980-01-01',
            'gender' => 'male',
            'birthplace' => 'Vigan City, Ilocos Sur',
            'civil_status' => 'single',
            'nationality' => 'Filipino',
            'occupation' => 'Teacher',
            'height' => '168 cm',
            'weight' => '62 kg',
            'phone' => '09171234567',
            'purok' => 'Purok 1',
            'street_address' => '1 Rizal St.',
            'is_household_head' => '1',
        ])->assertSessionHasErrors('household_id');

        $this->assertDatabaseCount('residents', 0);
    }

    public function test_household_head_is_saved_when_a_household_is_selected(): void
    {
        $user = User::create([
            'name' => 'Secretary',
            'email' => 'secretary-head@example.com',
            'password' => bcrypt('password123'),
            'role' => 'secretary',
            'is_active' => true,
        ]);
        $household = Household::create(['household_number' => 'HH-100']);

        $this->actingAs($user)->post('/residents', [
            'first_name' => 'With',
            'last_name' => 'Household',
            'birth_date' => '1980-01-01',
            'gender' => 'male',
            'birthplace' => 'Vigan City, Ilocos Sur',
            'civil_status' => 'single',
            'nationality' => 'Filipino',
            'occupation' => 'Teacher',
            'height' => '168 cm',
            'weight' => '62 kg',
            'phone' => '09171234567',
            'purok' => 'Purok 1',
            'street_address' => '1 Rizal St.',
            'household_id' => $household->id,
            'is_household_head' => '1',
        ])->assertRedirect('/residents');

        $this->assertDatabaseHas('residents', [
            'last_name' => 'Household',
            'household_id' => $household->id,
            'is_household_head' => true,
        ]);
    }

    public function test_updating_a_resident_clears_unchecked_classifications(): void
    {
        $user = User::create([
            'name' => 'Secretary',
            'email' => 'secretary-update@example.com',
            'password' => bcrypt('password123'),
            'role' => 'secretary',
            'is_active' => true,
        ]);
        $resident = Resident::create([
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'birth_date' => '1980-01-01',
            'gender' => 'male',
            'birthplace' => 'Vigan City, Ilocos Sur',
            'civil_status' => 'single',
            'nationality' => 'Filipino',
            'occupation' => 'Teacher',
            'height' => '168 cm',
            'weight' => '62 kg',
            'is_voter' => true,
            'is_pwd' => true,
            'is_senior' => true,
            'is_4ps' => true,
            'is_household_head' => true,
        ]);

        $this->actingAs($user)->put("/residents/{$resident->id}", [
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'birth_date' => '1980-01-01',
            'gender' => 'male',
            'birthplace' => 'Vigan City, Ilocos Sur',
            'civil_status' => 'single',
            'nationality' => 'Filipino',
            'occupation' => 'Teacher',
            'height' => '168 cm',
            'weight' => '62 kg',
            'phone' => '09171234567',
            'purok' => 'Purok 1',
            'street_address' => '1 Rizal St.',
        ])->assertRedirect('/residents');

        $this->assertDatabaseHas('residents', [
            'id' => $resident->id,
            'is_voter' => false,
            'is_pwd' => false,
            'is_senior' => false,
            'is_4ps' => false,
            'is_household_head' => false,
        ]);
    }

    public function test_resident_self_registered_account_is_inactive_until_approved(): void
    {
        $response = $this->post('/portal/register', [
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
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
            'email' => 'resident@example.com',
            'password' => 'ValidPass1!',
            'password_confirmation' => 'ValidPass1!',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseHas('users', ['email' => 'resident@example.com', 'role' => 'client', 'is_active' => false]);
        $this->assertGuest();
    }

    public function test_staff_cannot_create_user_accounts(): void
    {
        $secretary = User::create([
            'name' => 'Secretary',
            'email' => 'secretary-create@example.com',
            'password' => bcrypt('password123'),
            'role' => 'secretary',
            'is_active' => true,
        ]);

        // Residents register their own accounts, so the staff-side create
        // and store routes must not exist at all.
        $this->assertFalse(Route::has('users.create'));
        $this->assertFalse(Route::has('users.store'));

        // /users/create still matches the users/{user} route, which only
        // accepts PUT/PATCH/DELETE, so a GET is method-not-allowed.
        $this->actingAs($secretary)
            ->get('/users/create')
            ->assertStatus(405);

        $this->actingAs($secretary)
            ->post('/users', [
                'name' => 'Sneaky Account',
                'email' => 'sneaky@example.com',
                'password' => 'ValidPass1!',
                'password_confirmation' => 'ValidPass1!',
                'role' => 'secretary',
            ])
            ->assertStatus(405);

        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.com']);
    }

    public function test_generic_staff_registration_route_is_gone(): void
    {
        $this->assertFalse(Route::has('register'));
        $this->get('/register')->assertNotFound();
    }

    public function test_inactive_user_cannot_authenticate(): void
    {
        User::create([
            'name' => 'Inactive User',
            'email' => 'inactive@example.com',
            'password' => bcrypt('password123'),
            'role' => 'captain',
            'is_active' => false,
        ]);

        $this->post('/login', [
            'email' => 'inactive@example.com',
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_authenticated_user_can_open_dashboard(): void
    {
        $user = User::create([
            'name' => 'Secretary',
            'email' => 'secretary@example.com',
            'password' => bcrypt('password123'),
            'role' => 'secretary',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk();
    }

    public function test_captain_cannot_open_dashboard(): void
    {
        $user = User::create([
            'name' => 'Captain',
            'email' => 'captain@example.com',
            'password' => bcrypt('password123'),
            'role' => 'captain',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertForbidden();
    }

    public function test_secretary_is_redirected_to_dashboard_after_login(): void
    {
        User::create([
            'name' => 'Secretary',
            'email' => 'secretary-login@example.com',
            'password' => bcrypt('password123'),
            'role' => 'secretary',
            'is_active' => true,
        ]);

        $this->post('/login', [
            'email' => 'secretary-login@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_captain_is_redirected_to_reports_after_login(): void
    {
        User::create([
            'name' => 'Captain',
            'email' => 'captain-login@example.com',
            'password' => bcrypt('password123'),
            'role' => 'captain',
            'is_active' => true,
        ]);

        $this->post('/login', [
            'email' => 'captain-login@example.com',
            'password' => 'password123',
        ])->assertRedirect(route('reports.index'));
    }
}
