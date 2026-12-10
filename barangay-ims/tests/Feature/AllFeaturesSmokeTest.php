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
use App\Notifications\DocumentRequestStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Coverage for features the earlier suites only touched lightly: the
 * household/blotter/document exports, notification read-all, announcement
 * unpublish/update, household & blotter delete guards, document-type and
 * document-template CRUD, user link/unlink/destroy, the document status
 * flow guards, the reports/audit role matrix, and the reminders command.
 */
class AllFeaturesSmokeTest extends TestCase
{
    use RefreshDatabase;

    private static int $seq = 7000;

    private function user(string $role, ?int $residentId = null, bool $active = true): User
    {
        return User::create([
            'name' => ucfirst($role).' User '.static::$seq,
            'email' => $role.(static::$seq++).'@example.com',
            'password' => bcrypt('Password123!'),
            'role' => $role,
            'is_active' => $active,
            'resident_id' => $residentId,
        ]);
    }

    private function resident(array $over = []): Resident
    {
        return Resident::create(array_merge([
            'first_name' => 'Juan', 'last_name' => 'Dela'.static::$seq, 'birth_date' => '1990-01-01',
            'gender' => 'male', 'civil_status' => 'single', 'purok' => 'Purok 1',
        ], $over));
    }

    private function type(string $name): DocumentType
    {
        return DocumentType::create(['name' => $name, 'fee_amount' => '10.00', 'processing_days' => 1, 'is_active' => true]);
    }

    private function doc(User $by, Resident $r, DocumentType $t, string $status = 'pending'): DocumentRequest
    {
        return DocumentRequest::create([
            'control_number' => 'DC-'.now()->year.'-'.str_pad((string) static::$seq++, 4, '0', STR_PAD_LEFT),
            'resident_id' => $r->id, 'document_type_id' => $t->id, 'status' => $status,
            'fee_amount' => '10.00', 'requested_by' => $by->id, 'purpose' => 'Aid',
        ]);
    }

    public function test_all_exports_work_and_are_forbidden_for_clients(): void
    {
        $sec = $this->user('secretary');
        $cap = $this->user('captain');
        $r = $this->resident();
        $r2 = $this->resident(['first_name' => 'Maria']);
        $hh = Household::create(['household_number' => 'HH-SMOKE-1', 'purok' => 'Purok 1', 'street_address' => '1 St', 'created_by' => $sec->id]);
        $t = $this->type('Smoke Clearance');
        $this->doc($sec, $r, $t);
        Blotter::create(['blotter_number' => 'B-SMOKE-1', 'complainant_id' => $r->id, 'respondent_id' => $r2->id,
            'incident_type' => 'Noise', 'incident_date' => '2026-01-01', 'details' => 'x', 'status' => 'pending', 'created_by' => $sec->id]);

        foreach ([
            '/exports/residents/excel', '/exports/residents/pdf',
            '/exports/households/excel',
            '/exports/blotters/excel', '/exports/blotters/pdf',
            '/exports/documents/excel', '/exports/documents/pdf',
        ] as $uri) {
            $this->actingAs($sec)->get($uri)->assertOk("secretary {$uri}");
            $this->actingAs($cap)->get($uri)->assertOk("captain {$uri}");
        }

        foreach (['/exports/residents/pdf', '/exports/blotters/pdf', '/exports/documents/pdf'] as $uri) {
            $resp = $this->actingAs($sec)->get($uri);
            $this->assertStringStartsWith('%PDF', $resp->getContent(), "{$uri} should be a real PDF");
        }

        // Invalid filter values are validation errors, not 500s.
        $this->actingAs($sec)->get('/exports/blotters/excel?status=bogus')->assertSessionHasErrors('status');
        $this->actingAs($sec)->get('/exports/documents/pdf?date_from=2026-02-01&date_to=2026-01-01')->assertSessionHasErrors('date_to');

        $clientResident = $r;
        $client = $this->user('client', $clientResident->id);
        $this->actingAs($client)->get('/exports/residents/excel')->assertForbidden();
        $this->actingAs($client)->get('/exports/documents/pdf')->assertForbidden();
    }

