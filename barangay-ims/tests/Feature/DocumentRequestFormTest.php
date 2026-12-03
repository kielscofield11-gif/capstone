<?php

namespace Tests\Feature;

use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentRequestFormTest extends TestCase
{
    use RefreshDatabase;

    private function secretary(): User
    {
        return User::create([
            'name' => 'Secretary User',
            'email' => 'secretary'.uniqid().'@example.com',
            'password' => bcrypt('password123'),
            'role' => 'secretary',
            'is_active' => true,
        ]);
    }

    private function resident(string $lastName = 'Dela Cruz'): Resident
    {
        return Resident::create([
            'first_name' => 'Juan',
            'middle_name' => 'Santos',
            'last_name' => $lastName,
            'birth_date' => '1990-01-01',
            'gender' => 'male',
            'civil_status' => 'single',
            'purok' => 'Purok 1',
        ]);
    }

    private function documentType(string $name = 'Barangay Clearance', string $fee = '50.00'): DocumentType
    {
        return DocumentType::create([
            'name' => $name,
            'fee_amount' => $fee,
            'is_active' => true,
        ]);
    }

    private function pendingRequest(User $requester, Resident $resident, DocumentType $type): DocumentRequest
    {
        return DocumentRequest::create([
            'control_number' => 'DC-'.now()->year.'-0001',
            'resident_id' => $resident->id,
            'document_type_id' => $type->id,
            'status' => 'pending',
            'fee_amount' => $type->fee_amount,
            'requested_by' => $requester->id,
        ]);
    }

    public function test_new_request_form_uses_searchable_pickers(): void
    {
        $this->resident('Reyes');
        $this->documentType('Barangay Clearance', '50.00');

        $response = $this->actingAs($this->secretary())->get('/documents/create');

        $response->assertOk();
        $response->assertSee('data-search-select', false);
        $response->assertSee('Search resident by name…', false);
        $response->assertSee('Search document type…', false);
        // The plain <select> pickers are gone from both fields.
        $response->assertDontSee('<select name="resident_id"', false);
        $response->assertDontSee('<select name="document_type_id"', false);
    }

    public function test_picker_options_are_embedded_for_client_side_search(): void
    {
        $this->resident('Bautista');
        $this->documentType('Certificate of Indigency', '0.00');

        $response = $this->actingAs($this->secretary())->get('/documents/create');

        $response->assertOk();
        // Residents and document types (with their fees) ship to the browser as
        // JSON so the search bar can filter without another request.
        $response->assertSee('Bautista', false);
        $response->assertSee('Certificate of Indigency', false);
        $response->assertSee('data-search-options', false);
        $response->assertSee('"fee":"0.00"', false);
    }

    public function test_document_requests_cannot_be_edited(): void
    {
        $resident = $this->resident('Aquino');
        $type = $this->documentType('Barangay Clearance', '50.00');
        $document = $this->pendingRequest($this->secretary(), $resident, $type);

        // Requests are recorded once and then move through their status flow;
        // a mistake is fixed by cancelling and recreating, not by editing.
        $this->actingAs($this->secretary())
            ->get("/documents/{$document->id}/edit")
            ->assertNotFound();

        $this->actingAs($this->secretary())
            ->put("/documents/{$document->id}", [
                'resident_id' => $resident->id,
                'document_type_id' => $type->id,
                'purpose' => 'Changed purpose',
                'fee_amount' => '99.00',
            ])
            ->assertStatus(405);

        $document->refresh();
        $this->assertSame('50.00', number_format((float) $document->fee_amount, 2));
        $this->assertNull($document->purpose);
    }

    public function test_a_request_can_be_created_from_the_search_select_values(): void
    {
        $resident = $this->resident('Torres');
        $type = $this->documentType('Barangay Clearance', '50.00');

        $response = $this->actingAs($this->secretary())->post('/documents', [
            'resident_id' => $resident->id,
            'document_type_id' => $type->id,
            'purpose' => 'Employment',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('document_requests', [
            'resident_id' => $resident->id,
            'document_type_id' => $type->id,
            'purpose' => 'Employment',
            'status' => 'pending',
        ]);
    }

    public function test_a_pending_request_can_be_cancelled_and_recreated(): void
    {
        // Since editing is gone, cancelling an erroneous request and creating a
        // corrected one is the supported path.
        $resident = $this->resident('Ramos');
        $type = $this->documentType();
        $document = $this->pendingRequest($this->secretary(), $resident, $type);

        $this->actingAs($this->secretary())
            ->patch("/documents/{$document->id}/cancel")
            ->assertRedirect();

        $this->assertDatabaseHas('document_requests', [
            'id' => $document->id,
            'status' => 'cancelled',
        ]);

        $replacement = $this->actingAs($this->secretary())->post('/documents', [
            'resident_id' => $resident->id,
            'document_type_id' => $type->id,
            'purpose' => 'Corrected purpose',
        ]);

        $replacement->assertRedirect();
        $this->assertDatabaseHas('document_requests', [
            'resident_id' => $resident->id,
            'document_type_id' => $type->id,
            'purpose' => 'Corrected purpose',
            'status' => 'pending',
        ]);
    }
}