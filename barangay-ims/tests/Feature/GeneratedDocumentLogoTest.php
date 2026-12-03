<?php

namespace Tests\Feature;

use App\Models\DocumentRequest;
use App\Models\DocumentTemplate;
use App\Models\DocumentType;
use App\Models\Resident;
use App\Models\User;
use App\Services\DocumentTemplateRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GeneratedDocumentLogoTest extends TestCase
{
    use RefreshDatabase;

    private function setupDocument(array $options = []): array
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
            'last_name' => 'Dela Cruz',
            'birth_date' => '1990-01-01',
            'gender' => 'male',
            'civil_status' => 'single',
            'photo_path' => 'residents/photos/juan.jpg',
        ]);

        $template = DocumentTemplate::create([
            'name' => 'Clearance Template ' . uniqid(),
            'title' => 'Barangay Clearance',
            'body' => 'This is to certify that {{resident_name}} is a resident.',
            'logo_path' => 'document-templates/logos/barangay-seal.png',
            'show_logo' => $options['show_logo'] ?? true,
            'show_resident_photo' => $options['show_resident_photo'] ?? true,
            'show_control_number' => true,
            'is_active' => true,
            'is_default' => true,
        ]);

        $documentType = DocumentType::create([
            'name' => 'Barangay Clearance ' . uniqid(),
            'fee_amount' => 50.00,
            'document_template_id' => $template->id,
        ]);

        $documentRequest = DocumentRequest::create([
            'control_number' => 'REQ-' . strtoupper(uniqid()),
            'resident_id' => $resident->id,
            'document_type_id' => $documentType->id,
            'status' => 'pending',
            'fee_amount' => 50.00,
            'purpose' => 'Employment',
        ]);

        return [$user, $documentRequest, $template, $resident];
    }

    public function test_preview_renders_http_asset_urls_for_logo_and_photo(): void
    {
        [$user, $documentRequest] = $this->setupDocument();

        $response = $this->actingAs($user)->get(route('documents.preview', $documentRequest));

        $response->assertStatus(200);
        $expectedLogoUrl = asset('storage/document-templates/logos/barangay-seal.png');
        $expectedPhotoUrl = asset('storage/residents/photos/juan.jpg');

        $response->assertSee($expectedLogoUrl, false);
        $response->assertSee($expectedPhotoUrl, false);
        $response->assertDontSee(Storage::disk('public')->path('document-templates/logos/barangay-seal.png'), false);
    }

    public function test_pdf_view_renders_local_filesystem_paths_for_dompdf(): void
    {
        [$user, $documentRequest, $template, $resident] = $this->setupDocument();

        $renderer = app(DocumentTemplateRenderer::class);
        $rendered = $renderer->render($documentRequest);

        $viewHtml = view('documents.generated-pdf', [
            'document' => $documentRequest,
            'rendered' => $rendered,
            'isPdf' => true,
        ])->render();

        $expectedLogoPath = Storage::disk('public')->path('document-templates/logos/barangay-seal.png');
        $expectedPhotoPath = Storage::disk('public')->path('residents/photos/juan.jpg');
        $httpLogoUrl = asset('storage/document-templates/logos/barangay-seal.png');

        $this->assertStringContainsString($expectedLogoPath, $viewHtml);
        $this->assertStringContainsString($expectedPhotoPath, $viewHtml);
        $this->assertStringNotContainsString($httpLogoUrl, $viewHtml);
    }

    public function test_pdf_route_downloads_pdf_successfully(): void
    {
        [$user, $documentRequest] = $this->setupDocument();

        $response = $this->actingAs($user)->get(route('documents.generated-pdf', $documentRequest));

        $response->assertStatus(200);
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }
}
