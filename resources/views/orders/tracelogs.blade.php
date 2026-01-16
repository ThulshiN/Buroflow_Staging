<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">

            {{ __('Octane Trace Logs') }}

        </h2>
    </x-slot>



    <div class="mx-auto">
        <div class="overflow-hidden bg-white shadow-xl sm:rounded-lg">
            <livewire:orders.list-trace-logs/>
        </div>
    </div>




</x-app-layout>
