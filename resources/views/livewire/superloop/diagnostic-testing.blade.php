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
                            'Request ID'      => $result->request_id,
                            'Actioned User'   => $result->actioned_user,
                            'Test Created At' => $result->created_at,
                        ];

                        $testFields = [
                            'loopback' => [
                                'nbn Test ID' => 'nbn_test_id',
                                'Result'      => 'result',
                            ],

                            'port-reset' => [
                                'nbn Test ID' => 'nbn_test_id',
                                'Result'      => 'result',
                            ],

                            'ncd-port-reset' => [
                                'nbn Test ID' => 'nbn_test_id',
                                'Result'      => 'result',
                            ],

                            'ncd-reset' => [
                                'nbn Test ID' => 'nbn_test_id',
                                'Result'      => 'result',
                            ],

                            'dpu-port-status' => [
                                'Access Line Rate'    => 'access_line_rate',
                                'Operational State'   => 'operational_state',
                                'Port Number'         => 'port_number',
                                'Reserve Power State' => 'reserve_power_state',
                                'Sync State'          => 'sync_state',
                                'nbn Test ID'         => 'nbn_test_id',
                                'Result'              => 'result',
                            ],

                            'ncd-uni-d-status' => [
                                'Operational State'                   => 'operational_state',
                                'Ncd Uni D Port Configured Duplex Mode' => 'configured_duplex_mode',
                                'Ncd Uni D Port Current Duplex Mode'    => 'current_duplex_mode',
                                'nbn Test ID'                         => 'nbn_test_id',
                                'Result'                              => 'result',
                            ],

                            'dpu-status' => [
                                'C-VLAN ID'        => 'c_vlan_id',
                                'Operational State'=> 'operational_state',
                                'S-VLAN ID'        => 's_vlan_id',
                                'nbn Test ID'      => 'nbn_test_id',
                                'Result'           => 'result',
                            ],

                            'ntd-status' => [
                                'Battery Fail Status'    => 'battery_fail_status',
                                'Battery Missing Status' => 'battery_missing_status',
                                'C-VLAN ID'              => 'c_vlan_id',
                                'Operational State'      => 'operational_state',
                                'Reporting State'        => 'reporting_state',
                                'S-VLAN ID'              => 's_vlan_id',
                                'Serial Number'          => 'serial_number',
                                'nbn Test ID'            => 'nbn_test_id',
                                'Result'                 => 'result',
                            ],

                            'ntd-uni-d-status' => [
                                'Config Status'    => 'config_status',
                                'Link State'       => 'link_state',
                                'Mac Address'      => 'mac_address',
                                'Ntd Uni D State'  => 'ntd_uni_d_state',
                                'Operational State'=> 'operational_state',
                                'Port Number'      => 'port_number',
                                'nbn Test ID'      => 'nbn_test_id',
                                'Result'           => 'result',
                            ],
                        ];
                    @endphp

                    <div class="grid grid-cols-2 gap-y-4">

                        {{-- Common Fields --}}
                        @foreach($commonFields as $label => $value)
                            <div class="font-medium text-gray-700">{{ $label }}</div>
                            <div>{{ $value }}</div>
                        @endforeach

                        {{-- Test Specific Fields --}}
                        @foreach($testFields[$result->test_type] ?? [] as $label => $key)
                            <div class="font-medium text-gray-700">{{ $label }}</div>
                            <div>{{ data_get($json, "result.result.$key", '-') }}</div>
                        @endforeach

                        {{-- Common End Fields --}}
                        <div class="font-medium text-gray-700">Started</div>
                        <div>{{ data_get($json, 'result.result.start', '-') }}</div>

                        <div class="font-medium text-gray-700">Ended</div>
                        <div>{{ data_get($json, 'result.result.end', '-') }}</div>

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
