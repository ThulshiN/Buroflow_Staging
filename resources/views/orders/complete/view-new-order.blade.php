
<x-app-layout>
    <x-slot name="header">

    </x-slot>
    <style>
        .grid-container {
            display: grid;
            grid-template-columns: repeat(3, 1fr); /* Creates three columns of equal width */
            gap: 10px; /* Optional: adds some space between the columns */
        }

        .grid-item {
            padding: 10px; /* For some spacing */
        }
    </style>
    <div class="grid-container">
        <div class="grid-item">
            <livewire:orders.new.view-new-order-details :order="$order"/>
        </div>
        <div class="grid-item">
            <livewire:orders.new.view-new-order-address-details :order="$order"/>
            </div>
        <div class="grid-item">
            <livewire:orders.new.view-new-order-porting-details :order="$order"/>
        </div>
      </div>
</x-app-layout>
