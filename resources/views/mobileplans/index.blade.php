<x-app-layout>
    <x-slot name="header">
        <h2 class="text-2xl font-semibold leading-tight text-gray-800">
            {{ __('Mobile Plans') }}
        </h2>
        {{-- <div class="flex justify-end">

            <a class="btn indigo" type="submit" href="{{ route('mobileplans.create')}}">
                Add Plan
            </a>
        </div> --}}
    </x-slot>

    <div class="mx-auto">

        <h2 class="text-l font-semibold leading-tight text-gray-800" style="margin:10px;">
            Wholesale Plans
        </h2>
        <div class="overflow-hidden bg-white shadow-xl sm:rounded-lg">


            <livewire:mobileplans.list-whole-sale-plans />

        </div>
        <br>
        @php
            $current_reseller = App\Models\Reseller::on('tenant')->first();
            $is_retail_billing = $current_reseller->retail_billing;
        @endphp
        @if ($is_retail_billing == 'yes' || tenant()->id === 'admin2')
            <h2 class="text-l font-semibold leading-tight text-gray-800" style="margin:10px;">
                Retail Plans
            </h2>
            <div class="overflow-hidden bg-white shadow-xl sm:rounded-lg">
                <livewire:mobileplans.list-retail-plans />
            </div>
        @endif
        <br>
        @if (tenant()->id === 'admin2')
        <h2 class="text-l font-semibold leading-tight text-gray-800" style="margin:10px;">
            Vendor Plans
        </h2>
        <div class="overflow-hidden bg-white shadow-xl sm:rounded-lg">
            <livewire:mobileplans.list-mobileplans />
        </div>
        @endif
    </div>

</x-app-layout>
