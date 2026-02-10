<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="text-2xl font-bold text-gray-900">Service Details</h2>
            <a href="/nbn/nbn-services" class="btn px-4 py-2 bg-blue-600 rounded hover:bg-blue-700 transition">← Go Back</a>
        </div>
    </x-slot>

    <style>[x-cloak] { display: none !important; }</style>

    @if(session('message'))
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded mt-4 mx-6">
            {{ session('message') }}
        </div>
    @endif
	@if(isset($card['customfield_shorttext175']) && $card['customfield_shorttext175'] === 'Yes')
        <div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-800 p-4 rounded mt-4 mx-6">
            ⚠️ <strong>Important Notice:</strong> This service was added manually.
        </div>
    @endif
    @if(isset($card['customfield_shorttext178']) && $card['customfield_shorttext178'] === 'Yes')
    	<div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-800 p-4 rounded mt-4 mx-6">
            ⚠️ <strong>Important Notice:</strong> This service was manually updated on {{ $NbnOrder->manually_updated_at }} by {{ $NbnOrder->manually_updated_by_user }}.
        </div>
    @endif
    <div class="mx-auto px-4 py-6">
        @php
            switch($liveStatus) {
                case 'ONLINE': $barColor = '#10B981'; break;
                case 'OFFLINE': $barColor = '#EF4444'; break;
                default: $barColor = '#6B7280'; // gray
            }
        @endphp

        <div style="background-color: {{ $barColor }};" class="text-white font-semibold px-6 py-3 rounded-t-lg shadow-inner">
            <div class="flex justify-between items-center">
                <span>THIS SERVICE IS {{ ucfirst($liveStatus) }}</span>
                @if($card['customfield_shorttext101'] === 'IPOE' && $connectionAge)
                    <p><strong>Connection Date:</strong> {{ $connectionAge }}</p>
                @endif

                @if($card['customfield_shorttext101'] == 'PPPOE')
                    <div class="space-x-2">
                        <a href="{{ route('qntrlservices.authentications', ['username' => empty($card['customfield_shorttext47']) ? 'username not provided' : $card['customfield_shorttext47']]) }}" 
                           class="px-3 py-1 rounded transition inline-block"
                           style="background-color: #B0B0B0; color: black;"
                           onmouseover="this.style.backgroundColor='#9E9E9E'"
                           onmouseout="this.style.backgroundColor='#B0B0B0'"
                           target="_blank">
                            Authentications
                        </a>
                        <a href="{{ route('qntrlservices.status', ['username' => empty($card['customfield_shorttext47']) ? 'username not provided' : $card['customfield_shorttext47']]) }}" 
                           class="px-3 py-1 rounded transition inline-block"
                           style="background-color: #B0B0B0; color: black;"
                           onmouseover="this.style.backgroundColor='#9E9E9E'"
                           onmouseout="this.style.backgroundColor='#B0B0B0'"
                           target="_blank">
                            Status
                        </a>
                    </div>
                @endif
            </div>
        </div>

        <div class="bg-white rounded-b-lg shadow-xl p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
            @php
                $service_restoration_sla = $card['customfield_dropdown21'] == 31914000001903312 ? 'Enhanced - 12' :
                                            ($card['customfield_dropdown21'] == 31914000001903310 ? 'Standard' : '');

                $aggregation_method = $card['customfield_dropdown31'] == 31914000009002007 ? 'L2TP' :
                                      ($card['customfield_dropdown31'] == 31914000009002008 ? 'ETHERNET' : '');

				if ($card['layout_id'] == '31914000008967923' || $card['layout_id'] == '31914000009020091') {
    				$orderType = 'New Order';
				} elseif ($card['layout_id'] == '31914000009019507' || $card['layout_id'] == '31914000009009787') {
				    $orderType = 'Transfer Order';
				}                    
                
            @endphp

            @php
                $planText = $card['customfield_shorttext103'] ?? '';
                if (preg_match('/(\d+)\s*\/\s*(\d+)/', $planText, $matches)) {
                    $speedText = "{$matches[1]}Mbps/{$matches[2]}Mbps";
                } else {
                    $speedText = '';
                }
            @endphp

            {{-- Service Details --}}
            <div class="space-y-4">
                <div class="border-b pb-2 text-lg font-semibold text-gray-700 flex items-center gap-2">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path d="M3 10h4l3 8 4-16 3 8h4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    Service Information
                </div>

                <div class="space-y-2 text-gray-800">
                    <p><strong>Reference:</strong> {{ $card['customfield_shorttext22'] ?? '' }}</p>
                    <p><strong>Qntrl Card:</strong> {{ $card['id'] ?? '' }}</p>
                    <p><strong>Card No:</strong> {{ $card['no'] ?? '' }}</p>
                    <p><strong>Reseller:</strong> {{ $card['customfield_shorttext24'] ?? '' }}</p>
					<p><strong>Order Type:</strong> {{ $orderType}}</p>
                    <hr class="my-2">

                    <p><strong>Service ID:</strong> {{ $card['customfield_shorttext35'] ?? '' }}</p>
                    <p><strong>Plan:</strong> {{ $speedText }}</p>
                    <p><strong>Speed:</strong> ↓ {{ $card['customfield_shorttext128'] ?? '' }} / ↑ {{ $card['customfield_shorttext124'] ?? '' }}</p>
                    @if(!empty($card['customfield_shorttext115']) && $card['customfield_shorttext115'] > 0)
					    <p><strong>Port ID:</strong> {{ $card['customfield_shorttext115'] ?? '' }}</p>
					@endif                    
                    <p><strong>Activation Date: </strong>{{ isset($card['customfield_date22_utc']) ? \Carbon\Carbon::parse($card['customfield_date22_utc'])->format('Y-m-d') : '' }}</p>
                    <p><strong>NTD ID:</strong> {{ $card['customfield_shorttext113'] ?? '' }}</p>
                    <p><strong>Product ID:</strong> {{ $card['customfield_shorttext40'] ?? '' }}</p>
                    <p><strong>Technology:</strong> {{ $card['customfield_shorttext117'] ?? '' }}</p>
                    <p><strong>Traffic Class:</strong> {{ $card['customfield_shorttext107'] ?? '' }}</p>
                    <p><strong>LOC ID:</strong> {{ $card['customfield_shorttext14'] ?? '' }}</p>

                    @if(in_array($card['layout_id'], ['31914000009009787', '31914000009019507']))
                        <p><strong>Old AVC ID:</strong> {{ $card['customfield_shorttext99'] ?? '' }}</p>
                    @endif

                    <p><strong>New AVC ID:</strong> {{ $card['customfield_shorttext100'] ?? '' }}</p>
                    <p><strong>NBN POI:</strong> {{ $card['customfield_shorttext120'] ?? '' }}</p>
                    <p><strong>Region:</strong> {{ $card['customfield_shorttext123'] ?? '' }}</p>
                    <p><strong>Restoration SLA:</strong> {{ $service_restoration_sla }}</p>
                    <p><strong>CVC Inclusion:</strong> {{ $card['customfield_shorttext119'] ?? '' }}</p>
                    <p><strong>Aggregation Method:</strong> {{ $aggregation_method }}</p>
                    @if(!empty($card['customfield_shorttext106']) && $card['customfield_shorttext106'] > 0)
					    <p><strong>SLAN:</strong> {{ $card['customfield_shorttext106'] }}</p>
					@endif

					@if(!empty($card['customfield_shorttext114']) && $card['customfield_shorttext114'] > 0)
					    <p><strong>CLAN:</strong> {{ $card['customfield_shorttext114'] }}</p>
					@endif

                    @if(!empty($card['customfield_decimal1']) && $card['customfield_decimal1'] > 0)
                        <p><strong>Subsequent Installation Fee: $</strong> {{ $card['customfield_decimal1'] }}</p>
                    @endif

                    @if(!empty($card['customfield_decimal2']) && $card['customfield_decimal2'] > 0)
                        <p><strong>New Development Fee: $</strong> {{ $card['customfield_decimal2'] }}</p>
                    @endif

                    @if(!empty($card['customfield_shorttext172']) && $card['customfield_shorttext172'] > 0)
                        <p><strong>Technician Fee: $</strong> {{ $card['customfield_shorttext172'] }}</p>
                    @endif

                    @if(!empty($card['customfield_shorttext173']) && $card['customfield_shorttext173'] > 0)
                        <p><strong>NTD Installation Fee: $</strong> {{ $card['customfield_shorttext173'] }}</p>
                    @endif
                    <p><strong>Site Name:</strong> {{ $card['customfield_shorttext34'] }} </p>
                    <br>

                    <h3><strong>Radius Connection Details</strong></h3>
                    <p>
                        @php
                            $serviceType = $card['customfield_shorttext101'] ?? '';
                        @endphp

                        {{-- Username --}}
                        @if($serviceType === 'IPOE' && !empty($card['customfield_shorttext100']))
                            <b>Username:</b> {{ $card['customfield_shorttext100'] }}<br>
                        @elseif($serviceType === 'PPPOE' && !empty($card['customfield_shorttext47']))
                            <b>Username:</b> {{ $card['customfield_shorttext47'] }}<br>
                        @endif

                        {{-- Password (only for PPPOE) --}}
                        @if($serviceType === 'PPPOE' && !empty($card['customfield_shorttext49']))
                            <b>Password:</b> {{ $card['customfield_shorttext49'] }}<br>
                        @endif

                        {{-- IP Address --}}
                        @if(!empty($card['customfield_shorttext28']))
                            <b>IP Address:</b> {{ $card['customfield_shorttext28'] }}<br>
                        @endif
                    </p>
                </div>
            </div>

            @if ($serviceLog && $serviceLog->action === 'Termination')
                <div class="mt-6 p-4 bg-white rounded-lg shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">
                        Termination Status: {{ $serviceLog->status }}
                    </h3>
                    <ul class="space-y-1 text-gray-700 text-m">
                        <li class="flex justify-between">
                            <span>Radius:</span>
                            <span class="{{ $serviceLog->delete_radius ? 'text-green-600' : 'text-yellow-500' }}">
                                {{ $serviceLog->delete_radius ? '✓ Deleted' : 'Pending' }}
                            </span>
                        </li>
                        @php
                            $metadata = json_decode($serviceLog->metadata, true);
                        @endphp

                        @if (isset($metadata['service_type']) && $metadata['service_type'] === 'IPOE')
                            <li class="flex justify-between">
                                <span>DHCP:</span>
                                <span class="{{ $serviceLog->delete_dhcp ? 'text-green-600' : 'text-yellow-500' }}">
                                    {{ $serviceLog->delete_dhcp ? '✓ Deleted' : 'Pending' }}
                                </span>
                            </li>
                        @endif

                        <li class="flex justify-between">
                            <span>Status:</span>
                            <span class="font-medium">
                                {{ $serviceLog->status ?? 'N/A' }}
                            </span>
                        </li>
                        <li class="flex justify-between">
                			<span>Terminated By:</span>
                			<span class="font-medium">
                    			{{ $serviceLog->triggered_user ?? 'N/A' }}
                			</span>
            			</li>
                    	<li class="flex justify-between">
                			<span>Terminated At:</span>
                			<span class="font-medium">
                    			{{ $serviceLog->created_at ?? 'N/A' }}
                			</span>
            			</li>
                    </ul>
                </div>
            @elseif ($serviceLog && $serviceLog->action === 'Suspended')
                <div class="mt-6 p-4 bg-white rounded-lg shadow-sm">
                    <h3 class="text-lg font-semibold text-gray-800 mb-3">Service Suspended</h3>
                    <ul class="space-y-1 text-gray-700 text-m">
            @endif
        </div>
    </div>
</x-app-layout>
