<div>
    <form class="p-6" wire:boot="boot" wire:submit.prevent="submit">
        {{ $this->form }}
        {{-- <div class="flex justify-end py-6">
            <div class="mr-auto" wire:loading>
                Updating Customer. Please wait...
            </div>
            <x-ui.forms.btn-load label="Update Customer" loadingLabel='Creating' />
        </div> --}}
    </form>
    <script defer>
        (function() {
            var widget, initAddressFinder = function() {
                var serviceAddressElement = document.getElementById('service_address');
                if (!serviceAddressElement) {
                    console.error('Service Address input element was not found.');
                    return;
                }

                widget = new AddressFinder.Widget(
                    serviceAddressElement,
                    'UF34MCPRN6YV9LDHAX8Q',
                    'AU', {
                        "address_params": {
                            "gnaf": "1"
                        },
                        "empty_content": "No matching address"
                    }
                );

                widget.on('address:select', function(fullAddress, metaData) {
                    Livewire.emit('autocompleted', metaData);
                });
            };

            function downloadAddressFinder() {
                var script = document.createElement('script');
                script.src = 'https://api.addressfinder.io/assets/v3/widget.js';
                script.async = true;
                script.onload = initAddressFinder;
                document.body.appendChild(script);
            }

            document.addEventListener('serviceAddressRendered', downloadAddressFinder);
        })();
    </script>
</div>
