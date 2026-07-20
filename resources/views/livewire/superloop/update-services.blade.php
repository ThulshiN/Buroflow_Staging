<div class="p-6 bg-white shadow rounded-xl">
    <div class="flex justify-between items-center mb-4">
        <x-slot name="header">
            <h2 class="text-xl font-semibold text-gray-800 leading-tight">
                {{ "Update Service" }}
            </h2>
        </x-slot>
    </div>
    <form class="p-6" wire:submit.prevent="submit">
        {{ $this->form }}
	</form>
<script defer>
(function() {
    function downloadAddressFinder() {
        var script = document.createElement('script');
        script.src = 'https://api.addressfinder.io/assets/v3/widget.js';
        script.async = true;
        script.onload = initAddressFinder;
        document.body.appendChild(script);
    }

    function initAddressFinder() {
        var input = document.getElementById('service_address');
        if (!input) return;

        var widget = new AddressFinder.Widget(
            input,
            'UF34MCPRN6YV9LDHAX8Q',
            'AU',
            { address_params: { gnaf: "1" } }
        );

        widget.on('address:select', function(fullAddress, metaData) {
            Livewire.emit('autocompleted', metaData);
        });
    }

    document.addEventListener('serviceAddressRendered', downloadAddressFinder);
})();
</script>
<script>
    document.addEventListener('livewire:load', function () {
        window.addEventListener('confirm-submit', event => {
            if (confirm(event.detail.message)) {
                window.livewire.emit('proceedSubmit');
            }
        });
    });
</script>
</div>

