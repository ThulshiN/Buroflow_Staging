<div class="mt-2 panel bg-teal-500/10">
    <h3 class="text-lg font-semibold text-teal-700">{{ $item['infrastructureId'] }}</h3>
    <x-sq.infrastructure.details :infrastructure="$item" />
    <div class="grid grid-cols-4 gap-3">
        @foreach (collect($item['ntdPorts'])->sortBy('portId') as $port)
            <div class="p-4 mt-3 mb-1 border border-gray-400 shadow rounded-xl">
                <strong>PortId</strong> {{ $port['portId'] }}<br>
                <strong>PortName</strong> {{ $port['portName'] }}<br>
                <strong>UniType</strong> {{ $port['uniType'] }}<br>
                <strong>Status</strong> {{ $port['status'] }}<br>
    {{--	@isset($port['fees']['tc4'])
                    @foreach ($port['fees']['tc4'] as $fee)
                        @isset($fee['oneTimeCharge'])
                            <strong>OneTimeCharge:</strong> 
                            {{ $fee['oneTimeCharge']['amount'] }} {{ $fee['oneTimeCharge']['currency'] }}<br>
                        @endisset
                    @endforeach
                @endisset --}}
                @isset($port['referencedData'])
                    <x-sq.infrastructure.ref-data :item="$port" />
                @endisset
            </div>
        @endforeach
    </div>
</div>
