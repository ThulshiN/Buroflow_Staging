<div class="mx-auto px-4 py-6">
	<x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="text-2xl font-bold text-gray-900">Service Details</h2>
            <a href="{{ url()->previous() }}" class="btn px-4 py-2 bg-blue-600 rounded hover:bg-blue-700 transition">← Go Back</a>
        </div>
    </x-slot>
    {{-- Important Notice --}}
    @if(isset($manuallyUpdated) && $manuallyUpdated === 'Yes')
        <div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-800 p-4 rounded mt-4 mx-6">
            ⚠️ <strong>Important Notice:</strong> This service was added manually.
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
            @if($service_details->service_status == 'Activated' && $service_type === 'IPOE')
            		<a href="#diagnostic-tests"
                       	class="px-3 py-1 rounded transition inline-block"
                       	style="background-color: #B0B0B0; color: black;"
                       	onmouseover="this.style.backgroundColor='#9E9E9E'"
                       	onmouseout="this.style.backgroundColor='#B0B0B0'">
                           	Diagnostic Test
                    </a>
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
        		$created_at = !empty($servicelog['created_at'])
                            ? \Carbon\Carbon::parse($servicelog['created_at'])->format('Y-m-d H:i:s') : '';
        	@endphp
            <tr>
                <td class="border p-2">{{ $servicelog['action'] }}</td>
                <td class="border p-2">{{ $servicelog['status'] }}</td>
                <td class="border p-2">{{ $servicelog['triggered_user'] }}</td>
                <td class="border p-2">{{ $servicelog['tenant'] }}</td>
        		<td class="border p-2">{{ $created_at }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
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
