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

                $status = $json['nbnDiagnosticTestDetail']['testStatus'] ?? 'Pending';

                $displayStatus = ($status === 'Completed') ? 'Completed' : $status;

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

                        {{ strtoupper(str_replace(['-', '_'], ' ', preg_replace('/(?<!^)([A-Z])/', ' $1', $result->test_type))) }}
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
                            'Actioned User' => $result->actioned_user,
                            'Test Created At' => $result->created_at,
                        ];

                        $formatDisplayLabel = function ($value) {
                            $value = str_replace(['_', '-'], ' ', $value);
                            $value = trim($value);
                            $value = preg_replace('/\s+/', ' ', $value);

                            if (preg_match('/^(c|s)vlan$/i', $value)) {
                                return strtoupper($value);
                            }

                            $value = preg_replace('/(?<!^)([A-Z])/', ' $1', $value);
                            $value = str_replace('nbn', 'NBN', $value);

                            return ucwords(strtolower($value));
                        };

                        $resultSections = collect($json)
                            ->filter(fn ($value) => is_array($value))
                            ->map(function ($value, $key) use ($formatDisplayLabel) {
                                $fields = collect($value)->map(function ($fieldValue, $fieldKey) use ($formatDisplayLabel) {
                                    $label = $formatDisplayLabel($fieldKey);

                                    $displayValue = $fieldValue;

                                    if (is_string($fieldValue) && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/', $fieldValue)) {
                                        $displayValue = \Carbon\Carbon::parse($fieldValue)
                                            ->setTimezone(config('app.timezone'))
                                            ->format('Y-m-d H:i:s');
                                    }

                                    return [
                                        'label' => $label,
                                        'value' => is_array($fieldValue)
                                            ? json_encode($fieldValue, JSON_PRETTY_PRINT)
                                            : ($displayValue ?? '-'),
                                    ];
                                })->values()->all();

                                return [
                                    'name' => $formatDisplayLabel($key),
                                    'fields' => $fields,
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

                        @if(! empty($resultSections))
                            @foreach($resultSections as $section)
                                <div class="col-span-2 rounded-lg border border-gray-200 bg-gray-50 p-4">
                                    <div class="mb-3 text-sm font-semibold uppercase tracking-wide text-gray-700">
                                        {{ $section['name'] }}
                                    </div>

                                    <div class="grid grid-cols-2 gap-y-3">
                                        @foreach($section['fields'] as $field)
                                            <div class="font-medium text-gray-700">{{ $field['label'] }}</div>
                                            <div class="text-gray-600">
                                                {{ $field['value'] }}
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        @endif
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
