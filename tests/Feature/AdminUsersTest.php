<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUsersTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_see_users_page(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
    }

    public function test_admin_sees_users_list(): void
    {
        $admin = User::factory()->create(['name' => 'Hector']);
        User::factory()->create(['email' => 'otra@example.com']);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('otra@example.com')
            ->assertSee('(tú)');
    }

    public function test_admin_can_add_user_who_can_then_log_in(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Nueva Admin',
                'email' => 'nueva@example.com',
                'password' => 'secreto123',
                'password_confirmation' => 'secreto123',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $user = User::where('email', 'nueva@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('secreto123', $user->password));
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_add_user_validates_unique_email_and_confirmation(): void
    {
        $admin = User::factory()->create(['email' => 'hector@example.com']);

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->post(route('admin.users.store'), [
                'name' => 'Duplicado',
                'email' => 'hector@example.com',
                'password' => 'secreto123',
                'password_confirmation' => 'otra-cosa',
            ])
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertSame(1, User::count());
    }

    public function test_admin_can_remove_another_user_and_their_sessions(): void
    {
        $admin = User::factory()->create();
        $other = User::factory()->create();

        DB::table('sessions')->insert([
            'id' => 'other-session',
            'user_id' => $other->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => '',
            'last_activity' => time(),
        ]);

        config(['session.driver' => 'database']);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $other))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertNull($other->fresh());
        $this->assertDatabaseMissing('sessions', ['id' => 'other-session']);
    }

    public function test_admin_cannot_remove_themselves(): void
    {
        $admin = User::factory()->create();
        User::factory()->create();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertSessionHas('error');

        $this->assertNotNull($admin->fresh());
    }
}
