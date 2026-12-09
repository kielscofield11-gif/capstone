<?php

namespace Tests\Feature;

use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginPageTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, bool $active = true, ?int $residentId = null): User
    {
        return User::create([
            'name' => ucfirst($role).' User',
            'email' => $role.'-login@example.com',
            'password' => bcrypt('Password123!'),
            'role' => $role,
            'is_active' => $active,
            'resident_id' => $residentId,
        ]);
    }

    private function clientUser(): User
    {
        $resident = Resident::create([
            'first_name' => 'Juan', 'last_name' => 'Dela Cruz', 'birth_date' => '1990-01-01',
            'gender' => 'male', 'civil_status' => 'single', 'purok' => 'Purok 1',
        ]);

        return $this->user('client', true, $resident->id);
    }

    public function test_login_page_renders_sign_in_form_for_guests(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Sign in to your account')
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="remember"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('Sign In')
            ->assertSee(route('portal.register'), false);
    }

    public function test_root_redirects_guests_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/portal')->assertRedirect('/login');
    }

    public function test_secretary_signs_in_and_lands_on_dashboard(): void
    {
        $secretary = $this->user('secretary');

        $this->post('/login', ['email' => $secretary->email, 'password' => 'Password123!'])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($secretary);
        $this->get('/dashboard')->assertOk();
    }

    public function test_captain_signs_in_and_lands_on_reports(): void
    {
        $captain = $this->user('captain');

        $this->post('/login', ['email' => $captain->email, 'password' => 'Password123!'])
            ->assertRedirect(route('reports.index'));

        $this->assertAuthenticatedAs($captain);
    }

    public function test_client_signs_in_and_lands_on_portal(): void
    {
        $client = $this->clientUser();

        $this->post('/login', ['email' => $client->email, 'password' => 'Password123!'])
            ->assertRedirect(route('portal.dashboard'));

        $this->assertAuthenticatedAs($client);
        $this->get('/portal')->assertOk();
    }

    public function test_wrong_password_shows_error_keeps_email_and_drops_password(): void
    {
        $secretary = $this->user('secretary');

        $response = $this->post('/login', ['email' => $secretary->email, 'password' => 'WrongPass1!'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame($secretary->email, session('_old_input.email'));
        $this->assertNull(session('_old_input.password'), 'Password must never be flashed back to the form');

        // The redisplayed form shows the error and the retained email.
        $this->get('/login')
            ->assertOk()
            ->assertSee('Login failed')
            ->assertSee($secretary->email, false);
    }

    public function test_unknown_email_is_rejected(): void
    {
        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'Password123!'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_account_cannot_sign_in(): void
    {
        $inactive = $this->user('secretary', false);
        $inactive->email = 'inactive-secretary-login@example.com';
        $inactive->save();

        $this->post('/login', ['email' => $inactive->email, 'password' => 'Password123!'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_empty_and_malformed_credentials_fail_validation(): void
    {
        $this->post('/login', ['email' => '', 'password' => ''])
            ->assertSessionHasErrors(['email', 'password']);

        $this->post('/login', ['email' => 'not-an-email', 'password' => 'Password123!'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_array_credentials_are_validation_errors_not_500(): void
    {
        $this->post('/login', ['email' => ['x'], 'password' => 'y'])
            ->assertSessionHasErrors('email');

        $this->post('/login', ['email' => 'a@example.com', 'password' => ['x']])
            ->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_redisplayed_email_is_escaped(): void
    {
        $payload = '"><script>alert(1)</script>';

        $this->post('/login', ['email' => $payload, 'password' => 'Password123!'])
            ->assertSessionHasErrors('email');

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_remember_me_sets_a_remember_token(): void
    {
        $secretary = $this->user('secretary');

        $this->post('/login', ['email' => $secretary->email, 'password' => 'Password123!', 'remember' => '1'])
            ->assertRedirect(route('dashboard'));

        $this->assertNotEmpty($secretary->fresh()->remember_token);
    }

    public function test_without_remember_me_no_remember_token_is_set(): void
    {
        $secretary = $this->user('secretary');

        $this->post('/login', ['email' => $secretary->email, 'password' => 'Password123!'])
            ->assertRedirect(route('dashboard'));

        $this->assertEmpty($secretary->fresh()->remember_token);
    }

    public function test_failed_logins_are_throttled(): void
    {
        $secretary = $this->user('secretary');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $secretary->email, 'password' => 'WrongPass1!'])
                ->assertSessionHasErrors('email');
        }

        $this->post('/login', ['email' => $secretary->email, 'password' => 'Password123!'])
            ->assertStatus(429);

        $this->assertGuest();
    }

    public function test_authenticated_user_visiting_login_is_redirected_to_their_home(): void
    {
        $this->actingAs($this->user('secretary'))
            ->get('/login')
            ->assertRedirect(route('dashboard'));

        $this->actingAs($this->user('captain'))
            ->get('/login')
            ->assertRedirect(route('reports.index'));

        $this->actingAs($this->clientUser())
            ->get('/login')
            ->assertRedirect(route('portal.dashboard'));
    }

    public function test_intended_url_is_honored_for_secretary(): void
    {
        $secretary = $this->user('secretary');

        $this->get('/residents')->assertRedirect('/login');
        $this->post('/login', ['email' => $secretary->email, 'password' => 'Password123!'])
            ->assertRedirect('/residents');
    }

    public function test_intended_staff_url_is_not_sent_to_a_client_after_login(): void
    {
        $client = $this->clientUser();

        $this->get('/documents')->assertRedirect('/login');
        $this->post('/login', ['email' => $client->email, 'password' => 'Password123!'])
            ->assertRedirect(route('portal.dashboard'));
        $this->assertAuthenticatedAs($client);
    }

    public function test_account_deactivated_while_signed_in_is_logged_out(): void
    {
        $secretary = $this->user('secretary');
        $this->actingAs($secretary);

        $secretary->update(['is_active' => false]);

        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_logout_ends_the_session(): void
    {
        $secretary = $this->user('secretary');
        $this->actingAs($secretary);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        $this->get('/dashboard')->assertRedirect('/login');
    }
}
