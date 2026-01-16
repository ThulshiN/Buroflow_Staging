<div>
    <form class="p-6" wire:submit.prevent="submit">
        {{ $this->form }}
        <div class="flex justify-end py-6">
            <x-filament::button
                type="submit"
                color="primary"
                wire:click="submit"
            >
                Submit
            </x-filament::button>
        </div>
    </form>
</div>
