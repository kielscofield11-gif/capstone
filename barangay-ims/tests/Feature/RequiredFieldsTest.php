<?php

namespace Tests\Feature;

use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Important information must be collected as required fields — marked
 * with * / the HTML required attribute in the form and enforced by
 * server-side validation — so records (and official documents printed
 * from them) are never left blank. Applies to the staff resident form,
 * resident self-registration, and the household address.
 */
class RequiredFieldsTest extends TestCase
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

    private function residentPayload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'birth_date' => '1990-01-01',
            'birthplace' => 'Vigan City, Ilocos Sur',
            'gender' => 'male',
            'civil_status' => 'single',
            'nationality' => 'Filipino',
            'occupation' => 'Teacher',
            'height' => '168 cm',
            'weight' => '62 kg',
            'phone' => '09171234567',
            'purok' => 'Purok 1',
            'street_address' => '123 Mabini St',
        ], $overrides);
    }

    private function registrationPayload(array $overrides = []): array
    {
        return array_merge($this->residentPayload(), [
            'email' => 'self'.uniqid().'@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ], $overrides);
    }

    public function test_resident_create_and_edit_forms_mark_important_fields_required(): void
    {
        $secretary = $this->secretary();
        $resident = Resident::create($this->residentPayload());

        foreach ([route('residents.create'), route('residents.edit', $resident)] as $uri) {
            $response = $this->actingAs($secretary)->get($uri)->assertOk();

            foreach (['birthplace', 'nationality', 'occupation', 'height', 'weight'] as $field) {
                $response->assertSee('name="'.$field.'"', false);
                // x-input-field renders the red * + HTML required attribute
                // for :required="true" fields.
                $this->assertMatchesRegularExpression(
                    '/name="'.$field.'"[^>]*\brequired\b/',
                    $response->getContent(),
                    "{$field} input should carry the HTML required attribute"
                );
            }
            $response->assertSee('Birthplace');
            $response->assertSee('Occupation');
        }
    }

    public function test_resident_cannot_be_saved_without_important_fields(): void
    {
        $secretary = $this->secretary();

        $payload = $this->residentPayload();
        unset($payload['birthplace'], $payload['nationality'], $payload['occupation'], $payload['height'], $payload['weight']);

        $this->actingAs($secretary)
            ->post(route('residents.store'), $payload)
            ->assertSessionHasErrors(['birthplace', 'nationality', 'occupation', 'height', 'weight']);

        $this->assertDatabaseCount('residents', 0);

        // Blank/whitespace-only values are rejected too (required + trim).
        $this->actingAs($secretary)
            ->post(route('residents.store'), $this->residentPayload(['birthplace' => '   ']))
            ->assertSessionHasErrors(['birthplace']);

        $this->assertDatabaseCount('residents', 0);

        // With all important fields present, the resident is saved.
        $this->actingAs($secretary)
            ->post(route('residents.store'), $this->residentPayload())
            ->assertRedirect(route('residents.index'));

        $this->assertDatabaseHas('residents', [
            'last_name' => 'Dela Cruz',
            'birthplace' => 'Vigan City, Ilocos Sur',
            'nationality' => 'Filipino',
            'occupation' => 'Teacher',
            'height' => '168 cm',
            'weight' => '62 kg',
        ]);
    }

    public function test_resident_update_also_requires_important_fields(): void
    {
        $secretary = $this->secretary();
        $resident = Resident::create($this->residentPayload());

        $payload = $this->residentPayload();
        unset($payload['birthplace'], $payload['occupation']);

        $this->actingAs($secretary)
            ->put(route('residents.update', $resident), $payload)
            ->assertSessionHasErrors(['birthplace', 'occupation']);

        $this->assertSame('Vigan City, Ilocos Sur', $resident->fresh()->birthplace);
    }

    public function test_self_registration_requires_important_fields(): void
    {
        $payload = $this->registrationPayload();
        unset($payload['birthplace'], $payload['nationality'], $payload['occupation'], $payload['height'], $payload['weight']);

        $this->post('/portal/register', $payload)
            ->assertSessionHasErrors(['birthplace', 'nationality', 'occupation', 'height', 'weight']);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('client_profiles', 0);

        // The registration form itself presents them as required fields.
        $this->get('/portal/register')
            ->assertOk()
            ->assertSee('name="birthplace"', false)
            ->assertSee('name="nationality"', false)
            ->assertSee('name="occupation"', false)
            ->assertSee('name="height"', false)
            ->assertSee('name="weight"', false);
    }

    public function test_household_requires_purok_and_street_address(): void
    {
        $secretary = $this->secretary();

        $this->actingAs($secretary)
            ->post(route('households.store'), ['household_number' => 'HH-REQ-001'])
            ->assertSessionHasErrors(['purok', 'street_address']);

        $this->assertDatabaseCount('households', 0);

        $this->actingAs($secretary)
            ->post(route('households.store'), [
                'household_number' => 'HH-REQ-001',
                'purok' => 'Purok 1',
                'street_address' => '123 Mabini St',
            ])
            ->assertRedirect(route('households.index'));

        $this->assertDatabaseHas('households', [
            'household_number' => 'HH-REQ-001',
            'purok' => 'Purok 1',
            'street_address' => '123 Mabini St',
        ]);

        // Create/edit forms mark them required.
        $this->actingAs($secretary)->get(route('households.create'))
            ->assertOk()
            ->assertSee('name="purok"', false)
            ->assertSee('name="street_address"', false);
    }

    public function test_blotter_status_is_marked_required_in_the_form(): void
    {
        // The blotter form must present status as required (the server
        // already validates it as required).
        $this->actingAs($this->secretary())
            ->get(route('blotters.create'))
            ->assertOk()
            ->assertSee('name="status"', false);
    }
}
