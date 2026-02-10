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
			if ($card['layout_id'] == '31914000001903207') {
    			$orderType = 'New Order';
			} elseif ($card['layout_id'] == '31914000000046029') {
			    $orderType = 'Transfer Order';
			}  
        @endphp

        <div style="background-color: {{ $barColor }};" class="text-white font-semibold px-6 py-3 rounded-t-lg shadow-inner">
            <div class="flex justify-between items-center">
                <span>THIS SERVICE IS {{ ucfirst($liveStatus) }}</span>

                <div class="space-x-2">
                    <a href="{{ route('qntrlservices.authentications', ['username' => $card['customfield_shorttext47']]) }}" 
                       class="px-3 py-1 rounded transition inline-block"
                       style="background-color: #B0B0B0; color: black;"
                       onmouseover="this.style.backgroundColor='#9E9E9E'"
                       onmouseout="this.style.backgroundColor='#B0B0B0'"
                       target="_blank">
                        Authentications
                    </a>
                    <a href="{{ route('qntrlservices.status', ['username' => $card['customfield_shorttext47']]) }}" 
                       class="px-3 py-1 rounded transition inline-block"
                       style="background-color: #B0B0B0; color: black;"
                       onmouseover="this.style.backgroundColor='#9E9E9E'"
                       onmouseout="this.style.backgroundColor='#B0B0B0'"
                       target="_blank">
                        Status
                    </a>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-b-lg shadow-xl p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- Left column: Service Details --}}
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
                    <p><strong>LOC ID:</strong> {{ $card['customfield_shorttext14'] ?? '' }}</p>
                    <p><b>Buroflow Reference:</b> {{ $card['customfield_shorttext22'] }} <br>
                    <b>Qntrl Card:</b> {{ $card['id'] }}<br>
                    <b>Qntrl Card No:</b> {{ $card['prefix'] }}-{{ $card['no'] }}<br>
                    <b>Buroflow User:</b> {{ $card['customfield_shorttext53'] }}<br>
                    <b>Buroflow User Email:</b> {{ $card['customfield_shorttext54'] }}<br>
                    <b>Order Status:</b> {{ $card['customfield_dropdown4'] }} <br>
                    <b>Stage:</b> {{ $card['stage_name'] }} <br>
                    <b>Transfer Date:</b> {{ $card['due_date_hours'] }} <br>
                    <b>Order Submission Date:</b> {{ $card['created_date_hours'] }}</p>                    
                </div>

                <div class="px-3 py-4 prose space-y-4">
                    <h2>AAPT Order Details</h2>
                    <b>AAPT Response Code:</b> {{ $card['customfield_longtext2'] }}<br>
                    @if(!empty($card['customfield_shorttext32']) && $card['customfield_shorttext32'] != 0)
                    	<b>AAPT Error Message:</b> {{ $card['customfield_shorttext32'] }}<br>
                    @endif
                    @if(!empty($card['customfield_longtext3']) && $card['customfield_longtext3'] != 0)
                    	<b>AAPT Error Additional Info:</b> {{ $card['customfield_longtext3'] }}<br>
                    @endif
                    <b>AAPT Sales Order ID:</b> {{ $card['customfield_shorttext36'] }} <br>
                    <b>AAPT Service ID:</b> {{ $card['customfield_shorttext35'] }} <br>
                    <b>AAPT Standard Access ID</b> {{ $card['customfield_shorttext45'] }} <br>
                    <b>AAPT Product Order ID:</b> {{ $card['customfield_shorttext40'] }} <br>
                    <b>AAPT Product Order Activity:</b> {{ $card['customfield_shorttext43'] }} <br>
                    @if ($card['customfield_date6'])
                        <b>Order Completion Date:</b> {{ $card['customfield_date6_hours'] }} <br>
                    @else
                        <b>Order Completion Date:</b> {{ $card['customfield_date6_utc'] }} <br>
                    @endif
                    <b>New AVC ID:</b> {{ $card['customfield_shorttext100'] }} <br>
                    <br>
                    <h2>Customer Order Details</h2>
                    <p>
                        <b>Site Name:</b> {{ $card['customfield_shorttext34'] }} <br>
                        <b>LOCID:</b> {{ $card['customfield_shorttext14'] }} <br>
                        @if(!empty($card['customfield_shorttext37']) && $card['customfield_shorttext37'] != 0)
                        	<b>NTD ID:</b> {{ $card['customfield_shorttext37'] }} <br>
                        @endif
                        @if(!empty($card['customfield_shorttext39']) && $card['customfield_shorttext39'] != 0)
                        	<b>Port ID:</b> {{ $card['customfield_shorttext39'] }} <br>
                        @endif
                        @if(!empty($card['customfield_shorttext42']) && $card['customfield_shorttext42'] != 0)
                        	<b>Copper Pair ID:</b> {{ $card['customfield_shorttext42'] }} <br>
                        @endif
                        <b>NBN Speed:</b> {{ $card['customfield_dropdown6'] }} <br>
                        <b>Contract Term:</b> {{ $card['customfield_dropdown14'] }} <br>
                    </p> 
                    <br>
                    <h2>Radius Connection Details</h2>
                    <p>
                        <b>Username:</b> {{ $card['customfield_shorttext47'] }} <br>
                        <b>Password:</b> {{ $card['customfield_shorttext49'] }} <br>
                        <b>IP Address:</b> {{ $card['customfield_shorttext28'] }} 
                    </p>
                    <br>
                    <h2>Site Address</h2>
                    <p>
                        @if ( $card['customfield_shorttext20'] ) {{ $card['customfield_shorttext20'] }} <br> @endif
                        {{ $card['customfield_shorttext23'] }} {{ $card['customfield_shorttext9'] }} <br>
                        {{ $card['customfield_shorttext8'] }}, {{ $card['customfield_shorttext13'] }} {{ $card['customfield_shorttext11'] }}
                    </p>
                </div>
            </div>

            {{-- Right column: Termination Status --}}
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
