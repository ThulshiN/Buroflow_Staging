<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Update Order') }}
        </h2>
    </x-slot>

    <div class="mx-auto">
        <div class="bg-white shadow-xl rounded-xl">
            <livewire:orders.edit-order :order="$order" :porting_tab_header="$porting_tab_header" />
        </div>
    </div>
</x-app-layout>
