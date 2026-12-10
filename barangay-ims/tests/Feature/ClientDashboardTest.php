<?php

namespace Tests\Feature;

use App\Models\DocumentRequest;
use App\Models\DocumentType;
use App\Models\Resident;
use App\Models\User;
use App\Notifications\DocumentRequestStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientDashboardTest extends TestCase
{
    use RefreshDatabase;

    private static int $counter = 5000;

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

    private function client(?Resident $resident = null): User
    {
        return User::create([
            'name' => 'Juan Dela Cruz',
            'email' => 'client'.uniqid().'@example.com',
            'password' => bcrypt('Password123!'),
            'role' => User::ROLE_CLIENT,
            'is_active' => true,
            'resident_id' => $resident?->id,
        ]);
    }

    private function type(string $name = 'Barangay Clearance'): DocumentType
    {
        return DocumentType::create([
            'name' => $name,
            'fee_amount' => '50.00',
            'processing_days' => 3,
            'is_active' => true,
        ]);
    }

    private function request(User $by, Resident $resident, DocumentType $type, string $status = 'pending', array $extra = []): DocumentRequest
    {
        return DocumentRequest::create(array_merge([
            'control_number' => 'DC-'.now()->year.'-'.str_pad((string) static::$counter++, 4, '0', STR_PAD_LEFT),
            'resident_id' => $resident->id,
            'document_type_id' => $type->id,
            'status' => $status,
            'fee_amount' => $type->fee_amount,
            'requested_by' => $by->id,
            'purpose' => 'For employment',
        ], $extra));
    }

    public function test_dashboard_shows_own_stats_recent_requests_ready_for_pickup_and_notifications(): void
    {
        $resident = $this->resident('DashOwner');
        $otherResident = $this->resident('DashOther');
        $client = $this->client($resident);
        $other = $this->client($otherResident);
        $type = $this->type();

        $pending = $this->request($client, $resident, $type, 'pending');
        $released = $this->request($client, $resident, $type, 'released', ['released_date' => now()]);
        $othersRequest = $this->request($other, $otherResident, $type, 'pending');

        $client->notify(new DocumentRequestStatusNotification('released', $released));
        $other->notify(new DocumentRequestStatusNotification('approved', $othersRequest));

        $response = $this->actingAs($client)->get('/portal');

        $response->assertOk()
            ->assertSee('Resident Portal')
            ->assertSee('Ready for pickup')
            ->assertSee($released->control_number)
            ->assertSee($pending->control_number)
            ->assertSee('Unread Notifications')
            ->assertSee('Document ready for release')
            ->assertDontSee($othersRequest->control_number);

        $response->assertViewHas('unreadNotificationCount', 1);
        $response->assertViewHas('stats', fn ($stats) => $stats['total'] === 2 && $stats['pending'] === 1 && $stats['released'] === 1);
        $response->assertViewHas('readyForPickup', fn ($ready) => $ready->count() === 1 && $ready->first()->id === $released->id);
    }

    public function test_dashboard_notification_click_marks_read_and_redirects_to_request(): void
    {
        $resident = $this->resident();
        $client = $this->client($resident);
        $type = $this->type();
        $document = $this->request($client, $resident, $type, 'approved');

        $client->notify(new DocumentRequestStatusNotification('approved', $document));
        $notification = $client->notifications()->firstOrFail();
        $this->assertNull($notification->read_at);

        $this->actingAs($client)
            ->patch(route('notifications.read', $notification->id))
            ->assertRedirect(route('portal.requests.show', $document));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_unlinked_client_sees_pending_verification_dashboard_with_zero_stats(): void
    {
        $client = $this->client(null);

        $this->actingAs($client)->get('/portal')
            ->assertOk()
            ->assertSee('pending verification')
            ->assertViewHas('stats', fn ($stats) => $stats['total'] === 0);
    }

    public function test_guest_is_redirected_to_login_for_dashboard(): void
    {
        $this->get('/portal')->assertRedirect(route('login'));
    }

    public function test_requests_index_searches_by_control_number_and_document_name_and_shows_counts(): void
    {
        $resident = $this->resident();
        $client = $this->client($resident);
        $clearance = $this->type('Barangay Clearance');
        $indigency = $this->type('Certificate of Indigency');

        $mine = $this->request($client, $resident, $clearance, 'pending');
        $this->request($client, $resident, $indigency, 'approved');
        // Another client's matching request must never leak into search.
        $otherResident = $this->resident('Other');
        $other = $this->client($otherResident);
        $theirs = $this->request($other, $otherResident, $clearance, 'pending');

        $this->actingAs($client)
            ->get(route('portal.requests.index', ['search' => $mine->control_number]))
            ->assertOk()
            ->assertSee($mine->control_number)
            ->assertDontSee($theirs->control_number);

        $this->actingAs($client)
            ->get(route('portal.requests.index', ['search' => 'Indigency']))
            ->assertOk()
            ->assertSee('Certificate of Indigency')
            ->assertDontSee($mine->control_number);

        $this->actingAs($client)
            ->get(route('portal.requests.index'))
            ->assertOk()
            ->assertViewHas('statusCounts', fn ($counts) => $counts[''] === 2 && $counts['pending'] === 1 && $counts['approved'] === 1);
    }

    public function test_notifications_index_filters_unread_only(): void
    {
        $resident = $this->resident();
        $client = $this->client($resident);
        $type = $this->type();
        $document = $this->request($client, $resident, $type, 'approved');

        $client->notify(new DocumentRequestStatusNotification('approved', $document));
        $client->notify(new DocumentRequestStatusNotification('released', $document));
        $client->notifications()->orderBy('created_at')->first()->markAsRead();

        $unreadResponse = $this->actingAs($client)->get(route('notifications.index', ['filter' => 'unread']));

        $unreadResponse->assertOk()
            ->assertSee('Document ready for release')
            ->assertViewHas('unreadCount', 1)
            ->assertViewHas('filter', 'unread')
            // The paginated list itself must contain only the unread item
            // (the header dropdown legitimately shows recent read items too).
            ->assertViewHas('notifications', fn ($list) => $list->count() === 1 && $list->first()->read_at === null);

        $this->actingAs($client)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Document ready for release')
            ->assertSee('Request approved');
    }

    public function test_expected_release_date_accessor_uses_processing_days(): void
    {
        $resident = $this->resident();
        $client = $this->client($resident);
        $type = $this->type(); // 3 processing days
        $document = $this->request($client, $resident, $type, 'pending');

        $this->assertSame(
            $document->created_at->copy()->addDays(3)->toDateString(),
            $document->expected_release_date->toDateString()
        );
        $this->assertFalse($document->is_ready_for_pickup);

        $document->update(['status' => 'released', 'released_date' => now()]);
        $this->assertTrue($document->fresh()->is_ready_for_pickup);
    }
}
