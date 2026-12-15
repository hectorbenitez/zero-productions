<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminContactMessagesTest extends TestCase
{
    use RefreshDatabase;

    private function makeMessage(string $name, bool $read = false): ContactMessage
    {
        return ContactMessage::create([
            'name' => $name,
            'email' => strtolower($name).'@example.com',
            'message' => "Hola, soy {$name}",
            'read_at' => $read ? now() : null,
        ]);
    }

    public function test_opening_a_message_marks_it_read(): void
    {
        $message = $this->makeMessage('Ana');

        $this->actingAs(User::factory()->create())
            ->get(route('admin.contact-messages.show', $message))
            ->assertOk();

        $this->assertNotNull($message->fresh()->read_at);
    }

    public function test_message_can_go_back_to_unread(): void
    {
        $message = $this->makeMessage('Ana', read: true);

        $this->actingAs(User::factory()->create())
            ->post(route('admin.contact-messages.unread', $message))
            ->assertRedirect(route('admin.contact-messages.index'));

        $this->assertNull($message->fresh()->read_at);
    }

    public function test_unread_filter_and_sidebar_badge(): void
    {
        $this->makeMessage('Ana');
        $this->makeMessage('Beto');
        $this->makeMessage('Carla', read: true);

        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('admin.contact-messages.index', ['filter' => 'unread']))
            ->assertOk()
            ->assertSee('Ana')
            ->assertSee('Beto')
            ->assertDontSee('Carla')
            ->assertSee('title="2 sin leer"', false);

        // The badge shows on every admin page
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertSee('title="2 sin leer"', false);
    }

    public function test_bulk_mark_read_and_delete(): void
    {
        $ana = $this->makeMessage('Ana');
        $beto = $this->makeMessage('Beto');
        $carla = $this->makeMessage('Carla');

        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.contact-messages.bulk'), ['action' => 'read', 'ids' => [$ana->id, $beto->id]])
            ->assertRedirect(route('admin.contact-messages.index'))
            ->assertSessionHas('success', '2 mensajes marcados como leídos.');

        $this->assertNotNull($ana->fresh()->read_at);
        $this->assertNull($carla->fresh()->read_at);

        $this->actingAs($admin)
            ->post(route('admin.contact-messages.bulk'), ['action' => 'delete', 'ids' => [$ana->id, $carla->id]])
            ->assertSessionHas('success', '2 mensajes eliminados.');

        $this->assertSame([$beto->id], ContactMessage::pluck('id')->all());
    }

    public function test_bulk_requires_a_selection(): void
    {
        $this->makeMessage('Ana');

        $this->actingAs(User::factory()->create())
            ->from(route('admin.contact-messages.index'))
            ->post(route('admin.contact-messages.bulk'), ['action' => 'delete'])
            ->assertSessionHasErrors('ids');

        $this->assertSame(1, ContactMessage::count());
    }

    public function test_guest_cannot_bulk_delete(): void
    {
        $message = $this->makeMessage('Ana');

        $this->post(route('admin.contact-messages.bulk'), ['action' => 'delete', 'ids' => [$message->id]])
            ->assertRedirect(route('login'));

        $this->assertSame(1, ContactMessage::count());
    }
}
