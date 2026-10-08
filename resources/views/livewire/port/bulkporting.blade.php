<div>

    <form class="p-6" wire:submit.prevent="submit">
        {{ $this->form }}
        <div class="flex justify-end py-6">
            <!-- Submit Button -->
            @if($action === 'Upload Data')
        		<x-filament::button
            		type="submit"
            		color="primary"
            		wire:loading.attr="disabled"
            		wire:target="submit"
        		>
            		<span wire:loading.remove wire:target="submit">
                		Submit
            		</span>

            		<span wire:loading wire:target="submit">
                		Processing...
            		</span>
        		</x-filament::button>

            <!-- Download Button -->
            @elseif($action === 'Download')
            <x-filament::button
            	type="button"
            	color="secondary"
            	wire:click="downloadTemplate"
            	wire:loading.attr="disabled"
            >
                Download Template
            </x-filament::button>
            @endif
        </div>
    </form>
</div>
