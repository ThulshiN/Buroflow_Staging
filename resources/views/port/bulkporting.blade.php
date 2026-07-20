<x-app-layout>
    <x-slot name="header">
        {{-- <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Bulk Porting') }}
        </h2> --}}
    </x-slot>

    <div class="mx-auto">
        <div class="bg-white shadow-xl rounded-xl">
            <livewire:port.bulkporting/>
        </div>
    </div>
        <br>
        @if (tenant()->id === 'admin2')
        <h2 class="text-l font-semibold leading-tight text-gray-800" style="margin:10px;">
            Report History
        </h2>
        <div class="overflow-hidden bg-white shadow-xl sm:rounded-lg">
            <livewire:port.bulk-order-details />
        </div>
        @endif
    

</x-app-layout>