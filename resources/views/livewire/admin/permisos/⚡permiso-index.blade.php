<?php

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;
use Spatie\Permission\Models\Permission;

new class extends Component
{
    use WithPagination;

    public string $search = '';
    
    // Campos del formulario
    public ?int $permission_id = null;
    public string $name = '';
    public string $guard_name = 'web';
    
    public bool $showModal = false;
    public bool $editMode = false;

    protected function rules(): array
    {
        $uniqueName = 'required|string|max:100|unique:permissions,name';
        if ($this->editMode && $this->permission_id) {
            $uniqueName .= ',' . $this->permission_id;
        }

        return [
            'name' => $uniqueName,
            'guard_name' => 'required|string|max:50',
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
        $this->permission_id = null;
        $this->name = '';
        $this->guard_name = 'web';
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
        $permission = Permission::findOrFail($id);
        
        $this->permission_id = $permission->id;
        $this->name = $permission->name;
        $this->guard_name = $permission->guard_name ?? 'web';
        $this->editMode = true;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validate();

        $data = [
            'name' => $this->name,
            'guard_name' => $this->guard_name,
        ];

        if ($this->editMode && $this->permission_id) {
            Permission::findOrFail($this->permission_id)->update($data);
            session()->flash('message', 'Permiso actualizado correctamente.');
        } else {
            Permission::create($data);
            session()->flash('message', 'Permiso creado correctamente.');
        }

        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $permission = Permission::findOrFail($id);
        
        // Protección opcional: evitar borrar permisos críticos del sistema
        $criticalPermissions = ['super-admin', 'admin', 'manage roles', 'manage permissions'];
        if (in_array(strtolower($permission->name), $criticalPermissions)) {
            session()->flash('error', 'No se puede eliminar un permiso crítico del sistema.');
            return;
        }

        $permission->delete();
        session()->flash('message', 'Permiso eliminado correctamente.');
    }

    #[Computed]
    public function permissions()
    {
        return Permission::where('name', 'like', "%{$this->search}%")
            ->orWhere('guard_name', 'like', "%{$this->search}%")
            ->orderBy('name', 'asc')
            ->paginate(15);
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
        <h2 class="text-2xl font-bold text-gray-800">Gestión de Permisos</h2>

        <div class="flex gap-2">
            <input
                wire:model.live.debounce.300ms="search"
                type="text"
                placeholder="Buscar permiso o guard..."
                class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 px-3 py-2 border"
            />
            <button
                wire:click="openCreate"
                class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500"
            >
                + Nuevo Permiso
            </button>
        </div>
    </div>

    {{-- Tabla --}}
    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">ID</th>
                    <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">Nombre del Permiso</th>
                    <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">Guard</th>
                    <th class="px-4 py-2 text-right text-xs font-medium uppercase text-gray-500">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @forelse ($this->permissions as $permission)
                    <tr>
                        <td class="px-4 py-2 text-sm text-gray-600">{{ $permission->id }}</td>
                        <td class="px-4 py-2 text-sm font-medium text-gray-800">
                            <span class="inline-flex items-center rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-700/10">
                                {{ $permission->name }}
                            </span>
                        </td>
                        <td class="px-4 py-2 text-sm text-gray-600 capitalize">{{ $permission->guard_name }}</td>
                        <td class="px-4 py-2 text-right">
                            <button
                                wire:click="edit({{ $permission->id }})"
                                class="text-indigo-600 hover:text-indigo-900 text-sm font-medium mr-3"
                            >Editar</button>
                            <button
                                wire:click="delete({{ $permission->id }})"
                                wire:confirm="¿Seguro que deseas eliminar este permiso? Se revocará de todos los roles que lo tengan asignado."
                                class="text-red-600 hover:text-red-900 text-sm font-medium"
                            >Eliminar</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-6 text-center text-sm text-gray-500">
                            No hay permisos registrados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Paginación --}}
    <div class="mt-4">
        {{ $this->permissions->links() }}
    </div>

    {{-- Modal Crear / Editar --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm">
            <div class="w-full max-w-lg rounded-lg bg-white shadow-xl">
                <div class="flex items-center justify-between border-b px-6 py-4">
                    <h3 class="text-lg font-semibold text-gray-800">
                        {{ $editMode ? 'Editar Permiso' : 'Nuevo Permiso' }}
                    </h3>
                    <button wire:click="resetForm" class="text-gray-400 hover:text-gray-600 text-2xl leading-none">&times;</button>
                </div>

                <form wire:submit="save" class="px-6 py-4 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Nombre del Permiso</label>
                        <input 
                            wire:model="name" 
                            type="text" 
                            class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 border px-3 py-2"
                            placeholder="ej: create users, edit medications, delete sales"
                        >
                        <p class="mt-1 text-xs text-gray-500">Se recomienda usar el formato: <span class="font-mono text-indigo-600">acción recurso</span> (ej: <span class="font-mono">view reports</span>).</p>
                        @error('name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Guard</label>
                        <select 
                            wire:model="guard_name" 
                            class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 border px-3 py-2"
                        >
                            <option value="web">web (Panel de administración)</option>
                            <option value="api">api (API REST / Mobile)</option>
                        </select>
                        @error('guard_name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex justify-end gap-2 pt-4 border-t mt-4">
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