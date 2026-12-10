<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\ClientProfile;
use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientPortalTest extends TestCase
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

    private function client(Resident $resident = null, bool $active = true): User
    {
        return User::create([
            'name' => 'Juan Dela Cruz',
            'email' => 'client'.uniqid().'@example.com',
            'password' => bcrypt('Password123!'),
            'role' => User::ROLE_CLIENT,
            'is_active' => $active,
            'resident_id' => $resident?->id,
        ]);
    }

    private function documentType(string $name = 'Barangay Clearance', string $fee = '50.00'): DocumentType
    {
        return DocumentType::create([
            'name' => $name,
            'fee_amount' => $fee,
            'processing_days' => 3,
            'is_active' => true,
        ]);
    }

    private static int $controlCounter = 1000;

    private function pendingRequest(User $requester, Resident $resident, DocumentType $type): DocumentRequest
    {
        return DocumentRequest::create([
            'control_number' => 'DC-'.now()->year.'-'.str_pad((string) static::$controlCounter++, 4, '0', STR_PAD_LEFT),
            'resident_id' => $resident->id,
            'document_type_id' => $type->id,
            'status' => 'pending',
            'fee_amount' => $type->fee_amount,
            'requested_by' => $requester->id,
        ]);
    }

    private function clientRegistrationPayload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Juan',
            'middle_name' => 'Santos',
            'last_name' => 'Dela Cruz',
            'gender' => 'male',
            'birth_date' => '1990-05-10',
            'birthplace' => 'Vigan City, Ilocos Sur',
            'civil_status' => 'single',
            'nationality' => 'Filipino',
            'occupation' => 'Teacher',
            'height' => '168 cm',
            'weight' => '62 kg',
            'phone' => '09171234567',
            'purok' => 'Purok 2',
            'street_address' => '123 Mabini St',
            'email' => 'resident'.uniqid().'@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ], $overrides);
    }

    public function test_resident_can_register_and_remains_inactive_until_approved(): void
    {
        $response = $this->post('/portal/register', $this->clientRegistrationPayload());

        $response->assertRedirect(route('login'));

        $user = User::where('role', User::ROLE_CLIENT)->firstOrFail();
        $this->assertFalse((bool) $user->is_active);
        $this->assertNull($user->resident_id);
        $this->assertDatabaseHas('client_profiles', ['user_id' => $user->id, 'last_name' => 'Dela Cruz']);

        // Inactive accounts cannot sign in.
        $login = $this->post('/login', ['email' => $user->email, 'password' => 'Password123!']);
        $login->assertSessionHasErrors('email');
    }

    public function test_secretary_links_resident_and_activates_client_who_then_lands_on_portal(): void
    {
        $secretary = $this->secretary();
        $resident = $this->resident('ClientLink');

        $this->post('/portal/register', $this->clientRegistrationPayload(['last_name' => 'ClientLink']));
        $user = User::where('role', User::ROLE_CLIENT)->firstOrFail();

        // Linking requires the resident to exist and not be linked elsewhere.
        $link = $this->actingAs($secretary)->patch(route('users.link-resident', $user), ['resident_id' => $resident->id]);
        $link->assertRedirect();
        $this->assertSame($resident->id, $user->fresh()->resident_id);

        // Client cannot be activated before linking — link first, then activate.
        $activate = $this->actingAs($secretary)->put(route('users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'role' => 'client',
            'is_active' => '1',
        ]);
        $activate->assertRedirect(route('users.index'));
        $this->assertTrue((bool) $user->fresh()->is_active);

        // Approval notification was delivered.
        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
        ]);
    }

    public function test_activated_client_is_redirected_to_portal_on_login(): void
    {
        $resident = $this->resident('PortalRedirect');
        $user = $this->client($resident, true);

        $login = $this->post('/login', ['email' => $user->email, 'password' => 'Password123!']);
        $login->assertRedirect(route('portal.dashboard'));

        $this->actingAs($user)->get('/portal')->assertOk();
    }

    public function test_client_cannot_be_activated_without_a_linked_resident(): void
    {
        $secretary = $this->secretary();
        $this->post('/portal/register', $this->clientRegistrationPayload());
        $user = User::where('role', User::ROLE_CLIENT)->firstOrFail();

        $response = $this->actingAs($secretary)->put(route('users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'role' => 'client',
            'is_active' => '1',
        ]);

        $response->assertSessionHas('error');
        $this->assertFalse((bool) $user->fresh()->is_active);
    }

    public function test_secretary_can_create_resident_from_client_application(): void
    {
        $secretary = $this->secretary();
        $this->post('/portal/register', $this->clientRegistrationPayload(['last_name' => 'CreatedFromApp']));
        $user = User::where('role', User::ROLE_CLIENT)->firstOrFail();

        $response = $this->actingAs($secretary)->post(route('users.resident-from-application', $user));
        $response->assertRedirect();

        $resident = Resident::where('last_name', 'CreatedFromApp')->first();
        $this->assertNotNull($resident);
        $this->assertSame($resident->id, $user->fresh()->resident_id);
        // Required application fields carry through to the resident record.
        $this->assertSame('Vigan City, Ilocos Sur', $resident->birthplace);
        $this->assertSame('Filipino', $resident->nationality);
        $this->assertSame('Teacher', $resident->occupation);
        $this->assertSame('168 cm', $resident->height);
        $this->assertSame('62 kg', $resident->weight);
    }

    public function test_secretary_can_verify_and_activate_client_from_application_in_one_step(): void
    {
        $secretary = $this->secretary();
        $this->post('/portal/register', $this->clientRegistrationPayload(['last_name' => 'OneStep']));
        $user = User::where('role', User::ROLE_CLIENT)->firstOrFail();
        $this->assertFalse((bool) $user->is_active);
        $this->assertNull($user->resident_id);

        $response = $this->actingAs($secretary)->post(route('users.verify-activate', $user));
        $response->assertRedirect()->assertSessionHas('success');

        // Resident created from the application, linked, and account activated.
        $resident = Resident::where('last_name', 'OneStep')->firstOrFail();
        $this->assertSame('Vigan City, Ilocos Sur', $resident->birthplace);
        $this->assertSame('Teacher', $resident->occupation);
        $this->assertSame($resident->id, $user->fresh()->resident_id);
        $this->assertTrue((bool) $user->fresh()->is_active);
        $this->assertGreaterThanOrEqual(1, $user->fresh()->notifications()->count());

        auth()->logout();
        $this->post('/login', ['email' => $user->email, 'password' => 'Password123!'])
            ->assertRedirect(route('portal.dashboard'));
    }

    public function test_secretary_can_activate_already_linked_client_without_creating_a_resident(): void
    {
        $secretary = $this->secretary();
        $resident = $this->resident('AlreadyLinked');
        $user = $this->client($resident, active: false);

        $this->actingAs($secretary)->post(route('users.verify-activate', $user))
            ->assertRedirect()->assertSessionHas('success');

        $this->assertTrue((bool) $user->fresh()->is_active);
        $this->assertSame($resident->id, $user->fresh()->resident_id);
        $this->assertSame(1, Resident::count());
    }

    public function test_verify_and_activate_guards(): void
    {
        $secretary = $this->secretary();
        $captain = User::create([
            'name' => 'Captain User', 'email' => 'captain'.uniqid().'@example.com',
            'password' => bcrypt('Password123!'), 'role' => 'captain', 'is_active' => true,
        ]);

        // Secretary-only: captain and clients cannot verify/activate accounts.
        $pending = $this->client(null, active: false);
        $this->actingAs($captain)->post(route('users.verify-activate', $pending))->assertForbidden();
        // An inactive client is bounced to login by the active-account guard;
        // an active client gets a 403 from the secretary-only route group.
        $this->actingAs($pending)->post(route('users.verify-activate', $pending))->assertRedirect(route('login'));
        $this->actingAs($this->client(null, active: true))->post(route('users.verify-activate', $pending))->assertForbidden();

        // No linked resident and no application on file: cannot activate.
        $this->actingAs($secretary)->post(route('users.verify-activate', $pending))
            ->assertSessionHas('error');
        $this->assertFalse((bool) $pending->fresh()->is_active);
        $this->assertNull($pending->fresh()->resident_id);

        // Already active: no-op error, and no duplicate resident is created.
        $active = $this->client($this->resident('ActiveOne'), active: true);
        $this->actingAs($secretary)->post(route('users.verify-activate', $active))
            ->assertSessionHas('error');
        $this->assertTrue((bool) $active->fresh()->is_active);
        $this->assertSame(1, Resident::count());

        // Staff accounts are not client verifications.
        $otherSecretary = $this->secretary();
        $this->actingAs($secretary)->post(route('users.verify-activate', $otherSecretary))
            ->assertSessionHas('error');
    }

    public function test_double_linking_a_resident_is_rejected(): void
    {
        $secretary = $this->secretary();
        $resident = $this->resident('Taken');
        $first = $this->client($resident);
        $this->post('/portal/register', $this->clientRegistrationPayload());
        $second = User::where('role', User::ROLE_CLIENT)->whereNull('resident_id')->firstOrFail();

        $response = $this->actingAs($secretary)->patch(route('users.link-resident', $second), ['resident_id' => $resident->id]);
        $response->assertSessionHas('error');
        $this->assertNull($second->fresh()->resident_id);
    }

    public function test_client_can_submit_request_and_only_sees_own_requests(): void
    {
        $resident = $this->resident('Owner');
        $otherResident = $this->resident('Other');
        $client = $this->client($resident);
        $other = $this->client($otherResident);
        $type = $this->documentType();

        $response = $this->actingAs($client)->post('/portal/requests', [
            'document_type_id' => $type->id,
            'purpose' => 'For employment',
        ]);
        $document = DocumentRequest::firstOrFail();

        $this->assertSame($resident->id, $document->resident_id);
        $this->assertSame($client->id, $document->requested_by);
        $this->assertSame('50.00', (string) $document->fee_amount);
        $response->assertRedirect(route('portal.requests.show', $document));

        // Another client cannot view it.
        $this->actingAs($other)->get(route('portal.requests.show', $document))->assertNotFound();

        // Owner can.
        $this->actingAs($client)->get(route('portal.requests.show', $document))->assertOk();
    }

    public function test_client_can_cancel_own_pending_request_but_not_released(): void
    {
        $resident = $this->resident();
        $client = $this->client($resident);
        $type = $this->documentType();

        $pending = $this->pendingRequest($client, $resident, $type);
        $this->actingAs($client)->patch(route('portal.requests.cancel', $pending))->assertRedirect();
        $this->assertSame('cancelled', $pending->fresh()->status);

        $released = $this->pendingRequest($client, $resident, $type);
        $released->update(['status' => 'released', 'released_date' => now()]);
        $this->actingAs($client)->patch(route('portal.requests.cancel', $released));
        $this->assertSame('released', $released->fresh()->status);
    }

    public function test_staff_status_changes_notify_the_linked_client(): void
    {
        $secretary = $this->secretary();
        $resident = $this->resident();
        $client = $this->client($resident);
        $type = $this->documentType();
        $document = $this->pendingRequest($client, $resident, $type);

        $this->actingAs($secretary)->patch(route('documents.approve', $document))->assertRedirect();
        $this->actingAs($secretary)->patch(route('documents.release', $document))->assertRedirect();

        $notifications = $client->fresh()->notifications()->get();
        $this->assertCount(2, $notifications);

        $messages = $notifications->pluck('data')->pluck('message')->implode(' | ');
        $this->assertStringContainsString('been approved', $messages);
        $this->assertStringContainsString('ready for release', $messages);

        // Cancelling a separate pending request notifies too.
        $second = $this->pendingRequest($client, $resident, $type);
        $this->actingAs($secretary)->patch(route('documents.cancel', $second));
        $titles = $client->fresh()->notifications()->get()->pluck('data')->pluck('title');
        $this->assertContains('Request cancelled', $titles);
    }

    public function test_clients_cannot_access_staff_routes(): void
    {
        $client = $this->client($this->resident());

        $this->actingAs($client)->get('/dashboard')->assertForbidden();
        $this->actingAs($client)->get('/residents')->assertForbidden();
        $this->actingAs($client)->get('/documents')->assertForbidden();
        $this->actingAs($client)->get('/reports')->assertForbidden();
        $this->actingAs($client)->get('/users')->assertForbidden();
    }

    public function test_clients_only_see_published_announcements(): void
    {
        $client = $this->client($this->resident());

        Announcement::create([
            'title' => 'Published Advisory',
            'body' => 'Barangay assembly on Sunday.',
            'category' => 'general',
            'status' => Announcement::STATUS_PUBLISHED,
            'published_at' => now(),
            'created_by' => null,
        ]);
        Announcement::create([
            'title' => 'Secret Draft',
            'body' => 'Not visible yet.',
            'category' => 'general',
            'status' => Announcement::STATUS_DRAFT,
            'created_by' => null,
        ]);

        $this->actingAs($client)->get('/portal/announcements')
            ->assertOk()
            ->assertSee('Published Advisory')
            ->assertDontSee('Secret Draft');
    }

    public function test_staff_routes_remain_forbidding_for_clients_who_try_matching_staff_ids(): void
    {
        $client = $this->client($this->resident('Linked'));
        $otherResident = $this->resident('Stranger');
        $type = $this->documentType();
        $othersDocument = $this->pendingRequest($this->secretary(), $otherResident, $type);

        $this->actingAs($client)->get(route('documents.show', $othersDocument))->assertForbidden();
    }
}
