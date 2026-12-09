<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Blotter;
use App\Models\DocumentRequest;
use App\Models\DocumentTemplate;
use App\Models\DocumentType;
use App\Models\Household;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Guards against 500s on any staff/client page. PDF and Excel endpoints are
 * covered by the dedicated document/report tests and are excluded here.
 */
class PageRenderTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, ?int $residentId = null): User
    {
        return User::create([
            'name' => ucfirst($role).' User',
            'email' => $role.uniqid().'@example.com',
            'password' => bcrypt('Password123!'),
            'role' => $role,
            'is_active' => true,
            'resident_id' => $residentId,
        ]);
    }

    public function test_all_staff_pages_render_for_secretary(): void
    {
        $secretary = $this->user('secretary');
        $targetUser = $this->user('captain');

        $household = Household::create(['household_number' => 'HH-001', 'purok' => 'Purok 1', 'created_by' => $secretary->id]);
        $resident = Resident::create([
            'first_name' => 'Juan', 'last_name' => 'Dela Cruz', 'birth_date' => '1990-01-01',
            'gender' => 'male', 'civil_status' => 'single', 'purok' => 'Purok 1', 'phone' => '09171234567',
            'household_id' => $household->id, 'is_household_head' => true, 'created_by' => $secretary->id,
        ]);
        $respondent = Resident::create([
            'first_name' => 'Maria', 'last_name' => 'Clara', 'birth_date' => '1995-01-01',
            'gender' => 'female', 'civil_status' => 'single', 'purok' => 'Purok 1', 'created_by' => $secretary->id,
        ]);
        $type = DocumentType::create(['name' => 'Certificate of Indigency', 'fee_amount' => '0.00', 'processing_days' => 1, 'is_active' => true]);
        $template = DocumentTemplate::create([
            'name' => 'Render Template', 'title' => 'Certificate', 'body' => "Hello\nWorld",
            'is_active' => true, 'created_by' => $secretary->id,
        ]);
        $document = DocumentRequest::create([
            'control_number' => 'DC-2026-9001', 'resident_id' => $resident->id, 'document_type_id' => $type->id,
            'status' => 'pending', 'fee_amount' => '0.00', 'requested_by' => $secretary->id, 'purpose' => 'Aid',
        ]);
        $blotter = Blotter::create([
            'blotter_number' => 'B-2026-9001', 'complainant_id' => $resident->id, 'respondent_id' => $respondent->id,
            'incident_type' => 'Noise', 'incident_date' => '2026-01-01', 'details' => 'Loud.', 'status' => 'pending',
            'created_by' => $secretary->id,
        ]);
        $announcement = Announcement::create([
            'title' => 'Published One', 'body' => 'Body text.', 'category' => 'general',
            'status' => 'published', 'published_at' => now(), 'created_by' => $secretary->id,
        ]);

        foreach ([
            '/dashboard',
            '/residents', '/residents/create', "/residents/{$resident->id}", "/residents/{$resident->id}/edit",
            '/households', '/households/create', "/households/{$household->id}", "/households/{$household->id}/edit",
            '/blotters', '/blotters/create', "/blotters/{$blotter->id}", "/blotters/{$blotter->id}/edit",
            '/announcements', '/announcements/create', "/announcements/{$announcement->id}", "/announcements/{$announcement->id}/edit",
            '/documents', '/documents/create', "/documents/{$document->id}", "/documents/{$document->id}/preview",
            '/document-types', '/document-types/create',
            '/document-templates', '/document-templates/create', "/document-templates/{$template->id}/edit",
            '/reports', '/reports/residents', '/reports/blotters', '/reports/documents',
            '/users', "/users/{$targetUser->id}/edit", '/users-residents-search?q=Juan',
            '/audit-logs', '/notifications',
        ] as $uri) {
            $this->actingAs($secretary)->get($uri)->assertOk("Secretary GET {$uri} should render");
        }
    }

    public function test_client_portal_pages_render_for_linked_client(): void
    {
        $resident = Resident::create([
            'first_name' => 'Juan', 'last_name' => 'Dela Cruz', 'birth_date' => '1990-01-01',
            'gender' => 'male', 'civil_status' => 'single', 'purok' => 'Purok 1',
        ]);
        $client = $this->user('client', $resident->id);
        $type = DocumentType::create(['name' => 'Certificate of Indigency', 'fee_amount' => '0.00', 'processing_days' => 1, 'is_active' => true]);
        $document = DocumentRequest::create([
            'control_number' => 'DC-2026-9002', 'resident_id' => $resident->id, 'document_type_id' => $type->id,
            'status' => 'pending', 'fee_amount' => '0.00', 'requested_by' => $client->id, 'purpose' => 'Aid',
        ]);
        $announcement = Announcement::create([
            'title' => 'Published One', 'body' => 'Body text.', 'category' => 'general',
            'status' => 'published', 'published_at' => now(),
        ]);

        foreach ([
            '/portal', '/portal/requests', '/portal/requests/create', "/portal/requests/{$document->id}",
            '/portal/announcements', "/portal/announcements/{$announcement->id}", '/notifications',
        ] as $uri) {
            $this->actingAs($client)->get($uri)->assertOk("Client GET {$uri} should render");
        }
    }
}
