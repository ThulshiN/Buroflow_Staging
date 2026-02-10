<div class="p-6 bg-white shadow rounded-xl">
    <div class="flex justify-between items-center mb-4">
        <x-slot name="header">
            <h2 class="text-xl font-semibold text-gray-800 leading-tight">
                {{ ('Radius IP List')  }}
            </h2>
        </x-slot>
    </div>    
    {{ $this->table }}
</div>
