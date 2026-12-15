<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactMessageController extends Controller
{
    /**
     * Display a listing of contact messages.
     */
    public function index(Request $request): View
    {
        $unreadOnly = $request->query('filter') === 'unread';

        $messages = ContactMessage::query()
            ->when($unreadOnly, fn ($query) => $query->unread())
            ->orderBy('created_at', 'desc')
            ->paginate(20)
            ->withQueryString();

        return view('admin.contact-messages.index', [
            'messages' => $messages,
            'unreadOnly' => $unreadOnly,
            'unreadCount' => ContactMessage::unread()->count(),
            'totalCount' => ContactMessage::count(),
        ]);
    }

    /**
     * Display a single message and mark it as read.
     */
    public function show(ContactMessage $message): View
    {
        if (! $message->isRead()) {
            $message->update(['read_at' => now()]);
        }

        return view('admin.contact-messages.show', [
            'message' => $message,
        ]);
    }

    /**
     * Put a message back in the unread list.
     */
    public function markUnread(ContactMessage $message): RedirectResponse
    {
        $message->update(['read_at' => null]);

        return redirect()
            ->route('admin.contact-messages.index')
            ->with('success', 'Mensaje marcado como no leído.');
    }

    /**
     * Remove the specified message.
     */
    public function destroy(ContactMessage $message): RedirectResponse
    {
        $message->delete();

        return redirect()
            ->route('admin.contact-messages.index')
            ->with('success', 'Mensaje eliminado exitosamente.');
    }

    /**
     * Mark or delete several messages at once.
     */
    public function bulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:read,delete'],
            'ids' => ['required', 'array', 'max:100'],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => 'Selecciona al menos un mensaje.',
        ]);

        $query = ContactMessage::whereIn('id', $validated['ids']);

        if ($validated['action'] === 'delete') {
            $count = $query->delete();
            $flash = $count === 1 ? '1 mensaje eliminado.' : "{$count} mensajes eliminados.";
        } else {
            $count = $query->whereNull('read_at')->update(['read_at' => now()]);
            $flash = $count === 1 ? '1 mensaje marcado como leído.' : "{$count} mensajes marcados como leídos.";
        }

        return redirect()
            ->route('admin.contact-messages.index', $request->only('filter'))
            ->with('success', $flash);
    }
}
