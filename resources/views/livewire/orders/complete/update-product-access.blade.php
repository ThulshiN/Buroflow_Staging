<form class="col-sm-12" wire:submit.prevent="submit">
    {{ $this->form }}
    <?php
        $service = $order->getService($order->order_id);
    ?>
    @if(!$service->update_access_sent)
        <div class="flex justify-end py-6">
            <x-ui.forms.btn-submit label="Save"  />
        </div>
    @else
        <br>
        <p class="text-red-500 font-bold"> This action may take 15–30 minutes to complete. Please wait at least 30 minutes before making another change</p>
        {{-- <p class="text-red-500 font-bold">You have already submitted. Please wait 15 minutes before submitting again.</p> --}}
        <div class="flex justify-end py-6">
            <div class="mr-auto" wire:loading>
                Updating Details. Please wait...
            </div>
            <x-ui.forms.btn-submit :disabled="true" label="Save" class="bg-gray-500"  />
        </div>
    @endif
</form>
<style>
.justify-between{
    justify-content: flex-start !important;
}
    </style>
