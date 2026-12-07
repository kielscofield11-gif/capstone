<?php

namespace Tests\Feature;

use App\Models\DocumentRequest;
use App\Models\DocumentTemplate;
use App\Models\DocumentType;
use App\Models\Resident;
use App\Models\User;
use App\Services\DocumentTemplateRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficialClearanceFormTest extends TestCase
{
    use RefreshDatabase;

    private function setupDocument(string $typeName = 'Barangay Clearance'): array
    {
        $user = User::create([
            'name' => 'Secretary User',
            'email' => 'secretary-' . uniqid() . '@example.com',
            'password' => bcrypt('password123'),
            'role' => User::ROLE_SECRETARY,
            'is_active' => true,
        ]);

        $resident = Resident::create([
            'first_name' => 'Juan',
            'middle_name' => 'Santos',
            'last_name' => 'Dela Cruz',
            'birth_date' => '1990-01-01',
            'birthplace' => 'Vigan City',
            'gender' => 'male',
            'civil_status' => 'single',
            'height' => '168 cm',
            'weight' => '62 kg',
            'street_address' => '12 Rizal Street',
            'purok' => 'Purok 3',
        ]);

        DocumentTemplate::create([
            'name' => 'Generic Template ' . uniqid(),
            'title' => '{{document_type}}',
            'body' => 'This is to certify that {{resident_name}} is a resident of {{address}}.',
            'is_active' => true,
            'is_default' => true,
        ]);

        $documentType = DocumentType::create([
            'name' => $typeName,
            'fee_amount' => 50.00,
        ]);

        $documentRequest = DocumentRequest::create([
            'control_number' => 'DC-2026-' . str_pad((string) random_int(1, 999), 4, '0', STR_PAD_LEFT),
            'resident_id' => $resident->id,
            'document_type_id' => $documentType->id,
            'status' => 'pending',
            'fee_amount' => 50.00,
            'purpose' => 'Employment requirement',
            'remarks' => 'No pending blotter record',
            'community_tax_no' => 'CTC-12345',
            'community_tax_amount' => 120.50,
            'valid_until' => '2027-06-30',
        ]);

        return [$user, $documentRequest];
    }

    public function test_clearance_preview_renders_the_official_form(): void
    {
        [$user, $documentRequest] = $this->setupDocument();

        $response = $this->actingAs($user)->get(route('documents.preview', $documentRequest));

        $response->assertStatus(200);
        $response->assertSee('Barangay Clearance', false);
        $response->assertSee("who's left and right thumb mark, signature appears hereon", false);
        $response->assertSee('Left & Right', false);
        $response->assertSee('Verified & Checked by:', false);
        // Printed resident data.
        $response->assertSee('Dela Cruz, Juan S.', false);
        $response->assertSee('12 Rizal Street, Purok 3', false);
        $response->assertSee('Vigan City', false);
        $response->assertSee('168 cm', false);
        $response->assertSee('62 kg', false);
        $response->assertSee('Employment requirement', false);
        $response->assertSee('No pending blotter record', false);
        // Clearance-only request data.
        $response->assertSee('CTC-12345', false);
        $response->assertSee('₱120.50', false);
        $response->assertSee('June 30, 2027', false);
        $response->assertSee('Barangay Concepcion, Gregorio del Pilar, Ilocos Sur', false);
        // Signatories from config.
        $response->assertSee(config('barangay.secretary_name'), false);
        $response->assertSee('Barangay Secretary', false);
        $response->assertSee(config('barangay.punong_barangay_name'), false);
        $response->assertSee('Punong Barangay', false);
    }

    public function test_clearance_preview_uses_http_urls_and_pdf_uses_filesystem_paths_for_the_seal(): void
    {
        [$user, $documentRequest] = $this->setupDocument();

        $preview = $this->actingAs($user)->get(route('documents.preview', $documentRequest))->assertStatus(200);
        $preview->assertSee(asset('images/logo.png'), false);

        $rendered = app(DocumentTemplateRenderer::class)->render($documentRequest);
        $viewHtml = view('documents.clearance-pdf', [
            'document' => $documentRequest,
            'rendered' => $rendered,
            'isPdf' => true,
        ])->render();

        $this->assertStringContainsString(public_path('images/logo.png'), $viewHtml);
        $this->assertStringNotContainsString(asset('images/logo.png'), $viewHtml);
    }

    public function test_clearance_pdf_downloads_successfully(): void
    {
        [$user, $documentRequest] = $this->setupDocument();

        $response = $this->actingAs($user)->get(route('documents.generated-pdf', $documentRequest));

        $response->assertStatus(200);
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_released_clearance_keeps_printing_the_snapshotted_fields(): void
    {
        [$user, $documentRequest] = $this->setupDocument();
        $documentRequest->update([
            'status' => 'approved',
            'approved_by' => $user->id,
            'approved_date' => now(),
        ]);

        $snapshot = app(DocumentTemplateRenderer::class)->snapshot($documentRequest);

        $this->assertSame('168 cm', $snapshot['fields']['height']);
        $this->assertSame('₱120.50', $snapshot['fields']['community_tax_amount']);
        $this->assertSame('June 30, 2027', $snapshot['fields']['valid_until']);

        // A released document prints the captured snapshot, not live edits.
        $documentRequest->update([
            'status' => 'released',
            'released_date' => now(),
            'issued_document_snapshot' => $snapshot,
            'issued_at' => now(),
        ]);
        $documentRequest->resident->update(['height' => '175 cm']);

        $response = $this->actingAs($user)->get(route('documents.preview', $documentRequest));

        $response->assertStatus(200);
        $response->assertSee('168 cm', false);
        $response->assertDontSee('175 cm', false);
    }

    public function test_legacy_released_snapshot_without_fields_still_prints_current_values(): void
    {
        [$user, $documentRequest] = $this->setupDocument();
        $documentRequest->update([
            'status' => 'released',
            'released_date' => now(),
            // Snapshot captured before the renderer stored the resolved fields.
            'issued_document_snapshot' => ['title' => 'BARANGAY CLEARANCE', 'body' => 'Legacy snapshot body.'],
        ]);

        $response = $this->actingAs($user)->get(route('documents.preview', $documentRequest));

        $response->assertStatus(200);
        $response->assertSee('168 cm', false);
        $response->assertSee('CTC-12345', false);
    }

    public function test_other_document_types_keep_the_generic_template_layout(): void
    {
        [$user, $documentRequest] = $this->setupDocument('Certificate of Indigency');

        $response = $this->actingAs($user)->get(route('documents.preview', $documentRequest));

        $response->assertStatus(200);
        $response->assertSee('Dela Cruz, Juan S., 36 years old', false);
        $response->assertSee('12 Rizal Street, Purok 3', false);
        $response->assertDontSee('Left & Right', false);
        $response->assertDontSee('Verified & Checked by:', false);
    }
}