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

                if (! is_array($json)) {
                    $json = [];
                }

                $resultPayload = data_get($json, 'result', $json);
                $rawResult = data_get($resultPayload, 'result', $resultPayload);

                $status = data_get($resultPayload, 'status.0.name');
                if (empty($status)) {
			        $status = data_get($json, 'apiSubErrors.0.rejectedValue', 'Pending');
    			}

    			$displayStatus = ($status === 'completed') ? 'Completed' : $status;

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
                            'Request ID'      => $result->request_id,
                            'Actioned User'   => $result->actioned_user,
                            'Test Created At' => $result->created_at,
                        ];

                        $formatDateValue = function ($value) {
                            if (! is_string($value)) {
                                return $value;
                            }

                            $trimmedValue = trim($value);

                            if (preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})?$/', $trimmedValue)) {
                                $carbon = preg_match('/Z$/', $trimmedValue) || preg_match('/[+-]\d{2}:\d{2}$/', $trimmedValue)
                                    ? \Carbon\Carbon::parse($trimmedValue)
                                    : \Carbon\Carbon::createFromFormat('Y-m-d H:i:s', $trimmedValue, 'UTC');

                                return $carbon->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
                            }

                            return $value;
                        };

                        $formatFieldLabel = function ($key) {
                            if (strtolower($key) === 'nbn_test_id') {
                                return 'nbn Test ID';
                            }

                            $label = preg_replace('/([a-z0-9])([A-Z])/', '$1 $2', $key);
                            $label = str_replace(['_', '-'], ' ', $label);
                            $label = ucwords(strtolower($label));
                            $label = preg_replace('/\bId\b/i', 'ID', $label);

                            return trim($label);
                        };

						$dynamicResultFields = collect($rawResult)
						    ->except(['start', 'end'])
						    ->map(function ($value, $key) use ($formatDateValue, $formatFieldLabel) {

						        $label = $formatFieldLabel($key);

						        if (is_array($value)) {
						            $value = collect($value)->map(function ($item) {
						                return is_array($item)
						                    ? json_encode($item)
						                    : $item;
						            })->implode(', ');
						        }

						        return [
						            'label' => $label,
						            'value' => $formatDateValue($value) ?? '-',
						        ];
						    })
						    ->values()
						    ->all();
                    @endphp

                    <div class="grid grid-cols-2 gap-y-4">

                        {{-- Common Fields --}}
                        @foreach($commonFields as $label => $value)
                            <div class="font-medium text-gray-700">{{ $label }}</div>
                            <div>{{ $value }}</div>
                        @endforeach

                        {{-- Test Specific Fields --}}
                        @foreach($dynamicResultFields as $field)
                            <div class="font-medium text-gray-700">{{ $field['label'] }}</div>
                            <div>{{ $field['value'] }}</div>
                        @endforeach

                        {{-- Common End Fields --}}
                        <div class="font-medium text-gray-700">Started</div>
                        <div>{{ $formatDateValue(data_get($rawResult, 'start', '-')) }}</div>

                        <div class="font-medium text-gray-700">Ended</div>
                        <div>{{ $formatDateValue(data_get($rawResult, 'end', '-')) }}</div>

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
