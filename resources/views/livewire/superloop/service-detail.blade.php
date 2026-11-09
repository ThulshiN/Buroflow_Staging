<div class="mx-auto px-4 py-6">
	<x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="text-2xl font-bold text-gray-900">Service Details</h2>
            <a href="{{ url()->previous() }}" class="btn px-4 py-2 bg-blue-600 rounded hover:bg-blue-700 transition">← Go Back</a>
        </div>
    </x-slot>
	{{-- Manually Added Service Information --}}
	@if(isset($service_details->manually_added_service) && $service_details->manually_added_service === 'Yes')
    	<div class="bg-blue-50 border border-blue-200 text-blue-800 px-4 py-3 rounded-lg mt-4 mx-6 flex items-center">
        	<svg class="w-5 h-5 mr-3 flex-shrink-0 text-blue-600"
             	fill="none"
             	stroke="currentColor"
             	viewBox="0 0 24 24">
            	<path stroke-linecap="round"
                  	stroke-linejoin="round"
                  	stroke-width="2"
                  	d="M13 16h-1v-4h-1m1-4h.01M12 22a10 10 0 110-20 10 10 0 010 20z">
            	</path>
        	</svg>

        	<div>
            	<strong class="font-semibold">Information</strong>
            	<p class="text-sm mt-1">
                	This service was added manually.
            	</p>
        	</div>
    	</div>
	@endif

    {{-- Service Status Bar --}}
    @php
        switch($liveStatus) {
            case 'ONLINE': $barColor = '#10B981'; break;
            case 'OFFLINE': $barColor = '#EF4444'; break;
            default: $barColor = '#6B7280'; // gray
        }
    @endphp
    <div style="background-color: {{ $barColor }};" class="text-white font-semibold px-6 py-3 rounded-t-xl shadow-inner mt-4">
        <div class="flex justify-between items-center">
            <span>THIS SERVICE IS {{ strtoupper($liveStatus) }}</span>

            {{-- Connection Date for IPOE --}}
            @if(isset($service_type) && $service_type === 'IPOE' && $connectionAge)
                <p><strong>Connection Date:</strong> {{ $connectionAge }}</p>
            @endif
            @if($service_details->service_status == 'Activated' && $service_type === 'IPOE' && !empty($service_details->service_id))
                <div class="space-x-2">
            		<a href="#diagnostic-tests"
                       	class="px-3 py-1 rounded transition inline-block"
                       	style="background-color: #B0B0B0; color: black;"
                       	onmouseover="this.style.backgroundColor='#9E9E9E'"
                       	onmouseout="this.style.backgroundColor='#B0B0B0'">
                           	Diagnostic Test
                    </a>
                	<a href="{{ route('service-health-check', ['id' => $service_details->service_id]) }}"
           				class="px-3 py-1 rounded transition inline-block"
           				style="background-color: #B0B0B0; color: black;"
           				onmouseover="this.style.backgroundColor='#9E9E9E'"
           				onmouseout="this.style.backgroundColor='#B0B0B0'"
           				target="_blank">
            				Service Health
        			</a>
                </div>
			@endif

            {{-- Links for PPPOE --}}
            @if(isset($service_type) && $service_type === 'PPPOE')
                <div class="space-x-2">
                    <a href="{{ route('authentications', ['username' => $username ?? 'username not provided']) }}" 
                       class="px-3 py-1 rounded transition inline-block"
                       style="background-color: #B0B0B0; color: black;"
                       onmouseover="this.style.backgroundColor='#9E9E9E'"
                       onmouseout="this.style.backgroundColor='#B0B0B0'"
                       target="_blank">
                        Authentications
                    </a>
                    <a href="{{ route('status', ['username' => $username ?? 'username not provided']) }}" 
                       class="px-3 py-1 rounded transition inline-block"
                       style="background-color: #B0B0B0; color: black;"
                       onmouseover="this.style.backgroundColor='#9E9E9E'"
                       onmouseout="this.style.backgroundColor='#B0B0B0'"
                       target="_blank">
                        Status
                    </a>
            		@if($service_details->service_status == 'Activated')
            			<a href="#diagnostic-tests"
                       		class="px-3 py-1 rounded transition inline-block"
                       		style="background-color: #B0B0B0; color: black;"
                       		onmouseover="this.style.backgroundColor='#9E9E9E'"
                       		onmouseout="this.style.backgroundColor='#B0B0B0'">
                           		Diagnostic Test
                    	</a>
					@endif
                    @if(!empty($service_details->service_id) && $service_details->service_status == 'Activated' && $service_type === 'PPPOE' && $service_details->carrier === 'superloop')
                        <a href="{{ route('service-health-check', ['id' => $service_details->service_id]) }}"
                            class="px-3 py-1 rounded transition inline-block"
                            style="background-color: #B0B0B0; color: black;"
                            onmouseover="this.style.backgroundColor='#9E9E9E'"
                            onmouseout="this.style.backgroundColor='#B0B0B0'"
                            target="_blank">
                                Service Health
                        </a>
                    @endif
            	</div>
            @endif
        </div>
    </div>

    {{-- Filament Form Card --}}
    <div class="p-6 bg-white shadow rounded-b-xl">
        <form wire:submit.prevent="submit">
            {{ $this->form }}
        </form>
        
    </div>
    
    @if($service_details->service_status == 'Activated')
        <div id="diagnostic-tests" class="mt-6">
            @if($service_details->carrier === 'superloop')
                <livewire:superloop.diagnostic-testing :id="$service_details->service_id" />
        	@elseif($service_details->carrier === 'aapt' || $service_details->carrier === 'AAPT')
            	<livewire:superloop.aapt-diagnostic-testing :id="$service_details->service_id" />
        	@endif
        </div>
    @endif

    {{-- Service Log Table --}}
    @if(!empty($serviceLogList))
        @if(tenant()->id == 'admin2')
        <div class="mt-10 bg-white p-4 shadow rounded-xl">

            <h3 class="text-lg font-bold mb-4">Action History</h3>

            <table class="w-full text-sm border">

                <thead>
                <tr class="bg-gray-100">
                    <th class="border p-2">Action</th>
                    <th class="border p-2">Status</th>
                    <th class="border p-2">Actioned By</th>
                    <th class="border p-2">Tenant</th>
                    <th class="border p-2">Details</th>
                    <th class="border p-2">Created At</th>
                </tr>
                </thead>

                <tbody>

                @foreach($serviceLogList as $servicelog)

                    @php

                        // Created date
                        $created_at = !empty($servicelog->created_at)
                            ? \Carbon\Carbon::parse($servicelog->created_at)
                                ->setTimezone('Australia/Brisbane')
                                ->format('Y-m-d H:i:s')
                            : '';

                        // Allowed fields
                        $allowedFields = [
                            'service_type',

                            'reference',
                            'loc_id',
                            'reseller',
                            'resellerId',
                            'reseller_phone',
                            'reseller_email',
                            'customer_name',
                            'customer_reference',
                            'retail_account',
                            'site_name',

                            'ordersType',
                            'orderId',
                            'serviceId',
                            'ticketRef',

                            'avc_id',
                            'svlan',
                            'cvlan',
                            'technologyType',
                            'infrastructureId',
                            'portId',
                            'service_provider',
                            'service_speed',
                            'customer_term',

                            'rad_user',
                            'realm',
                            'rad_pass',
                            'rad_ip',

                            'unit_number',
                            'street_number',
                            'street_name',
                            'suburb',
                            'state',
                            'post_code',
                            'access_id',

                            'contact_name',
                            'contact_email',
                            'contact_phone',

                            'updateRadius',
                            'updateDHCP',

                            'mrc',
                            'install_fee',

                            'realmId',
                        ];

                        $changes = [];

                        // Process updates
                        if (strtolower($servicelog->action ?? '') === 'updated') {

                            $oldValues = !empty($servicelog->old_values)
                                ? (array) json_decode(
                                    $servicelog->old_values,
                                    true
                                )
                                : [];

                            $newValues = !empty($servicelog->new_values)
                                ? (array) json_decode(
                                    $servicelog->new_values,
                                    true
                                )
                                : [];

                            $fields = array_unique(
                                array_merge(
                                    array_keys($oldValues),
                                    array_keys($newValues)
                                )
                            );

                            foreach ($fields as $field) {

                                if (!in_array($field, $allowedFields, true)) {
                                    continue;
                                }

                                $oldValue = $oldValues[$field] ?? null;
                                $newValue = $newValues[$field] ?? null;

                                if (is_array($oldValue) || is_array($newValue)) {
                                    continue;
                                }

                                if ($oldValue != $newValue) {

                                    $changes[$field] = [
                                        'old' => $oldValue,
                                        'new' => $newValue,
                                    ];
                                }
                            }
                        }

                    @endphp

                    <tr>

                        {{-- Action --}}
                        <td class="border p-2">
                            {{ $servicelog->action }}
                        </td>

                        {{-- Status --}}
                        <td class="border p-2">
                            {{ $servicelog->status }}
                        </td>

                        {{-- Actioned By --}}
                        <td class="border p-2">
                            {{ $servicelog->triggered_user }}
                        </td>

                        {{-- Tenant --}}
                        <td class="border p-2">
                            {{ $servicelog->tenant }}
                        </td>

                        {{-- Details --}}
                        <td class="border p-2">

                            @if(strtolower($servicelog->action ?? '') === 'updated')

                                @if(!empty($changes))

                                    <div class="space-y-2">

                                        @foreach($changes as $field => $change)

                                            @php

                                                $displayOld = $change['old'] ?? null;
                                                $displayNew = $change['new'] ?? null;

                                                // Convert service speed ID
                                                if ($field === 'service_speed') {

                                                    if (
                                                        $displayOld !== null &&
                                                        $displayOld !== ''
                                                    ) {
                                                        $displayOld =
                                                            \App\Models\NBNSpeeds::on('mysql')
                                                                ->where(
                                                                    'id',
                                                                    $displayOld
                                                                )
                                                                ->value('speed')
                                                                ?? $displayOld;
                                                    }

                                                    if (
                                                        $displayNew !== null &&
                                                        $displayNew !== ''
                                                    ) {
                                                        $displayNew =
                                                            \App\Models\NBNSpeeds::on('mysql')
                                                                ->where(
                                                                    'id',
                                                                    $displayNew
                                                                )
                                                                ->value('speed')
                                                                ?? $displayNew;
                                                    }
                                                }

                                                // Convert Radius IP ID
                                                if ($field === 'rad_ip') {

                                                    if (
                                                        $displayOld !== null &&
                                                        $displayOld !== ''
                                                    ) {
                                                        $displayOld =
                                                            \App\Models\RadiusIP::on('mysql')
                                                                ->where(
                                                                    'id',
                                                                    $displayOld
                                                                )
                                                                ->value('ip_address')
                                                                ?? $displayOld;
                                                    }

                                                    if (
                                                        $displayNew !== null &&
                                                        $displayNew !== ''
                                                    ) {
                                                        $displayNew =
                                                            \App\Models\RadiusIP::on('mysql')
                                                                ->where(
                                                                    'id',
                                                                    $displayNew
                                                                )
                                                                ->value('ip_address')
                                                                ?? $displayNew;
                                                    }
                                                }

                                                // Convert boolean values
                                                $booleanFields = [
                                                    'updateRadius',
                                                    'updateDHCP',
                                                ];

                                                if (in_array($field, $booleanFields, true)) {

                                                    if ($displayOld !== null && $displayOld !== '') {
                                                        $displayOld = filter_var(
                                                            $displayOld,
                                                            FILTER_VALIDATE_BOOLEAN
                                                        ) ? 'Yes' : 'No';
                                                    }

                                                    if ($displayNew !== null && $displayNew !== '') {
                                                        $displayNew = filter_var(
                                                            $displayNew,
                                                            FILTER_VALIDATE_BOOLEAN
                                                        ) ? 'Yes' : 'No';
                                                    }
                                                }

                                                $fieldName = ucfirst(
                                                    str_replace(
                                                        '_',
                                                        ' ',
                                                        $field
                                                    )
                                                );

                                                $hasOld =
                                                    $displayOld !== null &&
                                                    $displayOld !== '';

                                                $hasNew =
                                                    $displayNew !== null &&
                                                    $displayNew !== '';

                                            @endphp

                                            <div class="border-b pb-1 last:border-b-0">

                                                <span class="font-semibold">
                                                    {{ $fieldName }}:
                                                </span>

                                                {{-- New value --}}
                                                @if(!$hasOld && $hasNew)

                                                    <span class="text-green-600">
                                                        {{ $displayNew }}
                                                    </span>

                                                {{-- Old to NULL --}}
                                                @elseif($hasOld && !$hasNew)

                                                    <span class="text-red-600">
                                                        {{ $displayOld }}
                                                    </span>

                                                    <span class="mx-1 font-bold">
                                                        →
                                                    </span>

                                                    <span class="text-gray-500">
                                                        NULL
                                                    </span>

                                                {{-- Old to new --}}
                                                @elseif($hasOld && $hasNew)

                                                    <span class="text-red-600">
                                                        {{ $displayOld }}
                                                    </span>

                                                    <span class="mx-1 font-bold">
                                                        →
                                                    </span>

                                                    <span class="text-green-600">
                                                        {{ $displayNew }}
                                                    </span>

                                                @else

                                                    <span class="text-gray-500">
                                                        NULL
                                                    </span>

                                                @endif

                                            </div>

                                        @endforeach

                                    </div>

                                @else

                                    <span class="text-gray-500">
                                        No changes
                                    </span>

                                @endif

                            @else

                                <span class="text-gray-500">
                                    -
                                </span>

                            @endif

                        </td>

                        {{-- Created At --}}
                        <td class="border p-2">
                            {{ $created_at }}
                        </td>

                    </tr>

                @endforeach

                </tbody>

            </table>

        </div>
        @else
        <div class="mt-10 bg-white p-4 shadow rounded-xl">
            <h3 class="text-lg font-bold mb-4">Action History</h3>

            <table class="w-full text-sm border">
                <thead>
                <tr class="bg-gray-100">
                    <th class="border p-2">Action</th>
                    <th class="border p-2">Status</th>
                    <th class="border p-2">Actioned By</th>
                    <th class="border p-2">Tenant</th>
                    <th class="border p-2">Created At</th>
                </tr>
                </thead>
                <tbody>
                @foreach($serviceLogList as $servicelog)
                    @php
                        $created_at = !empty($servicelog->created_at)
                                    ? \Carbon\Carbon::parse($servicelog->created_at)->format('Y-m-d H:i:s') : '';
                    @endphp
                    <tr>
                        <td class="border p-2">{{ $servicelog->action }}</td>
                        <td class="border p-2">{{ $servicelog->status }}</td>
                        <td class="border p-2">{{ $servicelog->triggered_user }}</td>
                        <td class="border p-2">{{ $servicelog->tenant }}</td>
                        <td class="border p-2">{{ $created_at }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @endif
    @endif

    {{-- Termination / Suspension Panel --}}
    @if(isset($serviceLog) && $serviceLog)

        {{-- TERMINATED --}}
        @if($serviceLog->action === 'Termination')
            <div class="mt-6 p-4 bg-white rounded-lg shadow border border-gray-200">
                <h3 class="text-lg font-semibold text-gray-800 mb-3">
                    🔴 Termination Status: {{ $serviceLog->status }}
                </h3>

                @php
                    $metadata = json_decode($serviceLog->metadata ?? '{}', true);
                @endphp

                <ul class="space-y-2 text-gray-700 text-sm">

                    <li class="flex justify-between">
                        <span>Radius:</span>
                        <span class="{{ $serviceLog->delete_radius ? 'text-green-600' : 'text-yellow-500' }}">
                            {{ $serviceLog->delete_radius ? '✓ Deleted' : 'Pending' }}
                        </span>
                    </li>

                    @if(($metadata['service_type'] ?? '') === 'IPOE')
                        <li class="flex justify-between">
                            <span>DHCP:</span>
                            <span class="{{ $serviceLog->delete_dhcp ? 'text-green-600' : 'text-yellow-500' }}">
                                {{ $serviceLog->delete_dhcp ? '✓ Deleted' : 'Pending' }}
                            </span>
                        </li>
                    @endif

                    <li class="flex justify-between">
                        <span>Status:</span>
                        <span class="font-medium">{{ $serviceLog->status ?? 'N/A' }}</span>
                    </li>

                    <li class="flex justify-between">
                        <span>Terminated By:</span>
                        <span class="font-medium">{{ $serviceLog->triggered_user ?? 'N/A' }}</span>
                    </li>

                    <li class="flex justify-between">
                        <span>Terminated At:</span>
                        <span class="font-medium">
                            {{ $serviceLog->created_at?->format('Y-m-d H:i:s') ?? 'N/A' }}
                        </span>
                    </li>
                </ul>
            </div>
        @endif

        {{-- SUSPENDED --}}
        @if($serviceLog->action === 'Suspended')
            <div class="mt-6 p-4 bg-yellow-50 border-l-4 border-yellow-500 rounded-lg shadow">
                <h3 class="text-lg font-semibold text-gray-800 mb-2">
                    ⚠️ Service Suspended
                </h3>

                <p class="text-sm text-gray-700">
                    Suspended By: <strong>{{ $serviceLog->triggered_user ?? 'N/A' }}</strong><br>
                    Suspended At: <strong>{{ $serviceLog->created_at?->format('Y-m-d H:i:s') ?? 'N/A' }}</strong>
                </p>
            </div>
        @endif

    @endif
</div>
