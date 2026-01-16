
<div class="row">
    <div class="col-sm-12">
        <form class="col-sm-12" wire:submit.prevent="submit">
            {{ $this->form }}
            {{-- <div class="flex justify-end py-6">
                <div class="mr-auto" wire:loading>
                    Updating Customer. Please wait...
                </div>
                <x-ui.forms.btn-load label="Update Customer" loadingLabel='Creating' />
            </div> --}}
        </form>
    </div>

</div>



