<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\SiteSetting;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the admin dashboard.
     */
    public function index(): View
    {
        $unreadMessages = ContactMessage::unread()->count();

        $stats = [
            'total_events' => Event::count(),
            'published_events' => Event::published()->count(),
            'upcoming_events' => Event::published()->upcoming()->count(),
            'unread_messages' => $unreadMessages,
        ];

        $upcomingEvents = Event::published()
            ->upcoming()
            ->orderBy('event_datetime', 'asc')
            ->limit(5)
            ->get();

        $recentMessages = ContactMessage::orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'upcomingEvents' => $upcomingEvents,
            'recentMessages' => $recentMessages,
            'todos' => $this->todos($stats, $unreadMessages),
        ]);
    }

    /**
     * Things on the site that need the admin's attention, most pressing first.
     *
     * @return array<int, array{text: string, action: string, url: string}>
     */
    private function todos(array $stats, int $unreadMessages): array
    {
        $todos = [];

        $upcoming = Event::published()
            ->upcoming()
            ->withCount('links')
            ->orderBy('event_datetime', 'asc')
            ->get(['id', 'slug', 'title', 'cover_image_id', 'event_datetime']);

        foreach ($upcoming->where('links_count', 0) as $event) {
            $todos[] = [
                'text' => "{$event->title} no tiene enlace para comprar boletos.",
                'action' => 'Agregar enlace',
                'url' => route('admin.events.links.index', $event),
            ];
        }

        foreach ($upcoming->whereNull('cover_image_id') as $event) {
            $todos[] = [
                'text' => "{$event->title} no tiene imagen de portada.",
                'action' => 'Subir portada',
                'url' => route('admin.events.edit', $event),
            ];
        }

        if ($unreadMessages > 0) {
            $todos[] = [
                'text' => $unreadMessages === 1 ? 'Tienes 1 mensaje sin leer.' : "Tienes {$unreadMessages} mensajes sin leer.",
                'action' => 'Ver mensajes',
                'url' => route('admin.contact-messages.index', ['filter' => 'unread']),
            ];
        }

        if ($stats['upcoming_events'] === 0) {
            $todos[] = [
                'text' => 'El sitio no muestra ningún evento próximo; la portada solo enseña eventos pasados.',
                'action' => 'Crear evento',
                'url' => route('admin.events.create'),
            ];
        }

        $drafts = Event::where('status', 'draft')->count();
        if ($drafts > 0) {
            $todos[] = [
                'text' => $drafts === 1 ? 'Hay 1 evento en borrador.' : "Hay {$drafts} eventos en borrador.",
                'action' => 'Ver borradores',
                'url' => route('admin.events.index', ['filter' => 'draft']),
            ];
        }

        $settings = SiteSetting::instance();
        if (! $settings->hasWhatsapp() && empty($settings->contact_phone)) {
            $todos[] = [
                'text' => 'El sitio no muestra WhatsApp ni teléfono de contacto.',
                'action' => 'Ir a Configuración',
                'url' => route('admin.settings.edit'),
            ];
        }

        return $todos;
    }
}
