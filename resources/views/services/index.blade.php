<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ __('Services') }}
        </h2>
    </x-slot>

    <div class="mx-auto">
        <div class="overflow-hidden bg-white shadow-xl sm:rounded-lg">
            <livewire:services.list-services />
        </div>
    </div>

    <script>
        // document.addEventListener('onchange', function() {
        //     var element = document.getElementById('mountedTableActionData.wholesale_package_id');
        //     if (element) {
        //         alert('dkdkd');
        //     } else {
        //         console.log('Element not found');
        //     }
        // });
        // document.getElementById('mountedTableActionData.wholesale_package_id').addEventListener('onchange   ', function() {
        //     alert('test');
        // });
    </script>

    <style>
        .max-w-\[14rem\] {
    max-width: 18rem !important;
}
        </style>


</x-app-layout>
