<?php

namespace Tests\Feature;

use App\Models\Blotter;
use App\Models\DocumentType;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Choosing a respondent/complainant (blotter) or a document/resident
 * (document request, staff and portal) must use a search bar
 * (x-search-select), not a plain <select> dropdown over every resident.
 */
class SearchSelectPickerTest extends TestCase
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

    private function resident(string $first = 'Juan', string $last = 'Dela Cruz'): Resident
    {
        return Resident::create([
            'first_name' => $first,
            'last_name' => $last,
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
        ]);
    }

    public function test_blotter_create_uses_search_bars_for_complainant_and_respondent(): void
    {
        $this->resident('Maria', 'Santos');

        $response = $this->actingAs($this->secretary())->get('/blotters/create');

        $response->assertOk()
            ->assertSee('data-search-select', false)
            ->assertSee('Search complainant by name…', false)
            ->assertSee('Search respondent by name…', false)
            ->assertDontSee('<select name="complainant_id"', false)
            ->assertDontSee('<select name="respondent_id"', false)
            // Options (with birth-year/purok disambiguation) are embedded
            // as JSON for client-side searching.
            ->assertSee('data-search-options', false)
            ->assertSee('b. 1990', false)
            ->assertSee('Purok 1', false);
    }

    public function test_blotter_edit_uses_search_bars_and_restores_current_selection(): void
    {
        $secretary = $this->secretary();
        $complainant = $this->resident('Maria', 'Santos');
        $respondent = $this->resident('Jose', 'Rizal');
        $blotter = Blotter::create([
            'blotter_number' => 'B-2026-9001',
            'complainant_id' => $complainant->id,
            'respondent_id' => $respondent->id,
            'incident_type' => 'Noise',
            'incident_date' => '2026-01-01',
            'details' => 'Loud music.',
            'status' => 'pending',
            'created_by' => $secretary->id,
        ]);

        $response = $this->actingAs($secretary)->get("/blotters/{$blotter->id}/edit");

        $response->assertOk()
            ->assertSee('Search complainant by name…', false)
            ->assertSee('Search respondent by name…', false)
            ->assertDontSee('<select name="complainant_id"', false)
            ->assertDontSee('<select name="respondent_id"', false)
            // The hidden submitted values carry the current selection; the
            // search-select script fills the search boxes with their labels.
            ->assertSee('name="complainant_id" data-search-value value="'.$complainant->id.'"', false)
            ->assertSee('name="respondent_id" data-search-value value="'.$respondent->id.'"', false)
            ->assertSee('Rizal', false);
    }

    public function test_blotter_can_be_created_from_search_select_values(): void
    {
        $complainant = $this->resident('Maria', 'Santos');
        $respondent = $this->resident('Jose', 'Rizal');

        $this->actingAs($this->secretary())->post('/blotters', [
            'complainant_id' => $complainant->id,
            'respondent_id' => $respondent->id,
            'incident_type' => 'Noise',
            'incident_date' => now()->toDateString(),
            'details' => 'Loud music at night.',
            'status' => 'pending',
        ])->assertRedirect();

        $this->assertDatabaseHas('blotters', [
            'complainant_id' => $complainant->id,
            'respondent_id' => $respondent->id,
            'incident_type' => 'Noise',
        ]);
    }

    public function test_blotter_rejects_the_same_resident_as_complainant_and_respondent(): void
    {
        $resident = $this->resident();

        $this->actingAs($this->secretary())->post('/blotters', [
            'complainant_id' => $resident->id,
            'respondent_id' => $resident->id,
            'incident_type' => 'Noise',
            'incident_date' => now()->toDateString(),
            'details' => 'Loud music at night.',
            'status' => 'pending',
        ])->assertSessionHasErrors(['complainant_id']);

        $this->assertDatabaseCount('blotters', 0);
    }

    public function test_portal_request_create_uses_search_bar_for_document_type(): void
    {
        $resident = $this->resident();
        $client = User::create([
            'name' => 'Juan Dela Cruz',
            'email' => 'client'.uniqid().'@example.com',
            'password' => bcrypt('Password123!'),
            'role' => User::ROLE_CLIENT,
            'is_active' => true,
            'resident_id' => $resident->id,
        ]);
        $type = DocumentType::create([
            'name' => 'Barangay Clearance',
            'fee_amount' => '50.00',
            'processing_days' => 3,
            'is_active' => true,
        ]);

        $response = $this->actingAs($client)->get('/portal/requests/create');

        $response->assertOk()
            ->assertSee('data-search-select', false)
            ->assertSee('Search document by name…', false)
            ->assertDontSee('<select name="document_type_id"', false)
            ->assertSee('Barangay Clearance', false)
            ->assertSee('data-search-options', false)
            ->assertSee('"fee":"50.00"', false);

        // Submitting the picked hidden value still creates the request.
        $this->actingAs($client)->post('/portal/requests', [
            'document_type_id' => $type->id,
            'purpose' => 'For employment',
        ])->assertRedirect();

        $this->assertDatabaseHas('document_requests', [
            'resident_id' => $resident->id,
            'document_type_id' => $type->id,
            'purpose' => 'For employment',
        ]);
    }

    public function test_staff_document_request_search_labels_disambiguate_same_name_residents(): void
    {
        $this->resident('Juan', 'Reyes');
        DocumentType::create([
            'name' => 'Barangay Clearance',
            'fee_amount' => '50.00',
            'is_active' => true,
        ]);

        $this->actingAs($this->secretary())->get('/documents/create')
            ->assertOk()
            ->assertSee('data-search-select', false)
            ->assertSee('Search resident by name…', false)
            ->assertSee('Search document type…', false)
            ->assertDontSee('<select name="resident_id"', false)
            ->assertDontSee('<select name="document_type_id"', false)
            ->assertSee('b. 1990', false)
            ->assertSee('Purok 1', false);
    }
}