    public function test_notifications_read_all_and_ownership(): void
    {
        $r = $this->resident();
        $client = $this->user('client', $r->id);
        $other = $this->user('client', $this->resident()->id);
        $t = $this->type('Smoke Type');
        $doc = $this->doc($client, $r, $t, 'approved');
        $client->notify(new DocumentRequestStatusNotification('approved', $doc));
        $client->notify(new DocumentRequestStatusNotification('released', $doc));
        $other->notify(new DocumentRequestStatusNotification('approved', $doc));

        $this->actingAs($client)->patch(route('notifications.read-all'))->assertRedirect();
        $this->assertSame(0, $client->unreadNotifications()->count());
        // Other user's notifications untouched.
        $this->assertSame(1, $other->unreadNotifications()->count());

        $othersNotification = $other->notifications()->first();
        $this->actingAs($client)->patch(route('notifications.read', $othersNotification->id))->assertNotFound();
        $this->assertNull($othersNotification->fresh()->read_at);

        $this->actingAs($client)->get('/notifications?filter=bogus')->assertSessionHasErrors('filter');
    }

    public function test_announcement_update_and_unpublish(): void
    {
        $sec = $this->user('secretary');
        $cap = $this->user('captain');
        $a = Announcement::create(['title' => 'Old', 'body' => 'B', 'category' => 'general',
            'status' => 'published', 'published_at' => now(), 'created_by' => $sec->id]);

        $this->actingAs($sec)->patch(route('announcements.unpublish', $a))->assertRedirect();
        $this->assertSame('archived', $a->fresh()->status);

        // Only the secretary may publish/unpublish.
        $this->actingAs($cap)->patch(route('announcements.unpublish', $a))->assertForbidden();

        $this->actingAs($sec)->put(route('announcements.update', $a), [
            'title' => 'New Title', 'body' => 'New body', 'category' => 'general',
        ])->assertRedirect(route('announcements.index'));
        $this->assertSame('New Title', $a->fresh()->title);

        $this->actingAs($sec)->put(route('announcements.update', $a), [
            'title' => '', 'body' => '', 'category' => 'bogus',
        ])->assertSessionHasErrors(['title', 'body', 'category']);
    }

    public function test_household_update_and_destroy_guards(): void
    {
        $sec = $this->user('secretary');
        $hh = Household::create(['household_number' => 'HH-SMOKE-2', 'purok' => 'Purok 1', 'street_address' => '1 St', 'created_by' => $sec->id]);
        $r = $this->resident(['household_id' => $hh->id]);

        // Cannot deactivate with residents.
        $this->actingAs($sec)->put(route('households.update', $hh), [
            'household_number' => 'HH-SMOKE-2', 'purok' => 'Purok 2', 'street_address' => '2 St', 'is_active' => 0,
        ])->assertSessionHas('error');
        $this->assertTrue((bool) $hh->fresh()->is_active);

        // Cannot delete with residents.
        $this->actingAs($sec)->delete(route('households.destroy', $hh))->assertSessionHas('error');
        $this->assertDatabaseHas('households', ['id' => $hh->id]);

        // Normal update works.
        $this->actingAs($sec)->put(route('households.update', $hh), [
            'household_number' => 'HH-SMOKE-2B', 'purok' => 'Purok 3', 'street_address' => '3 St', 'is_active' => 1,
        ])->assertRedirect(route('households.index'));
        $this->assertDatabaseHas('households', ['household_number' => 'HH-SMOKE-2B', 'purok' => 'Purok 3']);

        // Empty household can be deleted.
        $empty = Household::create(['household_number' => 'HH-SMOKE-3', 'purok' => 'Purok 1', 'street_address' => 'x', 'created_by' => $sec->id]);
        $this->actingAs($sec)->delete(route('households.destroy', $empty))->assertRedirect(route('households.index'));
        $this->assertDatabaseMissing('households', ['id' => $empty->id]);
    }

