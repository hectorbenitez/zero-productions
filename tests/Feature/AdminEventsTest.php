<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventLink;
use App\Models\Image;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminEventsTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = "\x89PNG\r\n\x1a\nfake-image-bytes";

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('s3');
    }

    private function makeEvent(array $attributes = []): Event
    {
        return Event::create($attributes + [
            'title' => 'Evento Prueba',
            'venue' => 'Bunker 57',
            'city' => 'San Luis Potosí',
            'event_datetime' => now()->addDays(3),
            'status' => 'published',
        ]);
    }

    public function test_list_filters_by_tab(): void
    {
        $this->makeEvent(['title' => 'Show Futuro']);
        $this->makeEvent(['title' => 'Show Pasado', 'event_datetime' => now()->subDays(3)]);
        $this->makeEvent(['title' => 'Show Borrador', 'status' => 'draft']);

        $admin = User::factory()->create();

        $this->actingAs($admin)->get(route('admin.events.index', ['filter' => 'upcoming']))
            ->assertOk()
            ->assertSee('Show Futuro')
            ->assertDontSee('Show Pasado')
            ->assertDontSee('Show Borrador');

        $this->actingAs($admin)->get(route('admin.events.index', ['filter' => 'past']))
            ->assertOk()
            ->assertSee('Show Pasado')
            ->assertDontSee('Show Futuro');

        $this->actingAs($admin)->get(route('admin.events.index', ['filter' => 'draft']))
            ->assertOk()
            ->assertSee('Show Borrador')
            ->assertDontSee('Show Futuro');

        $this->actingAs($admin)->get(route('admin.events.index', ['filter' => ['bad']]))
            ->assertOk()
            ->assertSee('Show Futuro')
            ->assertSee('Show Borrador');
    }

    public function test_list_searches_title_venue_and_city_ignoring_case(): void
    {
        $this->makeEvent(['title' => 'Carcass', 'venue' => 'Centro de las Artes']);
        $this->makeEvent(['title' => 'Pentagram', 'venue' => 'Infernum']);

        $admin = User::factory()->create();

        $this->actingAs($admin)->get(route('admin.events.index', ['q' => 'CARC']))
            ->assertOk()
            ->assertSee('Carcass')
            ->assertDontSee('Pentagram');

        $this->actingAs($admin)->get(route('admin.events.index', ['q' => 'infernum']))
            ->assertOk()
            ->assertSee('Pentagram')
            ->assertDontSee('Carcass');
    }

    public function test_upcoming_event_without_links_is_flagged(): void
    {
        $this->makeEvent(['title' => 'Sin Enlaces']);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.events.index'))
            ->assertOk()
            ->assertSee('Sin boletos');
    }

    public function test_draft_is_hidden_from_public_but_previewable_by_admin(): void
    {
        $draft = $this->makeEvent(['title' => 'Borrador Secreto', 'status' => 'draft']);

        $this->get(route('events.show', $draft))->assertNotFound();

        $this->actingAs(User::factory()->create())
            ->get(route('events.show', $draft))
            ->assertOk()
            ->assertSee('Vista previa de un borrador')
            ->assertSee('noindex', false);
    }

    public function test_published_event_has_no_preview_banner(): void
    {
        $event = $this->makeEvent();

        $this->actingAs(User::factory()->create())
            ->get(route('events.show', $event))
            ->assertOk()
            ->assertDontSee('Vista previa de un borrador');
    }

    public function test_duplicate_copies_details_links_and_images_as_a_draft(): void
    {
        $event = $this->makeEvent(['title' => 'Original', 'is_highlighted' => true]);
        EventLink::create(['event_id' => $event->id, 'label' => 'ZeroPass', 'url' => 'https://tickets.zero-productions.com/e/1', 'position' => 0]);
        $cover = Image::create([
            'event_id' => $event->id,
            'kind' => 'cover',
            'mime_type' => 'image/png',
            'filename' => 'cover.png',
            'byte_size' => strlen(self::PNG),
            'checksum' => md5(self::PNG),
            'path' => Image::putContents(self::PNG, 'image/png', 'png'),
        ]);
        $event->update(['cover_image_id' => $cover->id]);

        $response = $this->actingAs(User::factory()->create())
            ->post(route('admin.events.duplicate', $event));

        $copy = Event::where('id', '!=', $event->id)->firstOrFail();
        $response->assertRedirect(route('admin.events.edit', $copy));

        $this->assertSame('Original (copia)', $copy->title);
        $this->assertSame('draft', $copy->status);
        $this->assertFalse($copy->is_highlighted);
        $this->assertNotSame($event->slug, $copy->slug);
        $this->assertSame(['ZeroPass'], $copy->links->pluck('label')->all());

        $copiedCover = $copy->coverImage;
        $this->assertNotNull($copiedCover);
        $this->assertNotSame($cover->id, $copiedCover->id);
        $this->assertNotSame($cover->path, $copiedCover->path);
        $this->assertSame(self::PNG, $copiedCover->contents());

        // Deleting the copy must leave the original's image in place
        $copy->delete();
        $this->assertSame(self::PNG, $cover->fresh()->contents());
    }

    public function test_guest_cannot_duplicate(): void
    {
        $event = $this->makeEvent();

        $this->post(route('admin.events.duplicate', $event))->assertRedirect(route('login'));
        $this->assertSame(1, Event::count());
    }
}
