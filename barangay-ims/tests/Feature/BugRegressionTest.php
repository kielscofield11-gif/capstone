<?php

namespace Tests\Feature;

use App\Models\DocumentRequest;
use App\Models\DocumentTemplate;
use App\Models\DocumentType;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BugRegressionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin User',
            'email' => 'admin-' . uniqid() . '@example.com',
            'password' => bcrypt('password123'),
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function resident(array $overrides = []): Resident
    {
        return Resident::create(array_merge([
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'birth_date' => '1990-01-01',
            'gender' => 'male',
            'civil_status' => 'single',
        ], $overrides));
    }

    public function test_template_display_options_can_be_turned_off(): void
    {
        $template = DocumentTemplate::create([
            'name' => 'Options Template ' . uniqid(),
            'title' => 'Certificate',
            'body' => 'Body',
            'show_control_number' => true,
            'show_fee' => true,
            'show_issue_date' => true,
            'show_resident_photo' => true,
            'show_logo' => true,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin())
            ->put("/document-templates/{$template->id}", [
                'name' => $template->name,
                'title' => 'Certificate',
                'body' => 'Body',
                'show_control_number' => '0',
                'show_fee' => '0',
                'show_issue_date' => '0',
                'show_resident_photo' => '0',
                'show_logo' => '0',
                'is_active' => '0',
            ])
            ->assertRedirect();

        $template->refresh();

        $this->assertFalse($template->show_control_number);
        $this->assertFalse($template->show_fee);
        $this->assertFalse($template->show_issue_date);
        $this->assertFalse($template->show_resident_photo);
        $this->assertFalse($template->show_logo);
        $this->assertFalse($template->is_active);
    }

    public function test_document_type_can_be_deactivated(): void
    {
        $type = DocumentType::create([
            'name' => 'Clearance ' . uniqid(),
            'fee_amount' => 50,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin())
            ->put("/document-types/{$type->id}", [
                'name' => $type->name,
                'fee_amount' => '50.00',
                'is_active' => '0',
            ])
            ->assertRedirect();

        $this->assertFalse($type->refresh()->is_active);
    }

    public function test_replacing_a_template_logo_keeps_files_referenced_by_released_snapshots(): void
    {
        Storage::fake('public');
        $oldLogo = 'document-templates/logos/old.png';
        Storage::disk('public')->put($oldLogo, 'old-logo');

        $template = DocumentTemplate::create([
            'name' => 'Logo Template ' . uniqid(),
            'title' => 'Certificate',
            'body' => 'Body',
            'logo_path' => $oldLogo,
            'is_active' => true,
        ]);

        $resident = $this->resident();
        $type = DocumentType::create([
            'name' => 'Clearance ' . uniqid(),
            'fee_amount' => 50,
            'document_template_id' => $template->id,
        ]);

        DocumentRequest::create([
            'control_number' => 'DC-' . uniqid(),
            'resident_id' => $resident->id,
            'document_type_id' => $type->id,
            'status' => 'released',
            'fee_amount' => 50,
            'issued_document_snapshot' => ['logo_path' => $oldLogo],
        ]);

        $this->actingAs($this->admin())
            ->put("/document-templates/{$template->id}", [
                'name' => $template->name,
                'title' => 'Certificate',
                'body' => 'Body',
                'logo' => UploadedFile::fake()->image('new.png'),
            ])
            ->assertRedirect();

        $this->assertNotSame($oldLogo, $template->refresh()->logo_path);
        Storage::disk('public')->assertExists($oldLogo);
        Storage::disk('public')->assertExists($template->logo_path);
    }

    public function test_replacing_a_logo_shared_with_another_template_keeps_the_file(): void
    {
        Storage::fake('public');
        $sharedLogo = 'document-templates/logos/shared.png';
        Storage::disk('public')->put($sharedLogo, 'shared-logo');

        $template = DocumentTemplate::create([
            'name' => 'First Template ' . uniqid(),
            'title' => 'Certificate',
            'body' => 'Body',
            'logo_path' => $sharedLogo,
            'is_active' => true,
        ]);

        DocumentTemplate::create([
            'name' => 'Second Template ' . uniqid(),
            'title' => 'Certificate',
            'body' => 'Body',
            'logo_path' => $sharedLogo,
            'is_active' => true,
        ]);

        $this->actingAs($this->admin())
            ->put("/document-templates/{$template->id}", [
                'name' => $template->name,
                'title' => 'Certificate',
                'body' => 'Body',
                'logo' => UploadedFile::fake()->image('new.png'),
            ])
            ->assertRedirect();

        Storage::disk('public')->assertExists($sharedLogo);
        Storage::disk('public')->assertExists($template->refresh()->logo_path);
    }

    public function test_array_search_parameters_are_rejected_with_validation_instead_of_500(): void
    {
        $this->actingAs($this->admin());

        foreach (['/residents', '/documents', '/households', '/blotters', '/audit-logs'] as $uri) {
            $this->get($uri . '?search[]=x')
                ->assertRedirect()
                ->assertSessionHasErrors('search');
        }
    }

    public function test_clearing_the_document_fee_sets_it_to_zero(): void
    {
        $resident = $this->resident();
        $type = DocumentType::create([
            'name' => 'Clearance ' . uniqid(),
            'fee_amount' => 50,
        ]);
        $document = DocumentRequest::create([
            'control_number' => 'DC-' . uniqid(),
            'resident_id' => $resident->id,
            'document_type_id' => $type->id,
            'status' => 'pending',
            'fee_amount' => 50,
        ]);

        $this->actingAs($this->admin())
            ->put("/documents/{$document->id}", [
                'resident_id' => $resident->id,
                'document_type_id' => $type->id,
                'fee_amount' => '',
            ])
            ->assertRedirect();

        $this->assertSame(0.0, (float) $document->refresh()->fee_amount);
    }

    public function test_resident_status_pills_appear_in_the_active_filter_summary(): void
    {
        $this->actingAs($this->admin())
            ->get('/residents?senior=1')
            ->assertOk()
            ->assertSee('Active filters:');
    }

    public function test_unassigned_purok_is_labelled_in_the_resident_report(): void
    {
        $this->resident(['last_name' => 'NoPurok', 'purok' => null]);

        $this->actingAs($this->admin())
            ->get('/reports/residents')
            ->assertOk()
            ->assertSee('Unassigned');
    }

    public function test_default_document_template_body_contains_real_newlines(): void
    {
        $template = DocumentTemplate::where('is_default', true)->firstOrFail();

        $this->assertStringContainsString("\n\n", $template->body);
        $this->assertStringNotContainsString('\\n\\n', $template->body);
    }
}
