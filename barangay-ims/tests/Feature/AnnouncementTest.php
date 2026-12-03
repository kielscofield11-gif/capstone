<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    private function activeUser(string $role): User
    {
        return User::create([
            'name' => ucfirst($role).' User',
            'email' => $role.uniqid().'@example.com',
            'password' => bcrypt('password123'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_secretary_can_create_a_draft_announcement(): void
    {
        $user = $this->activeUser('secretary');

        $response = $this->actingAs($user)->post('/announcements', [
            'title' => 'Water interruption',
            'body' => 'Water will be interrupted on Friday.',
            'category' => 'notice',
        ]);

        $response->assertRedirect('/announcements');
        $this->assertDatabaseHas('announcements', [
            'title' => 'Water interruption',
            'status' => 'draft',
            'created_by' => $user->id,
        ]);
    }

    public function test_editor_can_publish_immediately_from_the_form(): void
    {
        $user = $this->activeUser('secretary');

        $this->actingAs($user)->post('/announcements', [
            'title' => 'Barangay assembly',
            'body' => 'Assembly on Saturday at the covered court.',
            'category' => 'event',
            'action_publish' => '1',
        ]);

        $this->assertDatabaseHas('announcements', [
            'title' => 'Barangay assembly',
            'status' => 'published',
        ]);
    }

    public function test_captain_cannot_publish_even_when_flag_is_sent(): void
    {
        $user = $this->activeUser('captain');

        $this->actingAs($user)->post('/announcements', [
            'title' => 'Captain note',
            'body' => 'The captain should not be able to publish.',
            'category' => 'general',
            'action_publish' => '1',
        ]);

        $this->assertDatabaseHas('announcements', [
            'title' => 'Captain note',
            'status' => 'draft',
        ]);
    }

    public function test_secretary_can_publish_a_draft(): void
    {
        $author = $this->activeUser('captain');
        $secretary = $this->activeUser('secretary');
        $announcement = Announcement::create([
            'title' => 'Draft post',
            'body' => 'A draft announcement body.',
            'category' => 'general',
            'status' => 'draft',
            'created_by' => $author->id,
        ]);

        $this->actingAs($secretary)
            ->patch("/announcements/{$announcement->id}/publish")
            ->assertRedirect();

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'status' => 'published',
        ]);
    }

    public function test_captain_cannot_publish_a_draft(): void
    {
        $author = $this->activeUser('captain');
        $captain = $this->activeUser('captain');
        $announcement = Announcement::create([
            'title' => 'Draft post',
            'body' => 'A draft announcement body.',
            'category' => 'general',
            'status' => 'draft',
            'created_by' => $author->id,
        ]);

        $this->actingAs($captain)
            ->patch("/announcements/{$announcement->id}/publish")
            ->assertForbidden();

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'status' => 'draft',
        ]);
    }

    public function test_published_announcements_appear_on_the_dashboard(): void
    {
        Announcement::create([
            'title' => 'Road repair advisory',
            'body' => 'Purok 3 road repair starts Monday.',
            'category' => 'notice',
            'status' => 'published',
            'published_at' => now(),
        ]);
        Announcement::create([
            'title' => 'Hidden draft',
            'body' => 'This should not appear on the dashboard.',
            'category' => 'general',
            'status' => 'draft',
        ]);
        $secretary = $this->activeUser('secretary');

        $this->actingAs($secretary)->get('/dashboard')
            ->assertOk()
            ->assertSee('Road repair advisory')
            ->assertDontSee('Hidden draft');
    }

    public function test_archived_announcements_are_hidden_from_the_dashboard(): void
    {
        Announcement::create([
            'title' => 'Old advisory',
            'body' => 'No longer relevant.',
            'category' => 'general',
            'status' => 'archived',
            'published_at' => now(),
        ]);
        $secretary = $this->activeUser('secretary');

        $this->actingAs($secretary)->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Old advisory');
    }

    public function test_only_secretary_can_delete_an_announcement(): void
    {
        $author = $this->activeUser('captain');
        $secretary = $this->activeUser('secretary');
        $announcement = Announcement::create([
            'title' => 'To be deleted',
            'body' => 'Delete me.',
            'category' => 'general',
            'status' => 'draft',
            'created_by' => $author->id,
        ]);

        $this->actingAs($author)
            ->delete("/announcements/{$announcement->id}")
            ->assertForbidden();

        $this->actingAs($secretary)
            ->delete("/announcements/{$announcement->id}")
            ->assertRedirect('/announcements');

        $this->assertSoftDeleted('announcements', ['id' => $announcement->id]);
    }

    public function test_create_validates_required_fields(): void
    {
        $user = $this->activeUser('secretary');

        $this->actingAs($user)->post('/announcements', [
            'title' => '',
            'body' => '',
        ])->assertSessionHasErrors(['title', 'body', 'category']);
    }

    public function test_all_announcement_pages_render_for_secretary(): void
    {
        $secretary = $this->activeUser('secretary');
        $announcement = Announcement::create([
            'title' => 'Render check',
            'body' => 'Body used for render checks.',
            'category' => 'general',
            'status' => 'draft',
            'created_by' => $secretary->id,
        ]);

        $this->actingAs($secretary)->get('/announcements')->assertOk()->assertSee('Render check');
        $this->actingAs($secretary)->get('/announcements/create')->assertOk();
        $this->actingAs($secretary)->get("/announcements/{$announcement->id}")->assertOk()->assertSee('Render check');
        $this->actingAs($secretary)->get("/announcements/{$announcement->id}/edit")->assertOk();
    }

    public function test_captain_can_edit_their_own_draft(): void
    {
        $captain = $this->activeUser('captain');
        $announcement = Announcement::create([
            'title' => 'Captain draft',
            'body' => 'Original body.',
            'category' => 'general',
            'status' => 'draft',
            'created_by' => $captain->id,
        ]);

        $this->actingAs($captain)->put("/announcements/{$announcement->id}", [
            'title' => 'Captain draft updated',
            'body' => 'Updated body.',
            'category' => 'general',
        ])->assertRedirect('/announcements');

        $this->assertDatabaseHas('announcements', [
            'id' => $announcement->id,
            'title' => 'Captain draft updated',
            'status' => 'draft',
        ]);
    }

    public function test_editor_sees_publish_checkbox_on_the_create_form(): void
    {
        $editor = $this->activeUser('secretary');

        $this->actingAs($editor)->get('/announcements/create')
            ->assertOk()
            ->assertSee('Publish immediately');
    }

    public function test_captain_does_not_see_publish_checkbox_on_the_create_form(): void
    {
        $captain = $this->activeUser('captain');

        $this->actingAs($captain)->get('/announcements/create')
            ->assertOk()
            ->assertDontSee('Publish immediately');
    }

    public function test_archived_announcement_can_be_republished_from_the_index(): void
    {
        $secretary = $this->activeUser('secretary');
        $announcement = Announcement::create([
            'title' => 'Archived post',
            'body' => 'An archived announcement body.',
            'category' => 'general',
            'status' => 'archived',
            'published_at' => now(),
        ]);

        $this->actingAs($secretary)->get('/announcements')
            ->assertOk()
            ->assertSee(route('announcements.publish', $announcement), false);
    }

    public function test_archived_announcement_can_be_republished_from_the_show_page(): void
    {
        $secretary = $this->activeUser('secretary');
        $announcement = Announcement::create([
            'title' => 'Archived post',
            'body' => 'An archived announcement body.',
            'category' => 'general',
            'status' => 'archived',
            'published_at' => now(),
        ]);

        $this->actingAs($secretary)->get("/announcements/{$announcement->id}")
            ->assertOk()
            ->assertSee(route('announcements.publish', $announcement), false);
    }
}
