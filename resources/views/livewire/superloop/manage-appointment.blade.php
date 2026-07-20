<div class="p-6 bg-white shadow rounded space-y-4">
    <form wire:submit.prevent="submit">
        {{ $this->form }}

        {{-- Buttons block --}}
        <div class="mt-4 flex flex-wrap items-center gap-3">
            {{-- Find Availabilities --}}
            <x-filament::button
                type="submit"
                wire:target="submit"
                wire:loading.attr="disabled"
                loading-label="Processing"
                color="primary"
            >
                Find Availabilities
            </x-filament::button>

            {{-- Reschedule Button (only if portId is set) --}}
                <x-filament::button
                    type="button"
                    wire:click="reschedule"
                    wire:target="reschedule"
                    wire:loading.attr="disabled"
                    loading-label="Rescheduling..."
                    color="secondary"
                >
                    Reschedule
                </x-filament::button>
        </div>
    </form>
</div>
