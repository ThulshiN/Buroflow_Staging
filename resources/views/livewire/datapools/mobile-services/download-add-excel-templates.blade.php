<div class="relative ml-1">
    <x-jet-dropdown align="right" width="60">
        <x-slot name="trigger">

            <x-ui.forms.btn-load label="Download Templates" id="Action-button"
                                icon='<svg class="w-6 h-6 text-gray-800 dark:text-white" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"> <path stroke="white" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 13V4M7 14H5a1 1 0 0 0-1 1v4c0 .6.4 1 1 1h14c.6 0 1-.4 1-1v-4c0-.6-.4-1-1-1h-2m-1-5-4 5-4-5m9 8h0"/>
                                </svg>'>
            </x-ui.forms.btn-load>
        </x-slot>

        <x-slot name="content">
            <!-- Download Excel Template -->
            <div>
                <x-jet-dropdown-link href="#" wire:click="download_add_services_template">
                    {{ __('Add Services Template') }}
                </x-jet-dropdown-link>

                <x-jet-dropdown-link href="#" wire:click="download_add_services_with_option_template">
                    {{ __('Add Services With Option Template') }}
                </x-jet-dropdown-link>
            </div>

        </x-slot>
    </x-jet-dropdown>
</div>
