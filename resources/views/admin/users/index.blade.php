@extends('layouts.admin')

@section('title', 'Usuarios')

@section('content')
    <x-rf-page-header eyebrow="Panel" title="Usuarios" sub="Personas con acceso a este panel" />

    <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_380px] gap-6 items-start">
        <div class="rf-table-wrap">
            <table class="rf-table">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Alta</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $user)
                        <tr>
                            <td class="font-semibold">
                                {{ $user->name }}
                                @if($user->is(auth()->user()))
                                    <span class="rf-code ml-1">(tú)</span>
                                @endif
                            </td>
                            <td class="font-mono">{{ $user->email }}</td>
                            <td class="whitespace-nowrap font-mono">{{ $user->created_at?->format('d/m/Y') }}</td>
                            <td class="text-right">
                                @if($user->is(auth()->user()))
                                    <x-rf-button :href="route('profile.edit')" variant="ghost" class="!py-2 !px-3 !text-xs">Mi perfil</x-rf-button>
                                @else
                                    <form action="{{ route('admin.users.destroy', $user) }}"
                                          method="POST"
                                          class="inline"
                                          onsubmit="return confirm('¿Quitar el acceso de {{ $user->email }}? Se cerrará su sesión.')">
                                        @csrf
                                        @method('DELETE')
                                        <x-rf-icon-button icon="trash" label="Eliminar usuario" tone="danger" type="submit" />
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <section class="rf-panel rf-panel-flat">
            <div class="rf-panel-h">
                <h2>Agregar usuario</h2>
            </div>
            <form action="{{ route('admin.users.store') }}" method="POST" class="rf-panel-b space-y-5">
                @csrf

                <div @class(['rf-field', 'is-error' => $errors->has('name')])>
                    <label for="name" class="rf-label">Nombre *</label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" class="rf-input" required autocomplete="off">
                    @error('name')
                        <p class="rf-error"><x-rock-icon name="alert" />{{ $message }}</p>
                    @enderror
                </div>

                <div @class(['rf-field', 'is-error' => $errors->has('email')])>
                    <label for="email" class="rf-label">Correo *</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" class="rf-input" required autocomplete="off">
                    @error('email')
                        <p class="rf-error"><x-rock-icon name="alert" />{{ $message }}</p>
                    @enderror
                </div>

                <div @class(['rf-field', 'is-error' => $errors->has('password')])>
                    <label for="password" class="rf-label">Contraseña inicial *</label>
                    <input type="password" name="password" id="password" class="rf-input" required autocomplete="new-password">
                    @error('password')
                        <p class="rf-error"><x-rock-icon name="alert" />{{ $message }}</p>
                    @enderror
                </div>

                <div class="rf-field">
                    <label for="password_confirmation" class="rf-label">Confirmar contraseña *</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" class="rf-input" required autocomplete="new-password">
                    <p class="rf-hint">Mínimo 8 caracteres. Todos los usuarios tienen acceso completo al panel.</p>
                </div>

                <x-rf-button type="submit" variant="primary" icon="plus">Agregar usuario</x-rf-button>
            </form>
        </section>
    </div>
@endsection
