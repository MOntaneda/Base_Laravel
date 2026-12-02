<?php

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

new class extends Component {
    use WithPagination;

    public string $search = '';

    // Campos del formulario
    public ?int $role_id = null;
    public string $name = '';
    public array $permissions = [];

    public bool $showModal = false;
    public bool $editMode = false;

    protected function rules(): array
    {
        $uniqueName = 'required|string|max:50|unique:roles,name';
        if ($this->editMode && $this->role_id) {
            $uniqueName .= ',' . $this->role_id;
        }

        return [
            'name' => $uniqueName,
            'permissions' => 'array',
        ];
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function mount(): void
    {
        $this->resetForm();
    }

    public function resetForm(): void
    {
        $this->role_id = null;
        $this->name = '';
        $this->permissions = [];
        $this->editMode = false;
        $this->showModal = false;
        $this->resetValidation();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $role = Role::findOrFail($id);

        $this->role_id = $role->id;
        $this->name = $role->name;
        // Cargamos los nombres de los permisos asignados para los checkboxes
        $this->permissions = $role->permissions->pluck('name')->toArray();
        $this->editMode = true;
        $this->showModal = true;
    }

    public function save(): void
    {
        //dd("Nombre del rol:", $this->name, "Permisos que llegan:", $this->permissions);

        $this->validate();

        if ($this->editMode && $this->role_id) {
            $role = Role::findOrFail($this->role_id);
            $role->update(['name' => $this->name]);
            $role->syncPermissions($this->permissions);

            // ✅ LIMPIAR CACHÉ: Hace que los cambios surtan efecto inmediatamente
            app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

            session()->flash('message', 'Rol actualizado correctamente.');
        } else {
            $role = Role::create([
                'name' => $this->name,
                'guard_name' => 'web',
            ]);
            $role->syncPermissions($this->permissions);

            // ✅ LIMPIAR CACHÉ
            app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

            session()->flash('message', 'Rol creado correctamente.');
        }

        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $role = Role::findOrFail($id);

        // Protección opcional: evitar borrar roles críticos del sistema
        if (in_array($role->name, ['super-admin', 'admin'])) {
            session()->flash('error', 'No se puede eliminar un rol crítico del sistema.');
            return;
        }

        $role->delete();
        session()->flash('message', 'Rol eliminado correctamente.');
    }

    public function selectAllPermissions()
    {
        $this->permissions = collect($this->allPermissions)->pluck('name')->toArray();
    }

    #[Computed]
    public function roles()
    {
        return Role::where('name', 'like', "%{$this->search}%")
            ->with('permissions')
            ->orderBy('id', 'desc')
            ->paginate(10);
    }

    #[Computed]
    public function allPermissions()
    {
        // Obtenemos todos los permisos ordenados para mostrarlos en el formulario
        return Permission::orderBy('name')->get();
    }
};
?>

<div>
    {{-- Mensajes Flash --}}
    @if (session()->has('message'))
        <div class="mb-4 rounded-md bg-green-50 p-4 border border-green-200">
            <div class="text-sm font-medium text-green-800">{{ session('message') }}</div>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="mb-4 rounded-md bg-red-50 p-4 border border-red-200">
            <div class="text-sm font-medium text-red-800">{{ session('error') }}</div>
        </div>
    @endif

    {{-- Cabecera + Búsqueda --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
        <h2 class="text-2xl font-bold text-gray-800">Gestión de Roles</h2>

        <div class="flex gap-2">
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Buscar rol..."
                class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 px-3 py-2 border" />
            <button wire:click="openCreate"
                class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                + Nuevo Rol
            </button>
        </div>
    </div>

    {{-- Tabla --}}
    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">ID</th>
                    <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">Nombre del Rol</th>
                    <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">Permisos Asignados</th>
                    <th class="px-4 py-2 text-right text-xs font-medium uppercase text-gray-500">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @forelse ($this->roles as $role)
                    <tr>
                        <td class="px-4 py-2 text-sm text-gray-600">{{ $role->id }}</td>
                        <td class="px-4 py-2 text-sm font-medium text-gray-800 capitalize">{{ $role->name }}</td>
                        <td class="px-4 py-2 text-sm text-gray-600">
                            <div class="flex flex-wrap gap-1">
                                @foreach ($role->permissions->take(3) as $perm)
                                    <span
                                        class="inline-flex items-center rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700 ring-1 ring-inset ring-indigo-700/10">
                                        {{ $perm->name }}
                                    </span>
                                @endforeach
                                @if ($role->permissions->count() > 3)
                                    <span
                                        class="inline-flex items-center rounded-full bg-gray-50 px-2 py-0.5 text-xs font-medium text-gray-600 ring-1 ring-inset ring-gray-500/10">
                                        +{{ $role->permissions->count() - 3 }} más
                                    </span>
                                @endif
                                @if ($role->permissions->isEmpty())
                                    <span class="text-gray-400 italic">Sin permisos</span>
                                @endif
                            </div>
                        </td>
                        <td class="px-4 py-2 text-right">
                            <button wire:click="edit({{ $role->id }})"
                                class="inline-flex items-center rounded-md bg-amber-300 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-amber-200">
                                🖊 </button>
                            <button wire:click="delete({{ $role->id }})"
                                wire:confirm="¿Seguro que deseas eliminar este rol? Se revocarán todos sus permisos."
                                class="inline-flex items-center rounded-md bg-red-400 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-red-200">
                                🗑 </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-6 text-center text-sm text-gray-500">
                            No hay roles registrados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Paginación --}}
    <div class="mt-4">
        {{ $this->roles->links() }}
    </div>

    {{-- Modal Crear / Editar --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm">
            <div class="w-full max-w-2xl rounded-lg bg-white shadow-xl max-h-[90vh] flex flex-col">
                <div class="flex items-center justify-between border-b px-6 py-4 shrink-0">
                    <h3 class="text-lg font-semibold text-gray-800">
                        {{ $editMode ? 'Editar Rol' : 'Nuevo Rol' }}
                    </h3>
                    <button wire:click="resetForm"
                        class="text-gray-400 hover:text-gray-600 text-2xl leading-none">&times;</button>
                </div>

                <form wire:submit="save" class="px-6 py-4 flex-1 overflow-y-auto">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700">Nombre del Rol</label>
                        <input wire:model="name" type="text"
                            class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 border px-3 py-2 capitalize"
                            placeholder="ej: farmacéutico, cajero, administrador">
                        @error('name')
                            <span class="text-xs text-red-600">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Permisos</label>

                        @if ($this->allPermissions->isEmpty())
                            <p class="text-sm text-amber-600 bg-amber-50 p-3 rounded-md">
                                ⚠️ No hay permisos creados en el sistema. Ve al módulo de permisos para crearlos
                                primero.
                            </p>
                        @else
                            <div
                                class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-60 overflow-y-auto border border-gray-200 rounded-md p-3 bg-gray-50">
                                @foreach ($this->allPermissions as $permission)
                                    <label
                                        class="inline-flex items-center space-x-2 cursor-pointer hover:bg-gray-100 p-1 rounded transition">
                                        <input type="checkbox" wire:model="permissions" value="{{ $permission->name }}"
                                            class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        <span
                                            class="text-sm text-gray-700 capitalize">{{ str_replace('-', ' ', $permission->name) }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                        @error('permissions')
                            <span class="text-xs text-red-600">{{ $message }}</span>
                        @enderror

                        <div class="mt-2 flex gap-2">
                            {{-- <button type="button" wire:click="$set('permissions', $wire.allPermissions.map(p => p.name))" class="text-xs text-indigo-600 hover:underline">Seleccionar todos</button> --}}
                            <button type="button" wire:click="selectAllPermissions"
                                class="text-xs text-indigo-600 hover:underline">
                                Seleccionar todos
                            </button>
                            <span class="text-gray-300">|</span>
                            <button type="button" wire:click="$set('permissions', [])"
                                class="text-xs text-gray-600 hover:underline">Deseleccionar todos</button>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-4 border-t mt-4 shrink-0">
                        <button type="button" wire:click="resetForm"
                            class="rounded-md bg-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-300">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">
                            {{ $editMode ? 'Actualizar' : 'Guardar' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
