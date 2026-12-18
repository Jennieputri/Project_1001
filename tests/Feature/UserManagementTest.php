<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\QuestionTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['name' => 'Jennie', 'username' => '231712603']);
        $this->actingAs($this->admin);
        $this->withPageToken();
    }

    public function test_admin_creates_lists_and_searches_users(): void
    {
        $this->postJson('/ajax/admin/users', [
            'name' => 'Budi Santoso',
            'username' => 'budi_s',
            'role' => 'editor',
            'password' => 'kabel-serat-optik',
        ])->assertCreated();

        $editor = User::firstWhere('username', 'budi_s');
        $this->assertSame(UserRole::Editor, $editor->role);
        $this->assertTrue(Hash::check('kabel-serat-optik', $editor->password));

        $this->getJson('/ajax/admin/users?search=budi')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('rows.0.username', 'budi_s')
            ->assertJsonPath('rows.0.is_self', false)
            ->assertJsonMissingPath('rows.0.id')
            ->assertJsonMissingPath('rows.0.password');
    }

    public function test_new_user_needs_a_unique_username_and_long_password(): void
    {
        $this->postJson('/ajax/admin/users', [
            'name' => 'Duplikat',
            'username' => '231712603',
            'role' => 'admin',
            'password' => 'pendek',
        ])->assertUnprocessable()->assertJsonValidationErrors(['username', 'password']);

        $this->postJson('/ajax/admin/users', [
            'name' => 'Peran Palsu',
            'username' => 'palsu',
            'role' => 'superadmin',
            'password' => 'cukup-panjang-sekali',
        ])->assertUnprocessable()->assertJsonValidationErrors(['role']);
    }

    public function test_update_keeps_username_and_password_is_optional(): void
    {
        $editor = User::factory()->create(['username' => 'sari', 'role' => 'editor', 'password' => 'password-lama-123']);

        $this->putJson('/ajax/admin/users/sari', ['name' => 'Sari Dewi', 'username' => 'diganti', 'role' => 'admin'])->assertOk();
        $editor->refresh();
        $this->assertSame(['Sari Dewi', 'sari', UserRole::Admin], [$editor->name, $editor->username, $editor->role]);
        $this->assertTrue(Hash::check('password-lama-123', $editor->password));

        $this->putJson('/ajax/admin/users/sari', ['name' => 'Sari Dewi', 'role' => 'admin', 'password' => 'password-baru-456'])->assertOk();
        $this->assertTrue(Hash::check('password-baru-456', $editor->refresh()->password));
    }

    public function test_admin_cannot_demote_or_delete_own_account(): void
    {
        $this->putJson('/ajax/admin/users/231712603', ['name' => 'Jennie', 'role' => 'editor'])->assertConflict();
        $this->deleteJson('/ajax/admin/users/231712603')->assertConflict();

        $this->putJson('/ajax/admin/users/231712603', ['name' => 'Jennie A', 'role' => 'admin', 'password' => 'password-sendiri-789'])->assertOk();
        $this->getJson('/ajax/admin/users')->assertOk();
        $this->assertSame(UserRole::Admin, $this->admin->refresh()->role);
    }

    public function test_deleting_a_user_keeps_their_content(): void
    {
        $editor = User::factory()->create(['username' => 'rudi', 'role' => 'editor']);
        $template = QuestionTemplate::factory()->create(['created_by' => $editor->id]);

        $this->deleteJson('/ajax/admin/users/rudi')->assertOk();

        $this->assertModelMissing($editor);
        $this->assertNull($template->refresh()->created_by);
    }

    public function test_password_reset_signs_the_user_out_of_open_sessions(): void
    {
        $editor = User::factory()->create(['username' => 'tono', 'role' => 'editor']);
        $this->actingAs($editor)->get('/admin')->assertOk();

        $editor->update(['password' => 'password-baru-dari-admin']);

        $this->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_editor_cannot_reach_user_management(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'editor']))->withPageToken();

        $this->get('/admin/users')->assertForbidden();
        $this->getJson('/ajax/admin/users')->assertForbidden();
        $this->postJson('/ajax/admin/users', [
            'name' => 'Penyusup',
            'username' => 'penyusup',
            'role' => 'admin',
            'password' => 'cukup-panjang-sekali',
        ])->assertForbidden();
        $this->assertDatabaseMissing('users', ['username' => 'penyusup']);
    }
}
