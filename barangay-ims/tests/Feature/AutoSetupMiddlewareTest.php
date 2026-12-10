<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureDatabaseBootstrapped;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AutoSetupMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resetAttemptedFlag();
    }

    protected function tearDown(): void
    {
        $this->resetAttemptedFlag();
        parent::tearDown();
    }

    public function test_auto_setup_is_disabled_by_default_and_does_not_seed(): void
    {
        config(['deploy.auto_setup' => false]);

        $this->get('/login')->assertOk();

        $this->assertSame(0, User::count());
    }

    public function test_auto_setup_seeds_initial_accounts_when_users_table_is_empty(): void
    {
        config(['deploy.auto_setup' => true]);
        // phpunit.xml provides SEED_SECRETARY_PASSWORD / SEED_CAPTAIN_PASSWORD.

        $this->get('/login')->assertOk();

        $this->assertDatabaseHas('users', [
            'email' => 'secretary@barangay.gov',
            'role' => User::ROLE_SECRETARY,
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'captain@barangay.gov',
            'role' => User::ROLE_CAPTAIN,
        ]);

        // The seeded secretary can actually sign in (the original bug report:
        // login page loads, submitting it 500s on the empty database).
        $this->post('/login', [
            'email' => 'secretary@barangay.gov',
            'password' => 'test-secretary-password',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_auto_setup_does_not_reseed_when_users_exist(): void
    {
        config(['deploy.auto_setup' => true]);

        $existing = User::forceCreate([
            'name' => 'Existing Secretary',
            'email' => 'secretary@barangay.gov',
            'password' => Hash::make('existing-password'),
            'role' => User::ROLE_SECRETARY,
            'is_active' => true,
        ]);

        $this->get('/login')->assertOk();

        $this->assertSame(1, User::count());
        $this->assertSame($existing->password, $existing->fresh()->password);
    }

    private function resetAttemptedFlag(): void
    {
        $property = new \ReflectionProperty(EnsureDatabaseBootstrapped::class, 'attempted');
        $property->setValue(null, false);
    }
}
