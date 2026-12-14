<?php

namespace Tests\Feature;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_lists_public_pages_and_published_events_only(): void
    {
        $published = Event::create(['title' => 'Concierto Publicado', 'event_datetime' => now()->addWeek(), 'status' => 'published']);
        $draft = Event::create(['title' => 'Concierto Borrador', 'event_datetime' => now()->addWeek(), 'status' => 'draft']);

        $response = $this->get('/sitemap.xml');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>'.route('home').'</loc>', false)
            ->assertSee('<loc>'.route('events.index').'</loc>', false)
            ->assertSee('<loc>'.route('contact.show').'</loc>', false)
            ->assertSee('<loc>'.route('events.show', $published).'</loc>', false)
            ->assertDontSee(route('events.show', $draft), false);
    }

    public function test_public_pages_have_a_canonical_without_the_query_string(): void
    {
        $this->get('/eventos?utm_source=instagram')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/eventos').'">', false);
    }

    public function test_robots_txt_points_to_the_sitemap(): void
    {
        $this->assertStringContainsString(
            'Sitemap: https://zero-productions.com/sitemap.xml',
            file_get_contents(public_path('robots.txt'))
        );
    }

    public function test_event_page_has_music_event_structured_data(): void
    {
        $event = Event::create([
            'title' => 'Concierto Publicado',
            'description' => 'Una noche </script> de metal',
            'venue' => 'Foro Central',
            'city' => 'San Luis Potosí',
            'event_datetime' => '2030-03-15 20:00:00',
            'status' => 'published',
        ]);
        $event->links()->create(['label' => 'Boletos', 'url' => 'https://tickets.example.com/events/concierto']);

        $response = $this->get(route('events.show', $event))->assertOk();

        $data = $this->jsonLd($response->getContent(), 'MusicEvent');
        $this->assertSame('Concierto Publicado', $data['name']);
        $this->assertSame('2030-03-15T20:00:00-06:00', $data['startDate']);
        $this->assertSame('Foro Central', $data['location']['name']);
        $this->assertSame('San Luis Potosí', $data['location']['address']['addressLocality']);
        $this->assertSame('https://tickets.example.com/events/concierto', $data['offers']['url']);
        $response->assertDontSee('</script> de metal', false);
    }

    public function test_past_event_structured_data_has_no_offer(): void
    {
        $event = Event::create(['title' => 'Concierto Pasado', 'event_datetime' => now()->subMonth(), 'status' => 'published']);
        $event->links()->create(['label' => 'Boletos', 'url' => 'https://tickets.example.com/events/pasado']);

        $data = $this->jsonLd($this->get(route('events.show', $event))->getContent(), 'MusicEvent');

        $this->assertArrayNotHasKey('offers', $data);
    }

    public function test_home_page_has_organization_structured_data(): void
    {
        $data = $this->jsonLd($this->get('/')->assertOk()->getContent(), 'Organization');

        $this->assertSame(route('home'), $data['url']);
    }

    private function jsonLd(string $html, string $type): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);

        foreach ($matches[1] as $json) {
            $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
            if (($data['@type'] ?? null) === $type) {
                return $data;
            }
        }

        $this->fail("No {$type} JSON-LD found.");
    }
}
