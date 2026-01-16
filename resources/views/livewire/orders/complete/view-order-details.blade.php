<form class="col-sm-12" wire:submit.prevent="submit">
    {{ $this->form }}
    <?php
        $service = $order->getService($order->order_id);
    ?>
    @if($service->service_status == 'Active')
    <div class="flex justify-end py-6">
        <x-ui.forms.btn-submit label="Update"  />
    </div>
    @endif

</form>