    public function test_blotter_update_resolve_and_destroy_guards(): void
    {
        $sec = $this->user('secretary');
        $r1 = $this->resident();
        $r2 = $this->resident(['first_name' => 'Maria']);
        $b = Blotter::create(['blotter_number' => 'B-SMOKE-2', 'complainant_id' => $r1->id, 'respondent_id' => $r2->id,
            'incident_type' => 'Noise', 'incident_date' => '2026-01-01', 'details' => 'x', 'status' => 'pending', 'created_by' => $sec->id]);

        $payload = ['complainant_id' => $r1->id, 'respondent_id' => $r2->id, 'incident_type' => 'Noise',
            'incident_date' => '2026-01-01', 'details' => 'x', 'status' => 'resolved', 'resolution' => 'Settled'];

        $this->actingAs($sec)->put(route('blotters.update', $b), $payload)->assertRedirect(route('blotters.index'));
        $this->assertSame('resolved', $b->fresh()->status);

        // Resolved: edit page redirects away, update + delete are refused.
        $this->actingAs($sec)->get(route('blotters.edit', $b))->assertRedirect(route('blotters.show', $b));
        $this->actingAs($sec)->put(route('blotters.update', $b), $payload)->assertSessionHas('error');
        $this->actingAs($sec)->delete(route('blotters.destroy', $b))->assertSessionHas('error');
        $this->assertDatabaseHas('blotters', ['id' => $b->id]);

        // Pending: can be deleted.
        $b2 = Blotter::create(['blotter_number' => 'B-SMOKE-3', 'complainant_id' => $r1->id, 'respondent_id' => $r2->id,
            'incident_type' => 'Noise', 'incident_date' => '2026-01-01', 'details' => 'x', 'status' => 'pending', 'created_by' => $sec->id]);
        $this->actingAs($sec)->delete(route('blotters.destroy', $b2))->assertRedirect(route('blotters.index'));
        $this->assertDatabaseMissing('blotters', ['id' => $b2->id]);

        // Resolving without resolution text is rejected.
        $b3 = Blotter::create(['blotter_number' => 'B-SMOKE-4', 'complainant_id' => $r1->id, 'respondent_id' => $r2->id,
            'incident_type' => 'Noise', 'incident_date' => '2026-01-01', 'details' => 'x', 'status' => 'pending', 'created_by' => $sec->id]);
        $p = $payload; unset($p['resolution']);
        $this->actingAs($sec)->put(route('blotters.update', $b3), $p)->assertSessionHasErrors('resolution');
    }

    public function test_document_type_store_and_destroy_guards(): void
    {
        $sec = $this->user('secretary');
        $cap = $this->user('captain');

        $this->actingAs($sec)->post(route('document-types.store'), [
            'name' => 'Smoke Cert', 'fee_amount' => '25.00', 'processing_days' => 2,
        ])->assertRedirect(route('document-types.index'));
        $type = DocumentType::where('name', 'Smoke Cert')->firstOrFail();

        $this->actingAs($sec)->post(route('document-types.store'), [
            'name' => 'Smoke Cert', 'fee_amount' => '25.00',
        ])->assertSessionHasErrors('name');

        $this->actingAs($sec)->post(route('document-types.store'), [
            'name' => 'Bad Fee', 'fee_amount' => '25.555',
        ])->assertSessionHasErrors('fee_amount');

        // Used type cannot be deleted; unused can; captain… (policy record only).
        $r = $this->resident();
        $this->doc($sec, $r, $type);
        $this->actingAs($sec)->delete(route('document-types.destroy', $type))->assertSessionHas('error');
        $this->assertDatabaseHas('document_types', ['id' => $type->id]);

        $unused = $this->type('Smoke Unused');
        $this->actingAs($sec)->delete(route('document-types.destroy', $unused))->assertRedirect(route('document-types.index'));
        $this->assertDatabaseMissing('document_types', ['id' => $unused->id]);

        // Document types are secretary-managed reference data.
        $this->actingAs($cap)->post(route('document-types.store'), ['name' => 'Cap Type', 'fee_amount' => '1.00'])->assertForbidden();
    }

