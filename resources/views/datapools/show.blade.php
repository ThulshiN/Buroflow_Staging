<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                {{ __('Data Pool Details') }}
            </h2>

            <div class="flex space-x-4">
                <!-- Data Consumption Button -->
                <a href="{{ route('datapools.dataConsumption', ['id' => $datapool]) }}" class="inline-flex btn indigo" style="justify-content: center; width: 250px; width: 230px; " wire:loading.attr="disabled" type="submit">
                    <span>View Data Consumption</span>
                </a>

                <!-- Actions Dropdown Menu -->
                <x-jet-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <x-ui.forms.btn-load label="Actions" id="Action-button"
                                            icon='<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM3.75 12h.007v.008H3.75V12zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm-.375 5.25h.007v.008H3.75v-.008zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                                        </svg>'>
                        </x-ui.forms.btn-load>
                    </x-slot>

                    <x-slot name="content">
                        <!-- Data Pool Management -->
                        <x-jet-dropdown-link href="{{ route('datapools.manage.add', ['id' => $datapool]) }}">
                            {{ __('Add Service') }}
                        </x-jet-dropdown-link>

                        <x-jet-dropdown-link href="{{ route('datapools.manage.add.fromFile', ['id' => $datapool]) }}">
                            {{ __('Add Services From File') }}
                        </x-jet-dropdown-link>

                        <x-jet-dropdown-link href="{{ route('datapools.manage.transfer.fromFile', ['id' => $datapool]) }}">
                            {{ __('Transfer Services From File') }}
                        </x-jet-dropdown-link>

                        <x-jet-dropdown-link href="{{ route('datapools.add-bolton', ['id' => $datapool]) }}">
                            {{ __('Add Data Top-Up') }}
                        </x-jet-dropdown-link>

                        <x-jet-dropdown-link href="{{ route('datapools.manage', ['id' => $datapool]) }}">
                            {{ __('Manage Service Data Limits') }}
                        </x-jet-dropdown-link>

                        <x-jet-dropdown-link href="#" x-on:click.prevent="$dispatch('open-delete-modal', { message: 'Are you sure you want to delete this data pool?' })">
                            {{ __('Delete Data Pool') }}
                        </x-jet-dropdown-link>

                        {{-- <livewire:datapools.data-pool-delete :datapool_id="$datapool" /> --}}
                    </x-slot>
                </x-jet-dropdown>
            </div>

        </div>
    </x-slot>


    <div class="mx-auto mt-4">
        <div class="bg-white shadow-xl rounded-xl">
            @if($datapool)
                <livewire:datapools.data-pool-show :id=$datapool />
            @endif
        </div>
    </div>

    <div class="mx-auto mt-6">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold leading-tight text-gray-800">
                {{ __('Data Pool Services') }}
            </h2>

        </div>
        <div class="overflow-hidden bg-white shadow-xl sm:rounded-lg mt-4">
            @if($datapool)
                <livewire:datapools.mobile-services.list-data-pool-services :datapool_id="$datapool" />
            @endif
        </div>
    </div>

   <!-- Modal -->
   @php
        $dataPool = App\Models\DataPool::find($datapool);

        $mobile_services_in_pool = App\Models\MobileService::where('datapool_id', $datapool)
            ->orderBy('created_at', 'DESC')
            ->get();

        // Check if there are mobile services in the pool
        $hasMobileServices = $mobile_services_in_pool->count() > 0;
    @endphp

    <!-- Show a confirmation modal if there are no services in the pool -->
    @unless($hasMobileServices)
        <!-- Modal -->
        <div x-data="{ isOpen: false, message: '' }" x-on:open-delete-modal.window="isOpen = true; message = $event.detail.message">
            <div x-show="isOpen" x-cloak>
                <!-- Background Overlay -->
                <div class="fixed inset-0 z-40 bg-gray-800 opacity-50"></div>
                <div class="fixed inset-0 z-50 flex items-center justify-center overflow-x-hidden overflow-y-auto outline-none focus:outline-none">
                    <div class="relative w-auto max-w-lg mx-auto">
                        <!--content-->
                        <div class="border-0 rounded-lg shadow-lg relative flex flex-col w-full bg-white outline-none focus:outline-none">
                            <!--header-->
                            <div class="flex items-start justify-between p-4 border-b border-solid border-gray-300 rounded-t">
                                <h3 class="text-lg font-semibold text-black">Are you sure you want to delete this data pool?</h3>
                            </div>
                            <!--footer-->
                            <div class="flex items-center justify-center p-4">
                                <a href="{{ route('datapools.delete', ['id' => $datapool]) }}" class="bg-indigo-500 text-white active:bg-indigo-600 font-bold uppercase text-sm px-6 py-3 rounded shadow hover:shadow-lg outline-none focus:outline-none mr-2 mb-1" style="transition: all 0.15s ease 0s;">
                                    Yes
                                </a>
                                <div class="w-4"></div>
                                <button class="text-black border border-black font-bold uppercase px-6 py-3 text-sm outline-none focus:outline-none mb-1" type="button" style="transition: all 0.15s ease 0s;" x-on:click="isOpen = false">
                                    No
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    @else
        <!-- Show a notification modal if there are services in the pool -->
        <!-- Modal -->
        <div x-data="{ isOpen: false, message: '' }" x-on:open-delete-modal.window="isOpen = true; message = $event.detail.message">
            <div x-show="isOpen" x-cloak>
                <!-- Background Overlay -->
                <div class="fixed inset-0 z-40 bg-gray-800 opacity-50"></div>
                <div class="fixed inset-0 z-50 flex items-center justify-center overflow-x-hidden overflow-y-auto outline-none focus:outline-none">
                    <div class="relative w-auto max-w-lg mx-auto">
                        <!-- Content -->
                        <div class="bg-white rounded-lg shadow-xl relative flex flex-col w-full outline-none focus:outline-none">
                            <!-- Header -->
                            <div class="flex items-center justify-between p-4 border-b border-solid border-red-300 rounded-t">
                                <div class="flex items-center">
                                    <svg class="w-6 h-6 text-red-500 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                                    </svg>
                                    <h3 class="text-lg font-semibold text-red-700">Pool cannot be deleted as it contains services</h3>
                                </div>
                                <!-- Close button -->
                                <button class="p-1 bg-transparent border-0 text-black opacity-5 text-2xl leading-none font-semibold outline-none focus:outline-none" x-on:click="isOpen = false">
                                    <span class="bg-transparent text-black opacity-5 h-6 w-6 block outline-none focus:outline-none">×</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    @endif
</x-app-layout>

