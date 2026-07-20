<div class="space-y-6">

    {{-- Form --}}
    <form wire:submit.prevent="submit" class="space-y-4">

        {{ $this->form }}

        <x-filament::button
            type="button"
            color="primary"
            wire:click="submit"
            wire:loading.attr="disabled"
            :disabled="$this->hasPendingTest"
        >
            Run Diagnostic Test
        </x-filament::button>

    </form>

    <div class="flex justify-end py-4 px-5">
        <x-filament::button
            type="button"
            color="secondary"
            wire:click="refreshTestResults"
            wire:loading.attr="disabled"
            :disabled="!$this->hasPendingTest"
        >
            Refresh Test Results
        </x-filament::button>
    </div>

    {{-- Results --}}
    <div class="space-y-3">

        @forelse($this->diagnosticResults as $result)

            @php

                $json = json_decode($result->result_json, true);
//dd($json);
                if (! is_array($json)) {
                    $json = [];
                }

                $status = $result->status;

                $displayStatus = ($status === 'Passed') ? 'Completed' : $status;

            @endphp

            <div
                x-data="{ open: false }"
                class="overflow-hidden bg-white border border-gray-200 rounded-lg shadow-sm"
            >

            {{-- Header --}}
            <div
                @click="open = !open"
                class="grid grid-cols-3 items-center px-5 py-4 cursor-pointer bg-gray-50 hover:bg-gray-100"
            >

                {{-- Left: Title + icon --}}
                <div class="flex items-center gap-3">
                    <span class="text-lg font-bold text-gray-700">
                        <span x-text="open ? '−' : '+'"
                            class="inline-block w-6 text-center font-bold text-gray-600">
                        </span>

                        {{ strtoupper(str_replace('-', ' ', $result->test_type)) }}
                    </span>
                </div>

                {{-- Middle: Date (centered) --}}
                <div class="text-center text-sm text-gray-500">
                    {{ $result->created_at->format('d/m/Y \a\t h:i:s A') }}
                </div>
                {{-- Right: Status --}}
                <div class="text-right">
                    <span
                        class="
                            @if($displayStatus == 'Completed')
                                text-green-600
                            @elseif($displayStatus == 'Failed')
                                text-red-600
                            @else
                                text-yellow-600
                            @endif
                            font-medium
                        "
                    >
                        {{ $displayStatus }}
                    </span>
                </div>

            </div>

                {{-- Content --}}
                <div
                    x-show="open"
                    x-collapse
                    x-cloak
                    class="border-t"
                >

                <div class="p-6">
                    @php

                        $commonFields = [
                            'Actioned User'   => $result->actioned_user,
                            'Test Created At' => $result->created_at,
                            'Test Result' => $json['nbnDiagnosticTestDetail']['testResult'] ?? '-',
                            'Test Status' => $json['nbnDiagnosticTestDetail']['testStatus'] ?? '-',
                            'Conversation Id' => $json['nbnDiagnosticTestDetail']['conversationId'] ?? '-',
                            'Request Id' => $json['nbnDiagnosticTestDetail']['nbnTestRequestIdReference'] ?? '-',
                            'Request Date' => $result->created_at,
                            'Start Date' => $json['nbnDiagnosticTestDetail']['testStartDateTime'] ?? '-',
                            'Completion Date' => $json['nbnDiagnosticTestDetail']['testCompletionDateTime'] ?? '-',

                        ];
                    @endphp

                    <div class="grid grid-cols-2 gap-y-4">

                        {{-- Common Fields --}}
                        @foreach($commonFields as $label => $value)
                            <div class="font-medium text-gray-700">{{ $label }}</div>
                            <div>{{ $value }}</div>
                        @endforeach

                    </div>
                </div>

                </div>

            </div>

        @empty

            <div class="p-6 text-center bg-white border rounded-lg">
                No diagnostic test results found.
            </div>

        @endforelse

    </div>

</div>
