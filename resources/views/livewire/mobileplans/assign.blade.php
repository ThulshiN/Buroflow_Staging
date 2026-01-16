<div>
    @if(session()->has('order-done'))
       @php session()->forget('order-done');  @endphp
        <script>
        // alert('ltest');
        console.log('test');

        window.location.href="http://admin.localhost:8000/orders?order_status=new-order";
        console.log('test2');
        window.location.reload(true);
    </script>
    @endif
    @if (session()->has('errors'))
        <div class="alert alert-danger">
            @foreach (session('errors') as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form class="p-6" wire:submit.prevent="submit">
        {{ $this->form }}
    </form>



    <script>
        window.addEventListener('DOMContentLoaded', () => {
            Livewire.on('externalRedirect', data => {
                window.location.href = data.url;
            });
        });
    </script>
    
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
