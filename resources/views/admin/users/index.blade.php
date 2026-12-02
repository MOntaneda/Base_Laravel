<x-layouts::app.sidebar :title="__('Usuarios')">
    <flux:main>
        <h1 class="text-2xl font-bold mb-4">Usuarios Registrados</h1>
       <livewire:admin.users.user-index />

    </flux:main>
</x-layouts::app.sidebar>