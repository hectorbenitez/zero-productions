<?php

namespace App\Support;

use App\Models\Event;
use App\Models\SiteSetting;

/**
 * Builds schema.org JSON-LD for public pages, so search engines can show
 * events and the company as rich results.
 */
class StructuredData
{
    /**
     * Event datetimes are stored as the producer's local wall-clock time.
     */
    private const LOCAL_TIMEZONE = 'America/Mexico_City';

    public static function organization(SiteSetting $settings): array
    {
        $sameAs = array_values(array_filter([
            $settings->instagram_url,
            $settings->facebook_url,
            $settings->youtube_url,
            $settings->tiktok_url,
            $settings->spotify_url,
        ]));

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $settings->company_name ?: 'Zero Productions',
            'url' => route('home'),
            'logo' => asset('assets/logo-zero-productions-invert.png'),
            'sameAs' => $sameAs ?: null,
        ]);
    }

    public static function event(Event $event, SiteSetting $settings): array
    {
        $location = array_filter([
            '@type' => 'Place',
            'name' => $event->venue ?: $event->city,
            'address' => $event->city ? [
                '@type' => 'PostalAddress',
                'addressLocality' => $event->city,
                'addressCountry' => 'MX',
            ] : null,
        ]);

        $ticketLink = $event->isUpcoming() ? $event->links->first() : null;

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'MusicEvent',
            'name' => $event->title,
            'description' => $event->description
                ? str(strip_tags($event->description))->squish()->limit(300)->toString()
                : null,
            'startDate' => $event->event_datetime->copy()->shiftTimezone(self::LOCAL_TIMEZONE)->toIso8601String(),
            'eventStatus' => 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
            'location' => count($location) > 1 ? $location : null,
            'image' => $event->coverImage ? [route('media.show', $event->coverImage)] : null,
            'url' => route('events.show', $event),
            'organizer' => [
                '@type' => 'Organization',
                'name' => $settings->company_name ?: 'Zero Productions',
                'url' => route('home'),
            ],
            'offers' => $ticketLink ? [
                '@type' => 'Offer',
                'url' => $ticketLink->url,
                'availability' => 'https://schema.org/InStock',
            ] : null,
        ]);
    }

    /**
     * Encode for an inline <script> tag; hex-escaping keeps "</script>" in
     * user text from closing the tag.
     */
    public static function toScript(array $data): string
    {
        $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);

        return '<script type="application/ld+json">'.$json.'</script>';
    }
}
