<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\Resident;
use App\Models\User;
use App\Services\ReminderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EdgeCaseRegressionTest extends TestCase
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

    private function resident(array $overrides = []): Resident
    {
        return Resident::create(array_merge([
            'first_name' => 'Juan', 'last_name' => 'Dela Cruz '.uniqid(),
            'birth_date' => '1990-01-01', 'gender' => 'male', 'civil_status' => 'single',
        ], $overrides));
    }

    public function test_login_with_array_password_is_validation_error_not_500(): void
    {
        $this->user('secretary');

        $this->post('/login', ['email' => 'secretary@example.com', 'password' => ['x']])
            ->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_scheduler_endpoint_with_array_token_is_404_not_500(): void
    {
        config(['deploy.scheduler_token' => 'test-scheduler-token']);

        $this->get('/scheduler/run?token[]=x')->assertNotFound();
    }

    public function test_senior_filter_with_zero_value_does_not_filter(): void
    {
        $senior = $this->resident(['first_name' => 'Senior', 'is_senior' => true]);
        $regular = $this->resident(['first_name' => 'Regular', 'is_senior' => false]);

        $this->actingAs($this->user('secretary'))
            ->get('/residents?senior=0')
            ->assertOk()
            ->assertSee($senior->full_name)
            ->assertSee($regular->full_name);
    }

    public function test_cancelled_document_cannot_be_previewed_or_downloaded(): void
    {
        $secretary = $this->user('secretary');
        $type = DocumentType::create(['name' => 'Cert '.uniqid(), 'fee_amount' => '0.00', 'is_active' => true]);
        $document = DocumentRequest::create([
            'control_number' => 'DC-CXL-1', 'resident_id' => $this->resident()->id, 'document_type_id' => $type->id,
            'status' => 'cancelled', 'fee_amount' => '0.00', 'requested_by' => $secretary->id,
        ]);

        $this->actingAs($secretary)->get("/documents/{$document->id}/preview")->assertForbidden();
        $this->actingAs($secretary)->get("/documents/{$document->id}/pdf")->assertForbidden();
    }

    public function test_resident_linked_to_a_client_account_cannot_be_deleted(): void
    {
        $secretary = $this->user('secretary');
        $resident = $this->resident();
        $this->user('client', $resident->id);

        $this->actingAs($secretary)->delete("/residents/{$resident->id}")
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('residents', ['id' => $resident->id]);
    }

    public function test_portal_cancellation_writes_an_audit_log_entry(): void
    {
        $resident = $this->resident();
        $client = $this->user('client', $resident->id);
        $type = DocumentType::create(['name' => 'Cert '.uniqid(), 'fee_amount' => '0.00', 'is_active' => true]);
        $document = DocumentRequest::create([
            'control_number' => 'DC-PORTAL-1', 'resident_id' => $resident->id, 'document_type_id' => $type->id,
            'status' => 'pending', 'fee_amount' => '0.00', 'requested_by' => $client->id,
        ]);

        $this->actingAs($client)->patch(route('portal.requests.cancel', $document))->assertRedirect();
        $this->assertSame('cancelled', $document->fresh()->status);

        $log = AuditLog::where('model_type', DocumentRequest::class)
            ->where('model_id', $document->id)
            ->where('action', 'cancelled')
            ->first();

        $this->assertNotNull($log, 'Portal cancellation produced no audit log entry');
        $this->assertSame('cancelled', $log->new_values['status'] ?? null);
        $this->assertSame('pending', $log->old_values['status'] ?? null);
    }

    public function test_announcement_audit_captures_title_change_when_publishing_in_same_submit(): void
    {
        $secretary = $this->user('secretary');
        $announcement = Announcement::create([
            'title' => 'Old Title', 'body' => 'Body.', 'category' => 'general',
            'status' => 'draft', 'created_by' => $secretary->id,
        ]);

        $this->actingAs($secretary)->put("/announcements/{$announcement->id}", [
            'title' => 'New Title', 'body' => 'Body.', 'category' => 'general', 'action_publish' => '1',
        ])->assertRedirect(route('announcements.index'));

        $log = AuditLog::where('model_type', Announcement::class)
            ->where('model_id', $announcement->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($log);
        $this->assertSame('New Title', $log->new_values['title'] ?? null);
        $this->assertSame('published', $log->new_values['status'] ?? null);
    }

    public function test_birth_date_before_1900_is_rejected_by_validation(): void
    {
        $this->actingAs($this->user('secretary'))->post('/residents', [
            'first_name' => 'Ancient', 'last_name' => 'Person', 'birth_date' => '0999-01-01',
            'birthplace' => 'Vigan City, Ilocos Sur',
            'gender' => 'male', 'civil_status' => 'single', 'nationality' => 'Filipino',
            'occupation' => 'Teacher', 'height' => '168 cm', 'weight' => '62 kg', 'phone' => '09171234567',
            'purok' => 'Purok 1', 'street_address' => '1 St',
        ])->assertSessionHasErrors('birth_date');

        $this->assertDatabaseMissing('residents', ['last_name' => 'Person']);
    }

    public function test_form_redisplays_after_array_field_submission_instead_of_500(): void
    {
        $secretary = $this->user('secretary');

        $this->actingAs($secretary)->post('/residents', [
            'first_name' => ['x'], 'last_name' => 'Reyes', 'birth_date' => '2000-01-01',
            'birthplace' => 'Vigan City, Ilocos Sur',
            'gender' => 'female', 'civil_status' => 'single', 'nationality' => 'Filipino',
            'occupation' => 'Teacher', 'height' => '168 cm', 'weight' => '62 kg', 'phone' => '09171234567',
            'purok' => 'Purok 1', 'street_address' => '2 St',
        ])->assertSessionHasErrors('first_name');

        $this->actingAs($secretary)->get('/residents/create')
            ->assertOk()
            ->assertSee('first name'); // validation summary renders, no TypeError
    }

    public function test_reminder_due_classification_matches_portal_expected_release(): void
    {
        $this->travelTo(Carbon::parse('2026-01-02 07:00:00'));

        $secretary = $this->user('secretary');
        $type = DocumentType::create([
            'name' => 'Cert '.uniqid(), 'fee_amount' => '0.00', 'processing_days' => 1, 'is_active' => true,
        ]);
        $document = DocumentRequest::create([
            'control_number' => 'DC-REM-1', 'resident_id' => $this->resident()->id, 'document_type_id' => $type->id,
            'status' => 'pending', 'fee_amount' => '0.00', 'requested_by' => $secretary->id,
        ]);
        // Created Jan 1 at 15:00 with 1 processing day: expected release is
        // Jan 2 15:00 (as the portal shows), so the Jan 2 07:00 reminder run
        // must still classify it as pending, not overdue.
        $document->forceFill(['created_at' => '2026-01-01 15:00:00', 'updated_at' => '2026-01-01 15:00:00'])->saveQuietly();

        app(ReminderService::class)->generate();

        $categories = DB::table('notifications')->pluck('data')
            ->map(fn ($data) => json_decode($data, true)['category'] ?? null)
            ->filter()
            ->all();

        $this->assertContains('document_pending', $categories);
        $this->assertNotContains('document_overdue', $categories);
    }
}