    public function test_document_template_store_update_and_role_gate(): void
    {
        $sec = $this->user('secretary');
        $cap = $this->user('captain');
        $t = $this->type('Template Smoke Type');

        $this->actingAs($sec)->post(route('document-templates.store'), [
            'name' => 'Smoke Template', 'title' => 'Certificate', 'body' => 'Hello {{resident_name}}',
            'is_active' => 1, 'document_type_ids' => [$t->id],
        ])->assertRedirect();
        $template = DocumentTemplate::where('name', 'Smoke Template')->firstOrFail();
        $this->assertSame($template->id, $t->fresh()->document_template_id);

        $this->actingAs($sec)->put(route('document-templates.update', $template), [
            'name' => 'Smoke Template Renamed', 'title' => 'Certificate 2', 'body' => 'Hello again', 'is_active' => 1,
        ])->assertRedirect();
        $this->assertSame('Smoke Template Renamed', $template->fresh()->name);
        $this->assertNull($t->fresh()->document_template_id);

        $this->actingAs($cap)->get(route('document-templates.index'))->assertForbidden();
        $this->actingAs($cap)->post(route('document-templates.store'), [
            'name' => 'Cap Template', 'body' => 'x',
        ])->assertForbidden();

        $this->actingAs($sec)->post(route('document-templates.store'), [
            'name' => '', 'title' => '', 'body' => '',
        ])->assertSessionHasErrors(['name', 'title', 'body']);
    }

    public function test_users_unlink_search_and_destroy_guards(): void
    {
        $sec = $this->user('secretary');
        $r = $this->resident(['last_name' => 'Searchable']);
        $this->resident(['last_name' => 'LinkedOne']);
        $linkedResident = Resident::where('last_name', 'LinkedOne')->firstOrFail();

        $client = $this->user('client', null, false);
        // search excludes already-linked residents
        $otherClient = $this->user('client', $linkedResident->id, false);
        $resp = $this->actingAs($sec)->getJson(route('users.residents.search', ['q' => 'Searchable']));
        $resp->assertOk()->assertJsonFragment(['id' => $r->id]);
        $resp2 = $this->actingAs($sec)->getJson(route('users.residents.search', ['q' => 'LinkedOne']));
        $this->assertCount(0, $resp2->json());

        // Link then unlink (must be inactive to unlink).
        $this->actingAs($sec)->patch(route('users.link-resident', $client), ['resident_id' => $r->id])->assertRedirect();
        $this->assertSame($r->id, $client->fresh()->resident_id);
        $this->actingAs($sec)->delete(route('users.unlink-resident', $client))->assertRedirect();
        $this->assertNull($client->fresh()->resident_id);

        // Active client cannot be unlinked.
        $active = $this->user('client', $r->id, true);
        $this->actingAs($sec)->delete(route('users.unlink-resident', $active))->assertSessionHas('error');
        $this->assertSame($r->id, $active->fresh()->resident_id);

        // Unlink routes are secretary-only, and cannot delete self / last secretary.
        $cap = $this->user('captain');
        $this->actingAs($cap)->get(route('users.index'))->assertForbidden();
        $this->actingAs($sec)->delete(route('users.destroy', $sec))->assertSessionHas('error');
        $victim = $this->user('captain');
        $this->actingAs($sec)->delete(route('users.destroy', $victim))->assertRedirect(route('users.index'));
        $this->assertDatabaseMissing('users', ['id' => $victim->id]);
    }

    public function test_document_status_flow_guards(): void
    {
        $sec = $this->user('secretary');
        $r = $this->resident();
        $t = $this->type('Flow Type');
        $doc = $this->doc($sec, $r, $t, 'pending');

        // Release before approve is refused.
        $this->actingAs($sec)->patch(route('documents.release', $doc))->assertSessionHas('error');
        $this->assertSame('pending', $doc->fresh()->status);

        $this->actingAs($sec)->patch(route('documents.approve', $doc))->assertRedirect();
        $this->assertSame('approved', $doc->fresh()->status);

        // Double-approve refused.
        $this->actingAs($sec)->patch(route('documents.approve', $doc))->assertSessionHas('error');

        $this->actingAs($sec)->patch(route('documents.release', $doc))->assertRedirect();
        $this->assertSame('released', $doc->fresh()->status);
        $this->assertNotNull($doc->fresh()->issued_document_snapshot);

        // Released cannot be cancelled.
        $this->actingAs($sec)->patch(route('documents.cancel', $doc))->assertSessionHas('error');
        $this->assertSame('released', $doc->fresh()->status);

        // Store via staff form.
        $this->actingAs($sec)->post(route('documents.store'), [
            'resident_id' => $r->id, 'document_type_id' => $t->id, 'purpose' => 'Employment',
        ])->assertRedirect();
        $this->assertDatabaseHas('document_requests', ['resident_id' => $r->id, 'purpose' => 'Employment', 'status' => 'pending']);
    }

