<div>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="text-2xl font-bold text-gray-900">Service Health</h2>
            <a href="{{ url()->previous() }}" class="btn px-4 py-2 bg-blue-600 rounded hover:bg-blue-700 transition">← Go Back</a>
        </div>
    </x-slot>

    @php
        function statusColor($value)
        {
            return match(strtolower($value ?? '')) {
                'green', 'completed', 'success' => 'text-green-600 font-semibold',
                'red', 'failed', 'error' => 'text-red-600 font-semibold',
                'amber', 'pending', 'processing' => 'text-yellow-600 font-semibold',
                default => '',
            };
        }
    @endphp

    @if($isPolling || $this->hasPendingChecks)

        <div wire:poll.15s="getHealthCheckResults"></div>

        <div class="mb-4 p-3 bg-yellow-100 rounded">
            Health Check Running...
        </div>

    @endif


    @if($healthMessage)

        <div class="mb-4 p-3 bg-blue-100 rounded">
            {{ $healthMessage }}
        </div>

    @endif


    <div class="flex justify-end gap-3 py-4 px-5 mb-6">

        <x-filament::button
            type="button"
            color="primary"
            wire:click="submit"
            wire:loading.attr="disabled"
            :disabled="$this->hasPendingChecks"
        >
            Run Health Check
        </x-filament::button>


        <x-filament::button
            type="button"
            color="secondary"
            wire:click="getHealthCheckResults"
            wire:loading.attr="disabled"
            :disabled="!$this->hasPendingChecks"
        >
            Refresh Results
        </x-filament::button>

    </div>
    @if(!empty($healthData))

        {{-- Status Section --}}
        <div class="bg-white shadow rounded p-8 mb-4">

            <div class="mb-6"><span class="font-semibold">
                    Status :
                </span>

                <span class="ml-2 {{ strtolower($healthData['status'] ?? '') === 'completed' ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold' }}">
                    {{ ucfirst(strtolower($healthData['status'] ?? 'N/A')) }}
                </span>
            </div>


            <div class="mb-6">
                <span class="font-semibold">
                    HRI ID :
                </span>

                <span class="ml-2">
                    {{ $healthData['hriId'] ?? 'N/A' }}
                </span>
            </div>


            <div>
                <span class="font-semibold">
                    Last Refreshed On :
                </span>

            <span class="ml-2">
                {{ isset($healthData['lastRefreshedOn'])
                    ? \Carbon\Carbon::parse($healthData['lastRefreshedOn'])
                        ->setTimezone('Australia/Sydney')
                        ->format('d/m/Y h:i:s A')
                    : 'N/A'
                }}
            </span>
            </div>

        </div>



        {{-- Service Information --}}
        <div class="bg-white shadow rounded mb-4">

            <div class="border-b p-4">
                <h3 class="text-xl font-semibold">
                    Service Information
                </h3>
            </div>


            <div class="grid grid-cols-1 gap-6 p-8 text-left">

                <div>
                    <span class="font-semibold">
                        nbn Technology Type :
                    </span>
                    {{ $healthData['technologyType'] ?? 'N/A' }}
                </div>


                <div>
                    <span class="font-semibold">
                        nbn Plan :
                    </span>
                    {{ $healthData['plan'] ?? 'N/A' }}
                </div>


                <div>
                    <span class="font-semibold">
                        nbn LOC ID :
                    </span>
                    {{ $healthData['locId'] ?? 'N/A' }}
                </div>


                <div>
                    <span class="font-semibold">
                        AVC ID :
                    </span>
                    {{ $healthData['avcId'] ?? 'N/A' }}
                </div>


                <div>
                    <span class="font-semibold">
                        Product Instance ID :
                    </span>
                    {{ $healthData['priId'] ?? 'N/A' }}
                </div>


                <div>
                    <span class="font-semibold">
                        nbn Service ID :
                    </span>
                    {{ $healthData['nbnServiceId'] ?? 'N/A' }}
                </div>

            </div>

        </div>



