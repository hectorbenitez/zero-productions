<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Image;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    /**
     * Tabs on the events list, keyed by query value.
     */
    private const FILTERS = [
        'all' => 'Todos',
        'upcoming' => 'Próximos',
        'past' => 'Pasados',
        'draft' => 'Borradores',
    ];

    /**
     * Display a listing of events.
     */
    public function index(Request $request): View
    {
        $filter = $request->query('filter');
        if (! is_string($filter) || ! array_key_exists($filter, self::FILTERS)) {
            $filter = 'all';
        }
        $search = $request->query('q');
        $search = is_string($search) ? trim($search) : '';

        $query = Event::with('coverImage')->withCount('links');
        $this->applyFilter($query, $filter);

        if ($search !== '') {
            // LOWER() keeps the search case-insensitive on PostgreSQL as well as SQLite
            $like = '%'.mb_strtolower($search).'%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('LOWER(title) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(venue) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(city) LIKE ?', [$like]);
            });
        }

        // Upcoming events read best soonest first; everything else newest first
        $filter === 'upcoming'
            ? $query->orderBy('event_datetime', 'asc')
            : $query->orderBy('event_datetime', 'desc');

        $counts = collect(self::FILTERS)
            ->map(function (string $label, string $key) {
                $countQuery = Event::query();
                $this->applyFilter($countQuery, $key);

                return $countQuery->count();
            })
            ->all();

        return view('admin.events.index', [
            'events' => $query->paginate(20)->withQueryString(),
            'filter' => $filter,
            'filters' => self::FILTERS,
            'counts' => $counts,
            'search' => $search,
        ]);
    }

    /**
     * Narrow an events query to one of the list tabs.
     */
    private function applyFilter($query, string $filter): void
    {
        match ($filter) {
            'upcoming' => $query->published()->upcoming(),
            'past' => $query->published()->past(),
            'draft' => $query->where('status', 'draft'),
            default => null,
        };
    }

    /**
     * Show the form for creating a new event.
     */
    public function create(): View
    {
        return view('admin.events.create');
    }

    /**
     * Store a newly created event.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:events,slug'],
            'description' => ['nullable', 'string'],
            'venue' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'event_datetime' => ['required', 'date'],
            'status' => ['required', 'in:draft,published'],
            'is_highlighted' => ['nullable', 'boolean'],
            'cover_image' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:10240'],
            'flyer_image' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:10240'],
        ], $this->validationMessages());

        // Handle slug
        if (empty($validated['slug'])) {
            $validated['slug'] = Event::generateUniqueSlug($validated['title']);
        }

        // Create event
        $event = Event::create([
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'description' => $validated['description'],
            'venue' => $validated['venue'],
            'city' => $validated['city'],
            'event_datetime' => $validated['event_datetime'],
            'status' => $validated['status'],
            'is_highlighted' => $request->boolean('is_highlighted'),
        ]);

        // Handle cover image upload
        if ($request->hasFile('cover_image')) {
            $this->storeCoverImage($event, $request->file('cover_image'));
        }

        // Handle flyer image upload
        if ($request->hasFile('flyer_image')) {
            $this->storeFlyerImage($event, $request->file('flyer_image'));
        }

        return redirect()
            ->route('admin.events.edit', $event)
            ->with('success', 'Evento creado exitosamente.');
    }

    /**
     * Show the form for editing an event.
     */
    public function edit(Event $event): View
    {
        $event->load(['coverImage', 'flyerImage', 'links', 'galleryImages']);

        return view('admin.events.edit', [
            'event' => $event,
        ]);
    }

    /**
     * Update the specified event.
     */
    public function update(Request $request, Event $event): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:events,slug,'.$event->id],
            'description' => ['nullable', 'string'],
            'venue' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'event_datetime' => ['required', 'date'],
            'status' => ['required', 'in:draft,published'],
            'is_highlighted' => ['nullable', 'boolean'],
            'cover_image' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:10240'],
            'flyer_image' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:10240'],
        ], $this->validationMessages());

        // Handle slug
        if (empty($validated['slug'])) {
            if ($event->title !== $validated['title']) {
                $validated['slug'] = Event::generateUniqueSlug($validated['title']);
            } else {
                $validated['slug'] = $event->slug;
            }
        }

        // Update event
        $event->update([
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'description' => $validated['description'],
            'venue' => $validated['venue'],
            'city' => $validated['city'],
            'event_datetime' => $validated['event_datetime'],
            'status' => $validated['status'],
            'is_highlighted' => $request->boolean('is_highlighted'),
        ]);

        // Handle cover image upload
        if ($request->hasFile('cover_image')) {
            $this->storeCoverImage($event, $request->file('cover_image'));
        }

        // Handle flyer image upload
        if ($request->hasFile('flyer_image')) {
            $this->storeFlyerImage($event, $request->file('flyer_image'));
        }

        return redirect()
            ->route('admin.events.edit', $event)
            ->with('success', 'Evento actualizado exitosamente.');
    }

    /**
     * Copy an event as a new draft: details, ticket links, cover and flyer (not the gallery).
     */
    public function duplicate(Event $event): RedirectResponse
    {
        $event->load(['links', 'coverImage', 'flyerImage']);

        $copy = Event::create([
            'title' => $event->title.' (copia)',
            'slug' => Event::generateUniqueSlug($event->title.' copia'),
            'description' => $event->description,
            'venue' => $event->venue,
            'city' => $event->city,
            'event_datetime' => $event->event_datetime,
            'status' => 'draft',
            'is_highlighted' => false,
        ]);

        foreach ($event->links as $link) {
            $copy->links()->create($link->only(['label', 'url', 'position']));
        }

        foreach (['cover' => $event->coverImage, 'flyer' => $event->flyerImage] as $kind => $image) {
            if ($image) {
                $copiedImage = $image->duplicateFor($copy, $kind);
                if ($copiedImage) {
                    $copy->update([$kind.'_image_id' => $copiedImage->id]);
                }
            }
        }

        return redirect()
            ->route('admin.events.edit', $copy)
            ->with('success', 'Evento duplicado como borrador. Revisa la fecha y el título antes de publicarlo.');
    }

    /**
     * Remove the specified event.
     */
    public function destroy(Event $event): RedirectResponse
    {
        $event->delete();

        return redirect()
            ->route('admin.events.index')
            ->with('success', 'Evento eliminado exitosamente.');
    }

    /**
     * Remove the cover image.
     */
    public function deleteCover(Event $event): RedirectResponse
    {
        if ($event->coverImage) {
            $coverImage = $event->coverImage;
            $event->update(['cover_image_id' => null]);
            $coverImage->delete();
        }

        return redirect()
            ->route('admin.events.edit', $event)
            ->with('success', 'Imagen de portada eliminada.');
    }

    /**
     * Remove the flyer image.
     */
    public function deleteFlyer(Event $event): RedirectResponse
    {
        if ($event->flyerImage) {
            $flyerImage = $event->flyerImage;
            $event->update(['flyer_image_id' => null]);
            $flyerImage->delete();
        }

        return redirect()
            ->route('admin.events.edit', $event)
            ->with('success', 'Imagen de flyer eliminada.');
    }

    /**
     * Store cover image.
     */
    private function storeCoverImage(Event $event, $file): void
    {
        // Delete old cover image if exists
        if ($event->coverImage) {
            $oldCover = $event->coverImage;
            $event->update(['cover_image_id' => null]);
            $oldCover->delete();
        }

        $image = Image::storeUpload($file, [
            'event_id' => $event->id,
            'kind' => 'cover',
        ]);

        // Update event with cover image reference
        $event->update(['cover_image_id' => $image->id]);
    }

    /**
     * Store flyer image.
     */
    private function storeFlyerImage(Event $event, $file): void
    {
        // Delete old flyer image if exists
        if ($event->flyerImage) {
            $oldFlyer = $event->flyerImage;
            $event->update(['flyer_image_id' => null]);
            $oldFlyer->delete();
        }

        $image = Image::storeUpload($file, [
            'event_id' => $event->id,
            'kind' => 'flyer',
        ]);

        // Update event with flyer image reference
        $event->update(['flyer_image_id' => $image->id]);
    }

    /**
     * Get validation messages in Spanish.
     */
    private function validationMessages(): array
    {
        return [
            'title.required' => 'El título es obligatorio.',
            'title.max' => 'El título no puede exceder 255 caracteres.',
            'slug.unique' => 'Este slug ya está en uso.',
            'event_datetime.required' => 'La fecha y hora del evento es obligatoria.',
            'event_datetime.date' => 'La fecha y hora no es válida.',
            'status.required' => 'El estado es obligatorio.',
            'status.in' => 'El estado debe ser borrador o publicado.',
            'cover_image.image' => 'El archivo debe ser una imagen.',
            'cover_image.mimes' => 'La imagen debe ser JPEG, PNG o WebP.',
            'cover_image.max' => 'La imagen no puede exceder 10MB.',
            'flyer_image.image' => 'El archivo debe ser una imagen.',
            'flyer_image.mimes' => 'La imagen debe ser JPEG, PNG o WebP.',
            'flyer_image.max' => 'La imagen no puede exceder 10MB.',
        ];
    }
}
