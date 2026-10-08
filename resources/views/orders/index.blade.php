<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            @if($order_status == 'new-order')
                {{ __('New Orders') }}
            @elseif($order_status == 'pending')
                {{ __('Pending Confirmation') }}
            @elseif($order_status == 'order-lodged')
                {{ __('Order Lodged') }}
            @elseif ($order_status == 'rejected')
                {{ __('Rejected') }}
            @elseif ($order_status == 'completed')
                {{ __('Completed') }}
            @elseif ($order_status == 'cancelled')
                {{ __('Cancelled') }}
            @else
                {{ __('Orders') }}
            @endif
        </h2>
        <div class="flex justify-end gap-3">
            <a class="btn indigo" type="submit" href="{{ route('mobileplans.assign')}}">
                <span>Create Order</span>
            </a>
            @php
                $tenant_id = tenant()->id;
            @endphp
            @if ($tenant_id === 'admin2')
            <a class="btn indigo" type="submit" href="{{ route('bulkporting')}}">
                <span>Bulk Actions</span>
            </a>
            @endif
        </div>
    </x-slot>



    <div class="mx-auto">
        <div class="overflow-hidden bg-white shadow-xl sm:rounded-lg">
            <livewire:orders.list-orders :order_status="$order_status"/>
        </div>
    </div>




</x-app-layout>