{{-- Indicators --}}
<div class="bg-white shadow rounded-lg p-4 grid grid-cols-3 gap-4 mb-4">

    @php
        $indicatorOrder = [
            'connectivity',
            'performance',
            'stability'
        ];
    @endphp


    @foreach($indicatorOrder as $indicator)

        @php
            $status = strtolower($healthData['indicator'][$indicator] ?? 'unknown');

            $boxStyle = match($status) {
                'green' => 'background-color:#e8f5e9; border-color:#81c784; color:#2e7d32;',
                'amber' => 'background-color:#fff8e1; border-color:#ffca28; color:#f57f17;',
                'red'   => 'background-color:#ffebee; border-color:#e57373; color:#c62828;',
                default => 'background-color:#f5f5f5; border-color:#bdbdbd; color:#616161;',
            };

            $icon = match($status) {
                'green' => '✔',
                'amber' => '⚠',
                'red'   => '✖',
                default => '-',
            };
        @endphp


        <div class="border rounded-lg p-6 h-28 flex items-center justify-between"
            style="{{ $boxStyle }}">

            <span class="font-semibold">
                {{ ucfirst($indicator) }}
            </span>


            <span class="text-xl font-bold">
                {{ $icon }}
            </span>

        </div>


    @endforeach

</div>


        {{-- Service Condition --}}
        @if(!empty($healthData['currentCondition']))

            <div class="bg-white shadow rounded mb-4">

                <div class="border-b p-4">
                    <h3 class="text-xl font-semibold">
                        Service Condition
                    </h3>
                </div>

                <div class="p-6">

                    @if(!empty($healthData['currentCondition']['alertMessage']))
                        <div>
                            <span class="font-semibold">
                                Status :
                            </span>

                            <span class="ml-2 {{ statusColor($healthData['currentCondition']['status'] ?? '') }}">
                                {{ $healthData['currentCondition']['alertMessage'] }}
                            </span>
                        </div>
                    @endif


                    @if(!empty($healthData['currentCondition']['summary']))
                        <div class="mt-4">
                            <span class="font-semibold">
                                Summary :
                            </span>

                            {{ $healthData['currentCondition']['summary'] }}
                        </div>
                    @endif


                    @if(!empty($healthData['nextAction']['description']))
                        <div class="mt-4">
                            <span class="font-semibold">
                                Next Action(s) :
                            </span>

                            {{ $healthData['nextAction']['description'] }}
                        </div>
                    @endif

                </div>

            </div>

        @endif

	{{-- Operational Status --}}
	@php
    		$operationalStatus = collect($healthData['healthCategories'] ?? [])
        		->firstWhere('type', 'OperationalStatus');
	@endphp

        @if($operationalStatus)

            <div class="bg-white shadow rounded mb-4">

                <div class="border-b p-4">
                    <h3 class="text-xl font-semibold">
                        Operational Status
                    </h3>
                </div>

                <div class="p-6">

                    @foreach($operationalStatus['items'] ?? [] as $item)

                        @if(!empty($item['value']))

                            @php
                                $value = $item['value'];

                                // Convert ISO 8601 datetime values to system timezone
                                if (
                                    is_string($value) &&
                                    preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+\-]\d{2}:\d{2})$/', $value)
                                ) {
                                    try {
                                        $value = \Carbon\Carbon::parse($value)
                                            ->setTimezone(config('app.timezone'))
                                            ->format('d/m/Y h:i:s A');
                                    } catch (\Exception $e) {
                                        $value = $item['value'];
                                    }
                                }
                            @endphp

                            <div class="mb-3">
                                <span class="font-semibold">
									{{ ucwords(strtolower(preg_replace('/([a-z])([A-Z])/', '$1 $2', $item['id'] ?? ''))) }}:
								</span>

                                <span class="ml-2 {{ statusColor($item['status'] ?? '') }}">
                                    {{ $value }}

                                    @if(!empty($item['unit']))
                                        {{ ' '.$item['unit'] }}
                                    @endif
                                </span>
                            </div>

                        @endif

                    @endforeach

                </div>

            </div>

        @endif

        {{-- Customer Premises Equipment --}}
        @php
            $cpeDetails = collect($healthData['healthCategories'] ?? [])
                ->firstWhere('type', 'Cpe');

            $cpeItems = collect($cpeDetails['items'] ?? []);

            $replaceCount = $cpeItems->firstWhere('id', 'replaceCount');
            $firmwareVersion = $cpeItems->firstWhere('id', 'firmwareVersion');
            $model = $cpeItems->firstWhere('id', 'model');
            $serialNo = $cpeItems->firstWhere('id', 'serialNo');
            $compatibility = $cpeItems->firstWhere('id', 'compatibility');
            $macAddress = $cpeItems->where('id', 'macAddress')->pluck('value');
            $period = $cpeItems->firstWhere('id', 'period');
            $make = $cpeItems->firstWhere('id', 'make');
        @endphp

        @if($cpeDetails)

            <div class="bg-white shadow rounded mb-4">

                <div class="border-b p-4">
                    <h3 class="text-xl font-semibold">
                        Customer Premises Equipment
                    </h3>
                </div>

                <div class="p-6">

                    {{-- CPE History --}}
                    @if(isset($replaceCount['value']))
                        <div class="mb-4">
                            <span class="font-semibold">
                                CPE History :
                            </span>

                            <span class="ml-2">
                                {{ $replaceCount['value'] }}
                                changes
                                @if(!empty($period['value']))
                                    in {{ $period['value'] }} {{ $period['unit'] ?? '' }}
                                @endif
                            </span>
                        </div>
                    @endif

                    {{-- MAC Address --}}
                    @if($macAddress->isNotEmpty())
                        <div class="mb-4 flex">
                            <span class="font-semibold w-40">
                                MAC Address :
                            </span>

                            <span class="ml-2">
                                <div>
                                    @foreach($macAddress as $mac)
                                        <div>{{ $mac }}</div>
                                    @endforeach
                                </div>
                            </span>  
                        </div>
                    @endif

                    {{-- Compatibility --}}
                    @if(!empty($compatibility))
                        <div class="mb-4 flex">
                            <span class="font-semibold w-40">
                                CPE Compatibility :
                            </span>

                            <span class="ml-2">
                                @if(($compatibility['status'] ?? '') == 'Green')
                                    <span class="text-green-600 text-xl">✔</span>
                                @else
                                    <span class="text-red-600 text-xl">✖</span>
                                @endif
                            </span>
                        </div>
                    @endif


                    {{-- Make --}}
                    @if(!empty($make['value']))
                        <div class="mb-4">
                            <span class="font-semibold">
                                Make :
                            </span>

                            <span class="ml-2">
                                {{ $make['value'] }}
                            </span>
                        </div>
                    @endif


                    {{-- Model --}}
                    @if(!empty($model['value']))
                        <div class="mb-4">
                            <span class="font-semibold">
                                Model :
                            </span>

                            <span class="ml-2">
                                {{ $model['value'] }}
                            </span>
                        </div>
                    @endif


                    {{-- Serial Number --}}
                    @if(!empty($serialNo['value']))
                        <div class="mb-4">
                            <span class="font-semibold">
                                Serial Number :
                            </span>

                            <span class="ml-2">
                                {{ $serialNo['value'] }}
                            </span>
                        </div>
                    @endif


                    {{-- Firmware Version --}}
                    @if(!empty($firmwareVersion['value']))
                        <div class="mb-4">
                            <span class="font-semibold">
                                Firmware Version :
                            </span>

                            <span class="ml-2">
                                {{ $firmwareVersion['value'] }}
                            </span>
                        </div>
                    @endif

                </div>

            </div>

        @endif

        {{-- General Information --}}
        @php
            $categories = collect($healthData['healthCategories'] ?? []);
            $outage = $categories->firstWhere('type', 'Outage');
            $optical = $categories->firstWhere('type', 'OpticalSignal');
            $ntd = $categories->firstWhere('type', 'NTD');
        @endphp

        @if($outage || $optical || $ntd)
            <div class="bg-white shadow rounded mb-4">
                <div class="border-b p-4">
                    <h3 class="text-xl font-semibold">
                        General Information
                    </h3>
                </div>

                <div class="p-6">
                    {{-- Current Outage (summary of outage items) --}}
                    @if($outage && !empty($outage['items']))
                        @php
                            $outageDetected = collect($outage['items'])->contains(function($i) {
                                $v = $i['value'] ?? null;
                                return $v === true || $v === 'true' || $v === 1 || $v === '1';
                            });
                        @endphp

                        <div class="mb-4">
                            <span class="font-semibold">
                                Current Outage:
                            </span>
                            <span class="ml-2 {{ $outageDetected ? 'text-red-600 font-semibold' : 'text-green-600 font-semibold' }}">
                                {{ $outageDetected ? 'Network outage detected' : 'No network outage detected' }}
                            </span>
                        </div>
                    @endif

                    {{-- Optical Signal status --}}
                    @if($optical && !empty($optical['items']))
                        @php
                            $optStatus = collect($optical['items'])->firstWhere('id', 'status') ?? null;
                        @endphp
                        <div class="mb-4">
                            <span class="font-semibold">Optical Signal:</span>
                            <span class="ml-2 {{ statusColor($optStatus['status'] ?? '') }}">{{ $optStatus['value'] ?? 'N/A' }}</span>
                        </div>
                    @endif

                    {{-- NTD fields --}}
                    @if($ntd && !empty($ntd['items']))
                        @php
                            $ntdMap = collect($ntd['items'])->mapWithKeys(function ($item) {
                                return [$item['id'] => $item];
                            })->all();

                            $displayLabels = [
                                'ntdId' => 'NTD',
                                'portId' => 'Port ID',
                                'portState' => 'Port State',
                                'serialNumber' => 'Serial Number',
                                'installLocation' => 'Install Location',
                                'macAddress' => 'MAC Address',
                                'ntdVersion' => 'Version',
                                'model' => 'Model',
                                'serviceConfiguration' => 'Service Configuration',
                                'currentSpeedAndDuplex' => 'Current Speed/Duplex',
                            ];
                        @endphp

                        @foreach($displayLabels as $key => $label)
                            @if(!empty($ntdMap[$key]['value']))
                                <div class="mb-4">
                                    <span class="font-semibold">{{ $label }}:</span>

                                    <span class="ml-2 {{ statusColor($ntdMap[$key]['status'] ?? '') }}">
                                        {{ $ntdMap[$key]['value'] }}
                                    </span>
                                </div>
                            @endif
                        @endforeach
                    @endif

                </div>
            </div>
        @endif
        {{-- Speed --}}
        @php
            $speed = collect($healthData['healthCategories'] ?? [])
                ->firstWhere('type', 'Speed');

            $speedRows = collect($speed['items'] ?? [])
                ->groupBy('id');

            $hfcSignal = collect($speed['items'] ?? [])
                ->firstWhere('type', 'HFCSignalMain');

            $speedLabels = [
                'ActualLineRate' => 'Actual Line Rate',
                'AssuredLineRate' => 'Assured Line Rate',
                'AttainableLineRate' => 'Attainable Line Rate',
                'AttainableLineRate2Hrs' => 'Attainable Line Rate 2 Hrs',
                'AttainableLineRate7Days' => 'Attainable Line Rate 7 Days',
		'status' => 'Status',
            ];
        @endphp

        @if($speed && ($speedRows->isNotEmpty() || $hfcSignal))

            <div class="bg-white shadow rounded mb-4">

                <div class="border-b p-4">
                    <h3 class="text-xl font-semibold">
                        Speed
                    </h3>
                </div>

                @if($hfcSignal)

                    <div class="p-6">
                        <span class="font-semibold">HFC Signal:</span>
                        <span class="ml-2 {{ statusColor($hfcSignal['status'] ?? '') }}">{{ $hfcSignal['value'] ?? 'N/A' }}</span>
                    </div>

                @else

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="p-3 text-left"></th>
                                    <th class="p-3 text-left">Downstream</th>
                                    <th class="p-3 text-left">Upstream</th>
                                </tr>
                            </thead>

                            <tbody>

                                @foreach($speedLabels as $id => $label)

                                    @php
                                        $items = $speedRows->get($id, collect());

                                        $downstream = collect($items)->firstWhere('type', 'Downstream');
                                        $upstream = collect($items)->firstWhere('type', 'Upstream');
                                    @endphp

                                    @if($downstream || $upstream)

                                        <tr class="border-b">
                                            <td class="p-3 font-medium">
                                                {{ $label }}
                                            </td>

                                            <td class="p-3 {{ statusColor($downstream['status'] ?? '') }}">
                                                @if(!empty($downstream['value']))
                                                    {{ $downstream['value'] }} {{ $downstream['unit'] ?? '' }}
                                                @endif
                                            </td>

                                            <td class="p-3 {{ statusColor($upstream['status'] ?? '') }}">
                                                @if(!empty($upstream['value']))
                                                    {{ $upstream['value'] }} {{ $upstream['unit'] ?? '' }}
                                                @endif
                                            </td>
                                        </tr>

                                    @endif

                                @endforeach

                            </tbody>
                        </table>
                    </div>

                @endif

            </div>

        @endif
        {{-- Dropouts --}}
        @php
            $dropouts = collect($healthData['healthCategories'] ?? [])
                ->firstWhere('type', 'Dropouts');

            $dropoutItems = collect($dropouts['items'] ?? []);

            $lastDropout = $dropoutItems->firstWhere('id', 'timeOfLastDropout');

            $periods = [
                'DoToday' => 'Today',
                'DoYesterday' => 'Yesterday',
                'Do2Days' => '2 days ago',
                'Do7Days' => '7 days ago',
                'Do30Days' => '30 days ago',
            ];

            $metrics = [
                'initiated' => 'Initiated',
                'network' => 'Network',
                'unavailablePeriod' => 'Unavailable Period',
                'unexpected' => 'Unexpected',
                'total' => 'Total',
            ];
        @endphp

        @if($dropouts)

        <div class="bg-white shadow rounded mb-4">

            <div class="border-b p-4">
                <h3 class="text-xl font-semibold">
                    Dropouts
                </h3>
            </div>

            <div class="p-6">

                @if($lastDropout)
                    <div class="mb-6">
                        <span class="font-semibold">
                            Time of Last Dropout:
                        </span>

                        <span class="ml-2">
                            {{ isset($lastDropout['value'])
                                ? \Carbon\Carbon::parse($lastDropout['value'])
                                    ->setTimezone('Australia/Sydney')
                                    ->format('d/m/Y h:i:s A')
                                : 'N/A' }}
                        </span>
                    </div>
                @endif

                <div class="overflow-x-auto">

                    <table class="w-full text-sm">

                        <thead class="bg-gray-50">
                            <tr>
                                <th class="p-3 text-left"></th>

                                @foreach($periods as $period)
                                    <th class="p-3 text-center">
                                        {{ $period }}
                                    </th>
                                @endforeach
                            </tr>
                        </thead>

                        <tbody>

                        @foreach($metrics as $metricId => $metricLabel)

                            @php
                                $exists = $dropoutItems->contains(function ($item) use ($metricId) {
                                    return $item['id'] === $metricId;
                                });
                            @endphp

                            @if($exists)

                                <tr class="border-b">

                                    <td class="p-3 font-medium">
                                        {{ $metricLabel }}
                                    </td>

                                    @foreach($periods as $periodKey => $period)

                                        @php
                                            $item = $dropoutItems->first(function ($i) use ($metricId, $periodKey) {
                                                return ($i['id'] ?? '') === $metricId
                                                    && ($i['type'] ?? '') === $periodKey;
                                            });
                                        @endphp

                                        <td class="p-3 text-center">

                                            @if($item)

                                                <span class="{{ statusColor($item['status'] ?? '') }}">
                                                    {{ $item['value'] }}
                                                </span>

                                                @if($metricId === 'unavailablePeriod')
                                                    Seconds
                                                @endif

                                            @else

                                                -

                                            @endif

                                        </td>

                                    @endforeach

                                </tr>

                            @endif

                        @endforeach

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

        @endif

        {{-- Network --}}
        @php
            $network = collect($healthData['healthCategories'] ?? [])
                ->firstWhere('type', 'Network');

            $networkItems = collect($network['items'] ?? []);

            $networkTable = $networkItems
                ->groupBy('id')
                ->map(function ($items) {
                    $backhaul = $items->firstWhere('type', 'Backhaul');
                    $cell = $items->firstWhere('type', 'Cell');

                    return [
                        'Backhaul' => [
                            'value' => $backhaul['value'] ?? 'N/A',
                            'status' => $backhaul['status'] ?? null,
                        ],
                        'Cell' => [
                            'value' => $cell['value'] ?? 'N/A',
                            'status' => $cell['status'] ?? null,
                        ],
                    ];
                });

            $labels = [
                'busyHourPerformance' => 'Busy Hour Performance',
                'plannedActivity' => 'Planned Activity',
                'forecastUpgradeDate' => 'Forecast Upgrade Date',
                'status' => 'Status',
            ];
        @endphp

        @if($network)
            <div class="bg-white shadow rounded mb-4">
                <div class="border-b p-4">
                    <h3 class="text-xl font-semibold">
                        Network
                    </h3>
                </div>

                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="p-3 text-left"></th>
                                    <th class="p-3 text-center">Backhaul</th>
                                    <th class="p-3 text-center">Cell</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($networkTable as $id => $values)
                                    <tr class="border-b">
                                        <td class="p-3 font-medium">
                                            {{ $labels[$id] ?? ucwords(preg_replace('/([a-z])([A-Z])/', '$1 $2', $id)) }}
                                        </td>
                                        <td class="p-3 text-center">
                                            <span class="{{ statusColor($values['Backhaul']['status']) }}">
                                                {{ $values['Backhaul']['value'] }}
                                            </span>
                                        </td>

                                        <td class="p-3 text-center">
                                            <span class="{{ statusColor($values['Cell']['status']) }}">
                                                {{ $values['Cell']['value'] }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    @else

        <div class="bg-white p-6 rounded shadow">
            No health check results available.
        </div>

    @endif

</div>
