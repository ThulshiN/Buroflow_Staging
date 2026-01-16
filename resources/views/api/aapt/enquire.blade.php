<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ __('AAPT NBN Service Details') }}
        </h2>
    </x-slot>

    <div class="mx-auto">
        <div class="bg-white shadow-xl rounded-xl">
            <div class="grid grid-cols-2 gap-3">
                <div class="px-3 py-4 prose">
                    <h2>Service Details - {{ $enquiries['serviceOrderDetails'][0]['serviceOrderID'] }}</h2>

                    <p>
                        <b>Address Type:</b> <br>
                        @isset ($enquiries['siteAddress']['subAddressType'])
                            {{ $enquiries['siteAddress']['subAddressType'] }} 
                        @endisset<br>
                        <b>Address:</b> <br>
                        @isset ( $enquiries['siteAddress']['subAddressNumber'] )
                            Unit: {{ $enquiries['siteAddress']['subAddressNumber'] }} <br>
                        @endisset
                        {{ $enquiries['siteAddress']['streetNumber'] }} {{ $enquiries['siteAddress']['streetName'] }} {{ $enquiries['siteAddress']['streetType'] }} <br>
                        {{ $enquiries['siteAddress']['suburb'] }}, {{ $enquiries['siteAddress']['state'] }} {{ $enquiries['siteAddress']['postcode'] }}
                    </p>
                    <p>
                        <b>LOC ID:</b> {{ $enquiries['serviceDetails']['nationalWholesaleBroadbandService']['nbnLocationID'] }} <br>
                        <b>AAPT Standard Access Service Order ID:</b> {{ $enquiries['serviceOrderDetails'][1]['serviceOrderID'] }}
                    </p>
                    <p>
                        <b>Access Type:</b> {{ $enquiries['serviceDetails']['nationalWholesaleBroadbandService']['accessType'] }} <br>
                        <b>Technology Type:</b> {{ $enquiries['technologyType'] }}
                    </p>
                    <p>
                        <b>Service Speed:</b> {{ $enquiries['serviceDetails']['nationalWholesaleBroadbandService']['serviceSpeed'] }}
                    </p>
                    <p>
                        <b>Installation Date:</b> {{ $enquiries['serviceDetails']['nationalWholesaleBroadbandService']['installationDate'] }}
                    </p>
                </div>
                <div class="px-3 py-4 prose">
                    {{-- <h2>Col Two</h2> --}}

                    @if (in_array($enquiries['technologyType'], ['FTTC', 'HFC']))
                        <!-- Form for handleDeviceReset -->
                        <p>
                            <form action="{{ url('/aapt/device-reset') }}" method="POST">
                            @csrf
                            <input type="hidden" name="serviceOrderID" value="{{ $enquiries['serviceOrderDetails'][1]['serviceOrderID'] }}">
                            <input type="hidden" name="technologyType" value="{{ $enquiries['technologyType'] }}">
                            <input type="submit" value="Reset NBN - {{ $enquiries['technologyType'] }} Device" class="btn primary">
                            </form>
                        </p>
                    @endif 
                    @if (in_array($enquiries['technologyType'], ['FTTC', 'FTTB', 'FTTN', 'FTTP', 'NFAS' ]))
                    <p>
                        <!-- Form for handleSecondApiCall -->
                        <form action="{{ url('/aapt/portreset') }}" method="POST">
                            @csrf
                            <input type="hidden" name="serviceOrderID" value="{{ $enquiries['serviceOrderDetails'][1]['serviceOrderID'] }}">
                            <input type="hidden" name="technologyType" value="{{ $enquiries['technologyType'] }}">
                            <input type="submit" value="Reset NBN - {{ $enquiries['technologyType'] }} Port" class="btn primary">
                        </form>
                    </p>
                    @endif
                    <br>
                    <b>Conversation ID: </b>{{ $enquiries['conversationID'] }} <br>
                    <div id="spinner" hidden>
                        <div>
                            <p><b>Polling NBN</b></p>
                            <img src="{{url('/images/loading-bar.gif')}}" alt="">
                        </div>
                    </div>
                    <b>NBN Status:</b> <span id="testStatus"></span> <br>
                    <b>NBN Result:</b> <span id="testResult"></span> <br> <br>
                    <div id="uniDResult" hidden>
                        <b>UNI D Status:</b> <span id="uniDStatus"></span> <br>
                        <b>Port Number:</b> <span id="portNumber"></span> <br>
                        <b>Link State:</b> <span id="linkState"></span> <br>
                        <b>Current State:</b> <span id="currentState"></span> <br>
                        <b>Configuration State:</b> <span id="configurationState"></span> <br>
                        <b>MAC Address:</b> <span id="macAddress"></span>
                    </div>
                    <div id="ntdResult" hidden>
                        <b>NTD Status:</b> <span id="ntdStatus"></span> <br>
                        <b>CPE Link Type:</b> <span id="cpeLinkType"></span> <br>
                        <b>Cable Modem Uptime In Seconds:</b> <span id="cableModemUptimeInSeconds"></span> <br>
                    </div>
                    <div id="ncdResult" hidden>
                        <b>NCD UNI-D Status</b> <br>
                        <span id="ncdUniDStatus"></span> <br>
                    </div>
                    <div id="lineStateResult" hidden>
                        <b>Line State Results</b> <br>
                        <span id="lineState"></span> <br>
                    </div>
                    <div id="testError" hidden>
                        <h3>NBN {{ $enquiries['serviceOrderDetails'][0]['serviceOrderID'] }} Error Detail:</h3>
                        <b>Error Description:</b> <span id="errorDescription"></span> <br>
                        <b>Error Code:</b> <span id="errorCode"></span> <br>
                    </div>
                </div>
            </div>
            
        </div>

        <script>
            let retryCount = 0;
            const maxRetries = 10;
            let conversationID = "{{ $enquiries['conversationID'] }}";
            let conversationId = "{{ $enquiries['conversationID'] }}";
            console.log("conversationId: ", conversationId);
    
            function formatNcdUniDStatus(data) {
                let result = '';
                if (data && data.resourceStateHistory && data.resourceStateHistory.nameValuePair) {
                    data.resourceStateHistory.nameValuePair.forEach(pair => {
                        result += `<b>${pair.attributeName}:</b> ${pair.attributeValue} <br/>`;
                    });
                }
                return result;
            }
    
            function formatLineState(data) {
                let result = '';
                if (data && data.avcServiceStateHistory && data.avcServiceStateHistory.nameValuePair) {
                    data.avcServiceStateHistory.nameValuePair.forEach(pair => {
                        result += `<b>${pair.attributeName}:</b> ${pair.attributeValue} <br/>`;
                    });
                }
                return result;
            }
    
            function pollAPI() {
                // Show spinner
                document.getElementById('spinner').removeAttribute('hidden'); // Show spinner when polling starts
                // Prepare FormData
                let formData = new FormData();
                formData.append('conversationID', conversationId);
    
                // Log FormData contents for debugging
                formData.forEach((value, key) => {
                    console.log(`${key}: ${value}`);
                });
    
                fetch('{{ url("/aapt/poll") }}', {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: formData
                })
                .then(response => response.json())
                
                .then(data => {
                    if (data.nbnDiagnosticTestDetail && (data.nbnDiagnosticTestDetail.testStatus === "Completed" || data.nbnDiagnosticTestDetail.testStatus === "Rejected" || data.nbnDiagnosticTestDetail.testStatus === "Cancelled")) {
                        // Hide spinner
                        document.getElementById('spinner').setAttribute('hidden', true); // Hide spinner on success
                        
                        // Condition met, stop polling
                        clearInterval(pollingInterval);
                        // Handle the data as needed, e.g., display results or navigate to another page
                        document.getElementById('testStatus').innerText = data.nbnDiagnosticTestDetail.testStatus;
                        document.getElementById('testResult').innerText = data.nbnDiagnosticTestDetail.testResult;
                        if (data.uniDStatusTestResultDetail) {
                            document.getElementById('uniDResult').removeAttribute('hidden');
                            document.getElementById('uniDStatus').innerText = data.uniDStatusTestResultDetail.operationalState;
                            document.getElementById('portNumber').innerText = data.uniDStatusTestResultDetail.portNumber
                            document.getElementById('linkState').innerText = data.uniDStatusTestResultDetail.linkState
                            document.getElementById('currentState').innerText = data.uniDStatusTestResultDetail.currentState
                            document.getElementById('configurationState').innerText = data.uniDStatusTestResultDetail.configurationState
                            document.getElementById('macAddress').innerText = data.uniDStatusTestResultDetail.macAddress
                        }
                        if (data.ntdStatusTestResultDetail) {
                            document.getElementById('ntdResult').removeAttribute('hidden');
                            document.getElementById('ntdStatus').innerText = data.ntdStatusTestResultDetail.cpeLinkState;
                            document.getElementById('cpeLinkType').innerText = data.ntdStatusTestResultDetail.cpeLinkType
                            document.getElementById('cableModemUptimeInSeconds').innerText = data.ntdStatusTestResultDetail.cableModemUptimeInSeconds
                        }
                        if (data.ncdUniDStatusResultDetail) {
                            document.getElementById('ncdResult').removeAttribute('hidden');
                            document.getElementById('ncdUniDStatus').innerHTML = formatNcdUniDStatus(data.ncdUniDStatusResultDetail);
                        }
                        if (data.lineStateTestResultDetail) {
                            document.getElementById('lineStateResult').removeAttribute('hidden');
                            document.getElementById('lineState').innerHTML = formatLineState(data.lineStateTestResultDetail);
                        }
                        if(data.nbnDiagnosticTestDetail.testResult != 'Passed') {
                        document.getElementById('testError').removeAttribute('hidden');
                        document.getElementById('errorCode').innerText = data.nbnDiagnosticTestDetail.testErrorDetail.nbnDiagnosticTestErrorDetail.errorCode;
                        document.getElementById('errorDescription').innerText = data.nbnDiagnosticTestDetail.testErrorDetail.nbnDiagnosticTestErrorDetail.errorDescription;
                    }
                    } else {
                        retryCount++;
                        if (retryCount >= maxRetries) {
                            clearInterval(pollingInterval);
                            alert('Maximum retries reached.');
                        }
                    }
                })
                .catch(error => {
                    // Hide spinner
                    document.getElementById('spinner').setAttribute('hidden', true); // Hide spinner on error
                    // Handle the error
                    console.error('Error polling API:', error);
                    retryCount++;
                    if (retryCount >= maxRetries) {
                        clearInterval(pollingInterval);
                        alert('Maximum retries reached.');
                    }
                });
            }
    
            const pollingInterval = setInterval(pollAPI, 5000);  // Poll every 5 seconds
    
        </script>
    
</x-app-layout>