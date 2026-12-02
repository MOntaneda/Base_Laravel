@php
    $groups = [
        '•	🏠Menu' => [
            [
                'name' => 'Dashboard',
                'icon' => 'home',
                'route' => 'dashboard',
                'permission' => null, // Libre acceso para cualquier usuario con rol
            ],
            [
                'name' => '1. Ajustes',
                'icon' => 'cog-8-tooth',
                'route' => 'admin.ajustes.index',
                'permission' => null, // Libre acceso para cualquier usuario con rol
                //'permission' => 'ajustes.ver',
            ],
            
        ],
        '•	👥Usuarios' => [
            [
                'name' => '2. Roles',
                'icon' => 'shield-exclamation',
                'route' => 'admin.roles.index',
                'permission' => null, // Libre acceso para cualquier usuario con rol
                //'permission' => 'roles.ver',
            ],
            [
                'name' => '3.Permisos',
                'icon' => 'cursor-arrow-ripple',
                'route' => 'admin.permisos.index',
                'permission' => null, // Libre acceso para cualquier usuario con rol
                //'permission' => 'permisos.ver',
            ],
            [
                'name' => 'Registrados ',
                'icon' => 'user-group',
                'route' => 'admin.users.index',
                 'permission' => null, // Libre acceso para cualquier usuario con rol
                //'permission' => 'usuarios.ver', // El perfil propio siempre se puede ver
            ],

            [
                'name' => 'Perfil',
                'icon' => 'cog',
                'route' => 'profile.edit',
                'permission' => null, // El perfil propio siempre se puede ver
            ],
        ],
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">

<head>
    @include('partials.head')
</head>

<body class="min-h-screen bg-white dark:bg-zinc-800">
    <flux:sidebar sticky collapsible="mobile"
        class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
        <flux:sidebar.header>
            <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
            <flux:sidebar.collapse class="lg:hidden" />
        </flux:sidebar.header>

       <flux:sidebar.nav>

            @foreach ($groups as $groupName => $items)
                @php
                    // 1. Filtramos los items que el usuario tiene permiso de ver
                    $visibleItems = collect($items)
                        ->filter(function ($item) {
                            if (isset($item['submenu'])) {
                                // Si es submenú, verificamos que tenga al menos un hijo con permiso
                                return collect($item['submenu'])->contains(
                                    fn($child) => empty($child['permission']) ||
                                        auth()->user()->can($child['permission']),
                                );
                            }
                            // Si es item normal, verificamos su permiso directo
                            return empty($item['permission']) || auth()->user()->can($item['permission']);
                        })
                        ->toArray();
                @endphp

                {{-- 2. Solo renderizamos el grupo si tiene al menos un item visible --}}
                @if (count($visibleItems) > 0)
                    <div x-data="{ openGroup: true }" class="mb-2">

                        {{-- ========================================== --}}
                        {{-- ENCABEZADO DEL GRUPO (Clickeable) --}}
                        {{-- ========================================== --}}
                        <button @click="openGroup = !openGroup"
                            class="w-full flex items-center justify-between px-3 py-2 text-[11px] font-bold text-gray-400 uppercase tracking-wider hover:text-gray-600 hover:bg-gray-50 rounded-lg transition-colors">
                            <span>{{ $groupName }}</span>
                            {{-- Flecha que rota al abrir/cerrar el grupo --}}
                            <svg class="w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': openGroup }"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>

                        {{-- ========================================== --}}
                        {{-- CONTENIDO DEL GRUPO (Desplegable) --}}
                        {{-- ========================================== --}}
                        <div x-show="openGroup" x-transition class="space-y-1 mt-1">
                            @foreach ($visibleItems as $item)
                                @if (isset($item['submenu']))
                                    {{-- ========================================== --}}
                                    {{-- ITEM CON SUBMENÚ (Desplegable anidado) --}}
                                    {{-- ========================================== --}}
                                    <div x-data="{ openSub: false }" class="mt-1">
                                        <button @click="openSub = !openSub"
                                            class="w-full flex items-center justify-between px-3 py-2 text-sm font-medium text-gray-700 rounded-lg hover:bg-gray-100 transition-colors">
                                            <div class="flex items-center gap-3">
                                                <flux:icon :name="$item['icon']" class="w-5 h-5 text-gray-500" />
                                                <span>{{ $item['name'] }}</span>
                                            </div>
                                            {{-- Flecha del submenú --}}
                                            <svg class="w-4 h-4 text-gray-500 transition-transform duration-200"
                                                :class="{ 'rotate-180': openSub }" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 9l-7 7-7-7"></path>
                                            </svg>
                                        </button>

                                        {{-- Lista de hijos (Submenú desplegable) --}}
                                        <div x-show="openSub" x-transition
                                            class="mt-1 ml-4 space-y-1 border-l-2 border-gray-200 pl-2">
                                            @foreach ($item['submenu'] as $child)
                                                @if (empty($child['permission']) || auth()->user()->can($child['permission']))
                                                    <flux:sidebar.item :icon="$child['icon']"
                                                        :href="route($child['route'])"
                                                        :current="request()->routeIs($child['route'])">
                                                        {{ $child['name'] }}
                                                    </flux:sidebar.item>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                @else
                                    {{-- ========================================== --}}
                                    {{-- ITEM NORMAL (Enlace directo) --}}
                                    {{-- ========================================== --}}
                                    <flux:sidebar.item :icon="$item['icon']" :href="route($item['route'])"
                                        :current="request()->routeIs($item['route'])">
                                        {{ $item['name'] }}
                                    </flux:sidebar.item>
                                @endif
                            @endforeach
                        </div>

                        {{-- Separador entre grupos principales --}}
                        <flux:separator class="my-3" />
                    </div>
                @endif
            @endforeach
        </flux:sidebar.nav>

        <flux:spacer />

        <flux:sidebar.nav>
            <flux:sidebar.item icon="folder-git-2" href="https://github.com/laravel/livewire-starter-kit"
                target="_blank">
                {{ __('Repository') }}
            </flux:sidebar.item>

            <flux:sidebar.item icon="book-open-text" href="https://laravel.com/docs/starter-kits#livewire"
                target="_blank">
                {{ __('Documentation') }}
            </flux:sidebar.item>
        </flux:sidebar.nav>

        <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
    </flux:sidebar>

    <!-- Mobile User Menu -->
    <flux:header class="lg:hidden">
        <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

        <flux:spacer />

        <flux:dropdown position="top" align="end">
            <flux:profile :initials="auth()->user()->initials()" icon-trailing="chevron-down" />

            <flux:menu>
                <flux:menu.radio.group>
                    <div class="p-0 text-sm font-normal">
                        <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                            <flux:avatar :name="auth()->user()->name" :initials="auth()->user()->initials()" />

                            <div class="grid flex-1 text-start text-sm leading-tight">
                                <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                            </div>
                        </div>
                    </div>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <flux:menu.radio.group>
                    <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                        {{ __('Settings') }}
                    </flux:menu.item>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle"
                        class="w-full cursor-pointer" data-test="logout-button">
                        {{ __('Log out') }}
                    </flux:menu.item>
                </form>
            </flux:menu>
        </flux:dropdown>
    </flux:header>

    {{ $slot }}

    @persist('toast')
        <flux:toast.group>
            <flux:toast />
        </flux:toast.group>
    @endpersist

    @fluxScripts
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Listener global para eventos Livewire -->
    <script>
        document.addEventListener('livewire:init', () => {
            Livewire.on('toast', (e) => {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: e.icon,
                    title: e.title,
                    text: e.text,
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            });
        });
    </script>
</body>

</html>
