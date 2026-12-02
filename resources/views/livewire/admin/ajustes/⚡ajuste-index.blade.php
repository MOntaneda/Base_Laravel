<?php

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use Livewire\Attributes\Computed;
use App\Models\Ajuste;
use Illuminate\Support\Facades\Storage;

new class extends Component
{
    use WithPagination, WithFileUploads;

    public string $search = '';

    // Campos del formulario
    public ?int $ajuste_id = null;
    public string $nombre = '';
    public string $descripcion = '';
    public string $telefono = '';
    public string $email = '';
    public string $direccion = '';
    public string $divisa = '';
    public ?string $web = '';
    public $logo;
    public ?string $logoActual = null;

    public bool $showModal = false;
    public bool $editMode = false;

    protected function rules(): array
    {
        $uniqueEmail = 'required|email|max:150|unique:ajustes,email';
        if ($this->editMode && $this->ajuste_id) {
            $uniqueEmail .= ',' . $this->ajuste_id;
        }

        return [
            'nombre'      => 'required|string|max:150',
            'descripcion' => 'required|string|max:500',
            'telefono'    => 'required|string|max:30',
            'email'       => $uniqueEmail,
            'direccion'   => 'required|string|max:255',
            'divisa'      => 'required|string|max:10',
            'web'         => 'nullable|url|max:255',
            'logo'        => $this->editMode
                ? 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048'
                : 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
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
        $this->ajuste_id   = null;
        $this->nombre      = '';
        $this->descripcion = '';
        $this->telefono    = '';
        $this->email       = '';
        $this->direccion   = '';
        $this->divisa      = '';
        $this->web         = '';
        $this->logo        = null;
        $this->logoActual  = null;
        $this->editMode    = false;
        $this->showModal   = false;
        $this->resetValidation();
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $ajuste = Ajuste::findOrFail($id);

        $this->ajuste_id   = $ajuste->id;
        $this->nombre      = $ajuste->nombre;
        $this->descripcion = $ajuste->descripcion;
        $this->telefono    = $ajuste->telefono;
        $this->email       = $ajuste->email;
        $this->direccion   = $ajuste->direccion;
        $this->divisa      = $ajuste->divisa;
        $this->web         = $ajuste->web;
        $this->logoActual  = $ajuste->logo;
        $this->editMode    = true;
        $this->showModal   = true;
    }

    public function save(): void
    {
        $this->validate();

        $data = [
            'nombre'      => $this->nombre,
            'descripcion' => $this->descripcion,
            'telefono'    => $this->telefono,
            'email'       => $this->email,
            'direccion'   => $this->direccion,
            'divisa'      => $this->divisa,
            'web'         => $this->web,
        ];

        if ($this->logo) {
            if ($this->logoActual && Storage::disk('public')->exists($this->logoActual)) {
                Storage::disk('public')->delete($this->logoActual);
            }
            $data['logo'] = $this->logo->store('ajustes/logos', 'public');
        }

        if ($this->editMode && $this->ajuste_id) {
            Ajuste::findOrFail($this->ajuste_id)->update($data);
            session()->flash('message', 'Ajuste actualizado correctamente.');
        } else {
            Ajuste::create($data);
            session()->flash('message', 'Ajuste creado correctamente.');
        }

        $this->resetForm();
    }

    public function delete(int $id): void
    {
        $ajuste = Ajuste::findOrFail($id);

        if ($ajuste->logo && Storage::disk('public')->exists($ajuste->logo)) {
            Storage::disk('public')->delete($ajuste->logo);
        }

        $ajuste->delete();
        session()->flash('message', 'Ajuste eliminado correctamente.');
    }

    #[Computed]
    public function ajustes()
    {
        return Ajuste::where('nombre', 'like', "%{$this->search}%")
            ->orWhere('email', 'like', "%{$this->search}%")
            ->orWhere('divisa', 'like', "%{$this->search}%")
            ->orderBy('id', 'desc')
            ->paginate(10);
    }
};
?>

<div>
    {{-- Mensaje flash --}}
    @if (session()->has('message'))
        <div class="mb-4 rounded-md bg-green-50 p-4 border border-green-200">
            <div class="text-sm font-medium text-green-800">
                {{ session('message') }}
            </div>
        </div>
    @endif

    {{-- Cabecera + búsqueda --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
        <h2 class="text-2xl font-bold text-gray-800">Ajustes</h2>

        <div class="flex gap-2"> 
            <input
                wire:model.live.debounce.300ms="search"
                type="text"
                placeholder="Buscar por nombre, email o divisa..."
                class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 px-3 py-2 border"
            />
            <button
                wire:click="openCreate"
                class="inline-flex items-center rounded-md bg-sky-500 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-sky-300"
            >
                ➕ Nuevo
            </button>
        </div>
    </div>

    {{-- Tabla --}}
    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">Logo</th>
                    <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">Nombre</th>
                    <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">Email</th>
                    <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">Teléfono</th>
                    <th class="px-4 py-2 text-left text-xs font-medium uppercase text-gray-500">Divisa</th>
                    <th class="px-4 py-2 text-right text-xs font-medium uppercase text-gray-500">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @forelse ($this->ajustes as $ajuste)
                    <tr>
                        <td class="px-4 py-2">
                            @if ($ajuste->logo)
                                <img src="{{ asset('storage/' . $ajuste->logo) }}" class="h-10 w-10 rounded object-cover border" alt="Logo">
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-2 text-sm text-gray-800">{{ $ajuste->nombre }}</td>
                        <td class="px-4 py-2 text-sm text-gray-600">{{ $ajuste->email }}</td>
                        <td class="px-4 py-2 text-sm text-gray-600">{{ $ajuste->telefono }}</td>
                        <td class="px-4 py-2 text-sm text-gray-600">{{ $ajuste->divisa }}</td>
                        <td class="px-4 py-2 text-right">
                            <button
                                wire:click="edit({{ $ajuste->id }})"
                                class="inline-flex items-center rounded-md bg-amber-300 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-amber-200"
                            > 🖊 </button>
                            <button
                                wire:click="delete({{ $ajuste->id }})"
                                wire:confirm="¿Seguro que deseas eliminar este ajuste? Esta acción no se puede deshacer."
                                class="inline-flex items-center rounded-md bg-red-400 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-red-200"
                            > 🗑 </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-sm text-gray-500">
                            No hay ajustes registrados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table> 
    </div>

    {{-- Paginación --}}
    <div class="mt-4">
        {{ $this->ajustes->links() }}
    </div>

    {{-- Modal Crear / Editar --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-sm">
            <div class="w-full max-w-2xl rounded-lg bg-white shadow-xl">
                <div class="flex items-center justify-between border-b px-6 py-4">
                    <h3 class="text-lg font-semibold text-gray-800">
                        {{ $editMode ? 'Editar ajuste' : 'Nuevo ajuste' }}
                    </h3>
                    <button wire:click="resetForm" class="text-gray-400 hover:text-gray-600 text-2xl leading-none">&times;</button>
                </div>

                <form wire:submit="save" class="px-6 py-4 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Nombre</label>
                            <input wire:model="nombre" type="text" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 border px-3 py-2">
                            @error('nombre') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Email</label>
                            <input wire:model="email" type="email" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 border px-3 py-2">
                            @error('email') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Teléfono</label>
                            <input wire:model="telefono" type="text" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 border px-3 py-2">
                            @error('telefono') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">Divisa</label>
                            <input wire:model="divisa" type="text" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 border px-3 py-2" placeholder="USD, EUR, MXN...">
                            @error('divisa') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700">Dirección</label>
                            <input wire:model="direccion" type="text" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 border px-3 py-2">
                            @error('direccion') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700">Descripción</label>
                            <textarea wire:model="descripcion" rows="2" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 border px-3 py-2"></textarea>
                            @error('descripcion') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700">Web</label>
                            <input wire:model="web" type="url" class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 border px-3 py-2" placeholder="https://...">
                            @error('web') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700">Logo</label>
                            <input wire:model="logo" type="file" accept="image/*" class="mt-1 block w-full text-sm text-gray-600 file:mr-4 file:rounded-md file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100 border border-gray-300 rounded-md">
                            @error('logo') <span class="text-xs text-red-600">{{ $message }}</span> @enderror

                            @if ($logo)
                                <div class="mt-2">
                                    <span class="text-xs text-gray-500">Vista previa:</span>
                                    <img src="{{ $logo->temporaryUrl() }}" class="mt-1 h-20 w-20 rounded object-cover border">
                                </div>
                            @elseif ($editMode && $logoActual)
                                <div class="mt-2">
                                    <span class="text-xs text-gray-500">Logo actual:</span>
                                    <img src="{{ asset('storage/' . $logoActual) }}" class="mt-1 h-20 w-20 rounded object-cover border">
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t mt-4">
                        <button type="button" wire:click="resetForm"
                            class="rounded-md bg-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-300">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">
                            {{ $editMode ? '📝 Actualizar' : '•	💾 Guardar' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>