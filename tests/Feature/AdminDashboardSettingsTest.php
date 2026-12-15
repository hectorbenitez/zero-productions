<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\EventLink;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_lists_pending_items(): void
    {
        Event::create(['title' => 'Show Sin Boletos', 'event_datetime' => now()->addWeek(), 'status' => 'published']);
        Event::create(['title' => 'Borrador Uno', 'event_datetime' => now()->addWeek(), 'status' => 'draft']);
        ContactMessage::create(['name' => 'Ana', 'email' => 'ana@example.com', 'message' => 'Hola']);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Show Sin Boletos no tiene enlace para comprar boletos.')
            ->assertSee('Show Sin Boletos no tiene imagen de portada.')
            ->assertSee('Tienes 1 mensaje sin leer.')
            ->assertSee('Hay 1 evento en borrador.')
            ->assertSee('El sitio no muestra WhatsApp ni teléfono de contacto.')
            ->assertDontSee('ningún evento próximo');
    }

    public function test_dashboard_says_when_nothing_is_pending(): void
    {
        SiteSetting::instance()->update(['whatsapp' => '+52 444 000 0000']);
        $event = Event::create(['title' => 'Listo', 'event_datetime' => now()->addWeek(), 'status' => 'published', 'cover_image_id' => null]);
        EventLink::create(['event_id' => $event->id, 'label' => 'ZeroPass', 'url' => 'https://tickets.zero-productions.com', 'position' => 0]);

        $response = $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertOk();

        // Only the missing cover remains
        $response->assertSee('Listo no tiene imagen de portada.')
            ->assertDontSee('no tiene enlace para comprar boletos');
    }

    public function test_dashboard_flags_site_without_upcoming_events(): void
    {
        Event::create(['title' => 'Viejo', 'event_datetime' => now()->subMonth(), 'status' => 'published']);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertSee('El sitio no muestra ningún evento próximo');
    }

    public function test_settings_save_about_text_seo_and_new_socials(): void
    {
        $this->actingAs(User::factory()->create())
            ->put(route('admin.settings.update'), [
                'company_name' => 'Zero Productions',
                'contact_email' => 'hola@example.com',
                'tiktok_url' => 'https://tiktok.com/@zero',
                'spotify_url' => 'https://open.spotify.com/user/zero',
                'about_text' => 'Traemos metal a San Luis desde 2019.',
                'seo_description' => 'Conciertos de metal y rock en San Luis Potosí.',
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHasNoErrors();

        $home = $this->get(route('home'))->assertOk();
        $home->assertSee('Traemos metal a San Luis desde 2019.')
            ->assertSee('<meta name="description" content="Conciertos de metal y rock en San Luis Potosí.">', false)
            ->assertSee('https://tiktok.com/@zero', false)
            ->assertSee('https://open.spotify.com/user/zero', false);

        // Other pages keep their own description but share the social links
        $this->get(route('contact.show'))->assertSee('TikTok');
    }

    public function test_home_falls_back_to_default_about_text(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Somos una productora de eventos especializada en conciertos');
    }

    public function test_settings_reject_invalid_social_url(): void
    {
        $this->actingAs(User::factory()->create())
            ->put(route('admin.settings.update'), [
                'company_name' => 'Zero Productions',
                'contact_email' => 'hola@example.com',
                'tiktok_url' => 'no es url',
            ])
            ->assertSessionHasErrors('tiktok_url');
    }
}
