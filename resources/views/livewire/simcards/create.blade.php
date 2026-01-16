<div>
    <form class="p-6" wire:submit.prevent="submit" enctype="multipart/form-data">
        {{ $this->form }}

        @if($csv_upload_or_not && $batch_or_single)
        <div class="ml-4">
            <x-filament::link wire:click="downloadTemplate" class="cursor-pointer">
                Download Template
            </x-filament::link>
        </div>
        @endif

        <div class="flex justify-end py-6">
            <div class="mr-auto" wire:loading>
                Uploading. Please wait...
            </div>
            <x-ui.forms.btn-load label="Upload SIM Details" loadingLabel='Uploading' />
        </div>
    </form>
</div>