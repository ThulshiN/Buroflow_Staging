<div>
    <form class="p-6" wire:submit.prevent="submit">
        {{ $this->form }}
        <div class="flex justify-end py-6">
            <div class="mr-auto" wire:loading>
                Refreshing. Please wait...
            </div>
            <x-ui.forms.btn-load label="Refresh All" id="refresh-button" loadingLabel='Refreshing'/>
        </div>
    </form>
</div>
