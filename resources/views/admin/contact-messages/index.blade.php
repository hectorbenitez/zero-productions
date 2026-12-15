@extends('layouts.admin')

@section('title', 'Mensajes de Contacto')

@section('content')
    <x-rf-page-header eyebrow="Panel" title="Mensajes" sub="Mensajes recibidos desde el formulario de contacto" />

    <nav class="flex flex-wrap gap-2 mb-6" aria-label="Filtrar mensajes">
        <a href="{{ route('admin.contact-messages.index') }}"
           @class(['rf-btn !py-2 !px-3 !text-xs', 'rf-btn-secondary' => ! $unreadOnly, 'rf-btn-ghost' => $unreadOnly])
           @unless($unreadOnly) aria-current="page" @endunless>
            Todos <span class="font-mono text-ash">{{ $totalCount }}</span>
        </a>
        <a href="{{ route('admin.contact-messages.index', ['filter' => 'unread']) }}"
           @class(['rf-btn !py-2 !px-3 !text-xs', 'rf-btn-secondary' => $unreadOnly, 'rf-btn-ghost' => ! $unreadOnly])
           @if($unreadOnly) aria-current="page" @endif>
            Sin leer <span class="font-mono text-ash">{{ $unreadCount }}</span>
        </a>
    </nav>

    @error('ids')
        <x-rf-alert tone="danger" class="mb-6">{{ $message }}</x-rf-alert>
    @enderror

    @if($messages->count() > 0)
        {{-- Row checkboxes join this form through form="bulk-form", so the per-row delete forms stay un-nested --}}
        <form id="bulk-form" action="{{ route('admin.contact-messages.bulk') }}" method="POST"
              class="flex flex-wrap items-center gap-3 mb-3"
              onsubmit="return event.submitter?.value !== 'delete' || confirm('¿Eliminar los mensajes seleccionados?')">
            @csrf
            @if($unreadOnly)
                <input type="hidden" name="filter" value="unread">
            @endif
            <span class="rf-label">Seleccionados:</span>
            <button type="submit" name="action" value="read" class="rf-btn rf-btn-secondary !py-2 !px-3 !text-xs">
                <x-rock-icon name="check" />
                Marcar como leídos
            </button>
            <button type="submit" name="action" value="delete" class="rf-btn rf-btn-danger !py-2 !px-3 !text-xs">
                <x-rock-icon name="trash" />
                Eliminar
            </button>
        </form>

        <div class="rf-table-wrap">
            <table class="rf-table">
                <thead>
                    <tr>
                        <th class="w-10">
                            <label class="sr-only" for="select-all-messages">Seleccionar todos</label>
                            <input type="checkbox" id="select-all-messages"
                                   onclick="document.querySelectorAll('[data-message-check]').forEach(box => box.checked = this.checked)">
                        </th>
                        <th>De</th>
                        <th>Mensaje</th>
                        <th>Fecha</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($messages as $message)
                        <tr>
                            <td>
                                <label class="sr-only" for="message-check-{{ $message->id }}">Seleccionar mensaje de {{ $message->name }}</label>
                                <input type="checkbox" id="message-check-{{ $message->id }}" name="ids[]" value="{{ $message->id }}"
                                       form="bulk-form" data-message-check>
                            </td>
                            <td>
                                <div class="flex items-center gap-2">
                                    @unless($message->isRead())
                                        <span class="w-2 h-2 bg-riff shrink-0" title="Sin leer"></span>
                                        <span class="sr-only">Sin leer:</span>
                                    @endunless
                                    <p @class(['font-semibold', 'text-bone' => ! $message->isRead(), 'text-ash' => $message->isRead()])>{{ $message->name }}</p>
                                </div>
                                <a href="mailto:{{ $message->email }}" class="rf-code hover:text-bone">
                                    {{ $message->email }}
                                </a>
                            </td>
                            <td>
                                <a href="{{ route('admin.contact-messages.show', $message) }}"
                                   @class(['block truncate max-w-md hover:text-bone', 'text-bone' => ! $message->isRead(), 'text-ash' => $message->isRead()])>
                                    {{ $message->message }}
                                </a>
                            </td>
                            <td class="whitespace-nowrap">
                                <p class="font-mono">{{ $message->created_at->format('d/m/Y') }}</p>
                                <p class="rf-code">{{ $message->created_at->format('H:i') }}</p>
                            </td>
                            <td class="text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <x-rf-icon-button icon="eye" label="Ver mensaje" :href="route('admin.contact-messages.show', $message)" />
                                    <form action="{{ route('admin.contact-messages.destroy', $message) }}"
                                          method="POST"
                                          class="inline"
                                          onsubmit="return confirm('¿Eliminar este mensaje?')">
                                        @csrf
                                        @method('DELETE')
                                        <x-rf-icon-button icon="trash" label="Eliminar mensaje" tone="danger" type="submit" />
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if($messages->hasPages())
                <div class="px-4 py-4 border-t border-rule">
                    {{ $messages->links() }}
                </div>
            @endif
        </div>
    @else
        <div class="rf-panel rf-panel-flat text-center py-12 px-6">
            <x-rock-icon name="mail" class="text-smoke mx-auto mb-4" />
            <p class="text-ash">{{ $unreadOnly ? 'No tienes mensajes sin leer' : 'No hay mensajes todavía' }}</p>
        </div>
    @endif
@endsection
