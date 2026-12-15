<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_name',
        'contact_email',
        'contact_phone',
        'whatsapp',
        'instagram_url',
        'facebook_url',
        'youtube_url',
        'tiktok_url',
        'spotify_url',
        'address',
        'hero_title',
        'hero_subtitle',
        'about_text',
        'seo_description',
    ];

    /**
     * Text shown in the home page "Sobre nosotros" section when none is set.
     */
    public const DEFAULT_ABOUT_TEXT = 'Somos una productora de eventos especializada en conciertos y espectáculos en vivo. '
        .'Con años de experiencia en la industria, nos dedicamos a crear experiencias inolvidables '
        .'para nuestro público, trabajando con los mejores artistas nacionales e internacionales.';

    /**
     * Site-wide meta description when none is set.
     */
    public const DEFAULT_SEO_DESCRIPTION = 'Producción de eventos y conciertos de primer nivel.';

    /**
     * Get the singleton site settings instance.
     */
    public static function instance(): static
    {
        return static::firstOrCreate(['id' => 1], [
            'company_name' => 'Zero Productions',
            'contact_email' => 'contacto@zeroproductions.com',
        ]);
    }

    /**
     * Check if Instagram URL is set.
     */
    public function hasInstagram(): bool
    {
        return ! empty($this->instagram_url);
    }

    /**
     * Check if Facebook URL is set.
     */
    public function hasFacebook(): bool
    {
        return ! empty($this->facebook_url);
    }

    /**
     * Check if YouTube URL is set.
     */
    public function hasYoutube(): bool
    {
        return ! empty($this->youtube_url);
    }

    /**
     * Check if TikTok URL is set.
     */
    public function hasTiktok(): bool
    {
        return ! empty($this->tiktok_url);
    }

    /**
     * Check if Spotify URL is set.
     */
    public function hasSpotify(): bool
    {
        return ! empty($this->spotify_url);
    }

    /**
     * The "Sobre nosotros" text, or the default.
     */
    public function getAboutAttribute(): string
    {
        return trim((string) $this->about_text) ?: self::DEFAULT_ABOUT_TEXT;
    }

    /**
     * The site-wide meta description, or the default.
     */
    public function getMetaDescriptionAttribute(): string
    {
        return trim((string) $this->seo_description) ?: self::DEFAULT_SEO_DESCRIPTION;
    }

    /**
     * Check if WhatsApp is set.
     */
    public function hasWhatsapp(): bool
    {
        return ! empty($this->whatsapp);
    }

    /**
     * Get WhatsApp URL.
     */
    public function getWhatsappUrlAttribute(): ?string
    {
        if (! $this->hasWhatsapp()) {
            return null;
        }

        // Clean the phone number
        $phone = preg_replace('/[^0-9]/', '', $this->whatsapp);

        return "https://wa.me/{$phone}";
    }

    /**
     * Check if any social links are set.
     */
    public function hasSocialLinks(): bool
    {
        return $this->hasInstagram() || $this->hasFacebook() || $this->hasYoutube()
            || $this->hasTiktok() || $this->hasSpotify();
    }
}
