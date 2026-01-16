<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ __('AAPT NBN Service Diagnositcs') }}
        </h2>
    </x-slot>
    
    <!-- This example requires Tailwind CSS v2.0+ -->
    <div class="mx-auto">
        <div class="bg-white shadow-xl rounded-xl">
            <div class="grid grid-cols-2 gap-3">
                <div class="px-3 py-4 prose">
                    <h2>NBN Resets: Port and NCD/NTD Device</h2>
                    <!-- Check for a flash 'error' message in the session -->
                    @if(session('error'))
                    <div class="alert alert-danger">
                        {{ session('error') }}
                    </div>
                    @endif
                    <p>&nbsp;</p>
                    <form action="{{ url('/aapt') }}" method="post" id="aaptStart">
                        @csrf
                        <label for="serviceID"><b>Service ID</b></label> <br>
                        <input type="text" name="serviceID" id="serviceID"> <br>
                        <label for="serviceID">Use the Service ID only. Like: 500000000</label> <br><br>
                        <input type="submit" value="Select Service" class="btn primary">
                    </form>

                    <p><b>Checking AAPT directly.<br>Please wait 2 minutes for a response from AAPT.</b> <br>If there is an error it will display the error message.</p>
                    <div id="spinner" hidden>
                        <div><p><b>Polling AAPT</b></p><img src="{{url('/images/loading-bar.gif')}}" alt=""></div>
                    </div>
                </div>
                <divclass="px-3 py-4 prose">
                    @if(session('error'))
                    <div class="alert alert-danger">
                        {{ session('error') }}
                    </div>
                    @endif
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul>
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('aaptStart');
            form.addEventListener('submit', function (e) {
                // Optional: prevent the default form submission if you handle the submission via Livewire or AJAX
                // e.preventDefault();
                
                // Display the spinner div
                const spinner = document.getElementById('spinner');
                spinner.hidden = false;
            });
        });
    </script>
</x-app-layout>