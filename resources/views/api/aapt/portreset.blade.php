<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ __('AAPT NBN Port or Device Reset Progress') }}
        </h2>
    </x-slot>

    <div class="mx-auto">
        <div class="bg-white shadow-xl rounded-xl">
            <div class="grid grid-cols-2 gap-3">
                <div class="px-3 py-4 prose">
                    <h2>Port or Device Reset Detail</h2>

                    <p>
                        <b><i>Reset Status:</i></b> <br>
                        <b>Reset Status:</b> {{ $portReset['nbnDiagnosticTestDetail']['testStatus'] }} <br>
                        <b>Conversation Id:</b> {{ $portReset['nbnDiagnosticTestDetail']['conversationId'] }} <br>
                        <b>Reset Service:</b> {{ $portReset['service'] }}
                    </p>
                    <p><b>Please wait 2 minutes for a result response from NBN.<br>If there is an error it will display.</b></p>
                </div>
                <div class="px-3 py-4 prose">
                    <h2>AAPT {{ $portReset['service'] }} Detail</h2>
                    <div id="spinner" role="status" hidden>
                        <h3>NBN {{ $portReset['service'] }} is being actioned. Please wait.</h3>
                        <img src="{{url('/images/loading-bar.gif')}}" alt="">
                    </div>
                    <b>NBN {{ $portReset['service'] }} Status:</b> <span id="testStatus"></span> <br>
                    <b>NBN {{ $portReset['service'] }} Result:</b> <span id="testResult"></span> <br>
                    <b>NBN {{ $portReset['service'] }} Start:</b> <span id="startDateTime"></span> <br>
                    <b>NBN {{ $portReset['service'] }} Completion:</b> <span id="endDateTime"></span>
                    <div id="testError" hidden>
                        <h3>NBN {{ $portReset['service'] }} Error Detail:</h3>
                        <b>Error Description:</b> <span id="errorDescription"></span> <br>
                        <b>Error Code:</b> <span id="errorCode"></span> <br>
                    </div>
                </div>
            </div>
            
        </div>

    <script>
        let retryCount = 0;
        const maxRetries = 20;
        let conversationId = "{{ $portReset['nbnDiagnosticTestDetail']['conversationId'] }}";
        console.log("conversationId: ", conversationId);

        function pollAPI() {
            // Show spinner
            document.getElementById('spinner').removeAttribute('hidden'); // Show spinner when polling starts
            
            fetch('{{ url("/aapt/poll") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ conversationID: conversationId })
            })
            .then(response => response.json())
            .then(data => {
                if(data.nbnDiagnosticTestDetail && (data.nbnDiagnosticTestDetail.testStatus === "Completed" || data.nbnDiagnosticTestDetail.testStatus === "Rejected" || data.nbnDiagnosticTestDetail.testStatus === "Cancelled")) {
                    // Hide spinner
                    document.getElementById('spinner').setAttribute('hidden', true); // Hide spinner on success

                    // Condition met, stop polling
                    clearInterval(pollingInterval);
                    console.log("testStatus:", data.nbnDiagnosticTestDetail.testStatus);
                    // Handle the data as needed, e.g., display results or navigate to another page
                    document.getElementById('testStatus').innerText = data.nbnDiagnosticTestDetail.testStatus;
                    document.getElementById('testResult').innerText = data.nbnDiagnosticTestDetail.testResult;
                    document.getElementById('startDateTime').innerText = data.nbnDiagnosticTestDetail.testStartDateTime;
                    document.getElementById('endDateTime').innerText = data.nbnDiagnosticTestDetail.testCompletionDateTime;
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