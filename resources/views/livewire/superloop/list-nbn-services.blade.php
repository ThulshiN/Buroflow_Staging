<div class="p-6 bg-white shadow rounded-xl">
    <div class="flex justify-between items-center mb-4">
        <x-slot name="header">
            <h2 class="text-xl font-semibold text-gray-800 leading-tight">
                {{ $header }}
            </h2>
        </x-slot>
    </div>

    @php
        $tenant_id = tenant()->id; // use 'admin2' as string
    @endphp

    @if(isset($tenant_id) && $tenant_id === 'admin2')
        <div class="flex justify-end space-x-4 mb-4">
            <a class="btn indigo" href="{{ route('superloop.create-nbn-service') }}">
                <span>Add Service</span>
            </a>
        </div>
    @endif

    {{ $this->table }}
</div>