    public function test_reports_and_audit_pages_for_each_role(): void
    {
        $sec = $this->user('secretary');
        $cap = $this->user('captain');
        $client = $this->user('client', $this->resident()->id);

        foreach (['/reports', '/reports/residents', '/reports/blotters', '/reports/documents'] as $uri) {
            $this->actingAs($sec)->get($uri)->assertOk("sec {$uri}");
            $this->actingAs($cap)->get($uri)->assertOk("cap {$uri}");
            $this->actingAs($client)->get($uri)->assertForbidden("client {$uri}");
        }

        $this->actingAs($sec)->get('/audit-logs')->assertOk();
        $this->actingAs($cap)->get('/audit-logs')->assertForbidden();
        $this->actingAs($client)->get('/audit-logs')->assertForbidden();

        // Audit log has entries for mutations made above (household create).
        Household::create(['household_number' => 'HH-SMOKE-AUDIT', 'purok' => 'P1', 'street_address' => 'x', 'created_by' => $sec->id]);
        $this->actingAs($sec)->post(route('households.store'), [
            'household_number' => 'HH-SMOKE-AUDIT2', 'purok' => 'P1', 'street_address' => 'y',
        ])->assertRedirect();
        $this->actingAs($sec)->get('/audit-logs')->assertOk()->assertSee('HH-SMOKE-AUDIT2');
    }

    public function test_resident_destroy_for_unlinked_resident(): void
    {
        $sec = $this->user('secretary');
        $r = $this->resident();
        // Unlinked resident: delete works (already covered for linked in EdgeCase).
        $this->actingAs($sec)->delete(route('residents.destroy', $r))->assertRedirect(route('residents.index'));
        // Residents are soft-deleted.
        $this->assertSoftDeleted('residents', ['id' => $r->id]);
        $this->assertNull(Resident::find($r->id));
    }

    public function test_reminders_command_generates_and_is_idempotent(): void
    {
        $sec = $this->user('secretary');
        $cap = $this->user('captain');
        $r = $this->resident();
        $r2 = $this->resident(['first_name' => 'Maria']);
        $t = $this->type('Reminder Type'); // 1 processing day
        $doc = $this->doc($sec, $r, $t, 'pending');
        $doc->forceFill(['created_at' => now()->subDays(5)])->save();
        Blotter::create(['blotter_number' => 'B-SMOKE-REM', 'complainant_id' => $r->id, 'respondent_id' => $r2->id,
            'incident_type' => 'Noise', 'incident_date' => today()->toDateString(), 'details' => 'x', 'status' => 'hearing',
            'hearing_date' => today()->addDay()->toDateString(), 'created_by' => $sec->id]);

        $this->artisan('reminders:generate')->assertSuccessful();
        // Secretary + captain each get: 1 overdue document + 1 hearing reminder.
        $this->assertSame(2, $sec->unreadNotifications()->count());
        $this->assertSame(2, $cap->unreadNotifications()->count());
        $data = $sec->unreadNotifications()->get()->map(fn ($n) => $n->data['category'])->all();
        $this->assertContains('document_overdue', $data);
        $this->assertContains('blotter_hearing', $data);

        // Second run the same day creates nothing new.
        $this->artisan('reminders:generate')->assertSuccessful();
        $this->assertSame(2, $sec->unreadNotifications()->count());
    }

    public function test_guest_guards_and_health(): void
    {
        foreach (['/dashboard', '/residents', '/households', '/blotters', '/documents', '/reports', '/notifications', '/users', '/audit-logs', '/exports/residents/excel'] as $uri) {
            $this->get($uri)->assertRedirect(route('login'));
        }
        $this->get('/up')->assertOk();
    }
}
