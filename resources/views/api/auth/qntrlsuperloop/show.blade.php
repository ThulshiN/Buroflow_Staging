<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ __('Qntrl Card Details') }}
        </h2>
    </x-slot>
	@if(isset($card['customfield_shorttext175']) && $card['customfield_shorttext175'] === 'Yes')
        <div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-800 p-4 rounded mt-4 mx-6">
            ⚠️ <strong>Important Notice:</strong> This order was added manually.
        </div>
        <br>
    @endif
    <div class="mx-auto">
        <div class="bg-white shadow-xl rounded-xl">
            <div class="grid grid-cols-2 gap-3">
            @php
                $latestEvent = App\Models\SuperloopWebhook::on('mysql')
                    ->where('order_id', $card['customfield_shorttext122'])
                    ->latest()
                    ->first();
                if($latestEvent){
                    $eventType = $latestEvent->event_type;

                    $eventType = str_replace('.', ' ', $eventType);

                    $eventType = str_ireplace('event', '', $eventType);

                    $eventType = ucwords($eventType);
                }else{
                    $eventType =null;
                }
                // dd($eventType);
            @endphp

                {{-- LEFT COLUMN --}}
                <div class="px-3 py-4 prose">
                    <p>
                		<p>
						    <b>Status:</b>
							    <span class="{{ $liveStatus === 'ONLINE' ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold' }}">
        							{{ $liveStatus }}
    							</span>
						</p>
                        <b>Reference:</b> {{ $card['customfield_shorttext22'] ?? '' }} <br>
                        <b>Qntrl Card:</b> {{ $card['id'] ?? '' }}<br>
                        <b>Qntrl Card No:</b> {{ $card['no'] ?? '' }}<br>
                        <b>Reseller:</b> {{ $card['customfield_shorttext24'] ?? '' }}<br>
                        <b>Order Status:</b> {{ $card['customfield_dropdown4'] ?? '' }} <br>
                        <b>Stage:</b> {{ $card['stage_name'] ?? '' }} <br>
						@if($eventType != null)
						    <b>Latest Superloop Event:</b> {{$eventType}} <br>
						@endif
                        <b>Preferred Order Submission Date:</b>
                        {{ isset($card['customfield_date25_utc']) 
                            ? \Carbon\Carbon::parse($card['customfield_date25_utc'])->format('M j, Y g:i A') 
                            : 'N/A' }} <br>

                        <form action="{{ route('qntrlsuperloop.update') }}" method="POST">
                                @csrf
                                <input type="hidden" name="cardId" value="{{ $card['id'] ?? '' }}">
                                <input type="datetime-local" id="due_date_picker" name="due_date">
                                <input type="submit" class="btn success" value="Change Transfer Date" 
                                    {{ (!empty($card['customfield_shorttext122']) && $card['customfield_shorttext122'] != 0) ? 'disabled' : '' }}>
                                <script>
                                    flatpickr('#due_date_picker', {
                                        enableTime: true,
                                        dateFormat: "Y-m-d H:i",
                                        time_24hr: true,
                                    });
                                </script>
                        </form>

                        <b>Order Submission Date:</b>
                        {{ isset($card['customfield_date3_utc']) 
                            ? \Carbon\Carbon::parse($card['customfield_date3_utc'])->format('M j, Y g:i A') 
                            : 'N/A' }} <br>

                        <b>Order Modified Date UTC:</b>
                        {{ isset($card['modified_date_utc']) 
                            ? \Carbon\Carbon::parse($card['modified_date_utc'])->format('M j, Y g:i A') 
                            : 'N/A' }} <br>
						@if(!empty($card['customfield_shorttext32']) && $card['customfield_shorttext32'] != 0)
							<b>Error Message:</b> {{ $card['customfield_shorttext32'] ?? '' }}<br>
						@endif
                        @if(!empty($card['customfield_longtext10']) && $card['customfield_longtext10'] != 0)
                        	<b>Error Response:</b> {{ $card['customfield_longtext10'] ?? '' }}<br>
						@endif
                        <h2>Order Details</h2>
                        <b>LOCID:</b> {{ $card['customfield_shorttext14'] ?? '' }} <br>
                        <b>Service Type:</b> {{ $card['customfield_shorttext101'] ?? '' }} <br>
                        <b>Infrastructure ID:</b> {{ $card['customfield_shorttext113'] ?? '' }} <br>
                        @if(!empty($card['customfield_decimal1']) && $card['customfield_decimal1'] > 0)
						    <b>New Installation Charge:</b> ${{ $card['customfield_decimal1'] }} <br>
						@endif
                        <b>Superloop Order ID:</b> {{ $card['customfield_shorttext122'] ?? '' }} <br>
                        <b>Superloop Speed:</b> {{ $card['customfield_shorttext104'] ?? '' }}<br>
                        <b>Service Class:</b> {{ $card['customfield_shorttext59'] ?? '' }}<br>
                        @if(isset($card['layout_id']) && ($card['layout_id'] === '31914000009009787' || $card['layout_id'] === '31914000009019507'))
                        <b>Old AVC ID:</b> {{ $card['customfield_shorttext99'] ?? '' }}<br>
                        <b>New AVC ID:</b> {{ $card['customfield_shorttext100'] ?? '' }}<br>
                        @else
                        <b>New AVC ID:</b> {{ $card['customfield_shorttext100'] ?? '' }}<br>
                        @endif
                        @if(!empty($card['customfield_shorttext115']) && $card['customfield_shorttext115'] > 0)
                        <b>Port ID:</b> {{ $card['customfield_shorttext115'] ?? '' }}<br>
                        @endif
                        <b>Service ID:</b>
                        @if (!empty($card['customfield_shorttext35']))
                            {{ $card['customfield_shorttext35'] }}
                        @elseif (!empty($serviceId))
                            {{ $serviceId }}
                        @else
                            N/A
                        @endif
                        <br>
                        @if(!empty($card['customfield_shorttext106']) && $card['customfield_shorttext106'] > 0)
						    <b>SLAN: {{ $card['customfield_shorttext106'] }}</b>
						@endif
						<br>
						@if(!empty($card['customfield_shorttext114']) && $card['customfield_shorttext114'] > 0)
					    	<b>CLAN: {{ $card['customfield_shorttext114'] }}</b>
						@endif
                            
						@if(!empty($card['customfield_decimal1']) && $card['customfield_decimal1'] > 0)
                        	<b><strong>Subsequent Installation Fee: $</strong> {{ $card['customfield_decimal1'] }}</b>
                    	@endif
                    	@if(!empty($card['customfield_decimal2']) && $card['customfield_decimal2'] > 0)
                        	<b><strong>New Development Fee: $</strong> {{ $card['customfield_decimal2'] }}</b>
                    	@endif
                    	@if(!empty($card['customfield_shorttext172']) && $card['customfield_shorttext172'] > 0)
                        	<b><strong>Technician Fee: $</strong> {{ $card['customfield_shorttext172'] }}</b>
                    	@endif
                    	@if(!empty($card['customfield_shorttext173']) && $card['customfield_shorttext173'] > 0)
                        	<b><strong>NTD Installation Fee: $</strong> {{ $card['customfield_shorttext173'] }}</b>
                    	@endif
                        <br>
                        <h2>Customer Order Details</h2>
                    	<p>
                        	<b>Customer Reference:</b> {{ $card['customfield_shorttext18'] ?? '' }} <br>
                        	<b>Customer Name:</b> {{ $card['customfield_shorttext21'] ?? '' }} <br>
                        	<b>Customer Retail Account Number:</b> {{ $card['customfield_shorttext16'] ?? '' }} <br>
                        	<b>Site Name:</b> {{ $card['customfield_shorttext34'] ?? '' }} <br>
                    	</p>
                        
                    </p>
                </div>

                {{-- RIGHT COLUMN --}}
                <div class="px-3 py-4 prose">
                    @if (isset($card['customfield_dropdown4']) && !in_array($card['customfield_dropdown4'], ['Service Delivered', 'Transfer Completed', 'Cancelled', 'Closed', 'Terminated', 'Order Submitted']))
                        <form action="{{ route('qntrlsuperloop.update') }}" method="POST">
                            @csrf
                            <input type="hidden" name="cardId" value="{{ $card['id'] ?? '' }}">
                            <input type="hidden" name="customfield_dropdown4" value="31914000000046150">
                            <input type="submit" class="btn danger" value="Cancel Order">
                        </form>
                    @else
                        <button type="button" class="btn danger" disabled>Cancel Order</button>
                    @endif

                    <h3>Radius Connection Details</h3>
                    <p>
                        @if(!empty($card['customfield_shorttext47']))
                            <b>Username:</b> {{ $card['customfield_shorttext47'] }}<br>
                        @endif
                        @if(!empty($card['customfield_shorttext49']))
                            <b>Password:</b> {{ $card['customfield_shorttext49'] }}<br>
                        @endif
                        @if(!empty($card['customfield_shorttext28']))
                            <b>IP Address:</b> {{ $card['customfield_shorttext28'] }}<br>
                        @endif
                    </p>

                    <h3>Site Address</h3>
                    <p>
                        @if(isset($card['customfield_shorttext20']))
                            {{ $card['customfield_shorttext20'] }}<br>
                        @endif 
                            {{ $card['customfield_shorttext23'] ?? '' }} {{ $card['customfield_shorttext9'] ?? '' }}{{ $card['customfield_shorttext8'] ?? '' }}, {{ $card['customfield_shorttext13'] ?? '' }} {{ $card['customfield_shorttext11'] ?? '' }}
                    </p>

                    {{-- Appointment Details --}}
                    @if (!empty($card['customfield_shorttext60']) && $card['customfield_shorttext60'] != '0')
                        @php
                            $startTime = !empty($card['customfield_shorttext142']) ? \Carbon\Carbon::parse($card['customfield_shorttext142'])->format('Y-m-d H:i') : '';
                            $endTime = !empty($card['customfield_shorttext134']) ? \Carbon\Carbon::parse($card['customfield_shorttext134'])->format('Y-m-d H:i') : '';
                        @endphp

                        <div x-data="{ open: false, confirmCancel: false }" class="space-y-4 mt-6">
                            <h3>Appointment Details</h3>

                            <p><strong>Status:</strong> {{ $card['customfield_shorttext133'] ?? '' }}</p>
                            <p><strong>ID:</strong> {{ $card['customfield_shorttext60'] ?? '' }}</p>
                            <p><strong>Start:</strong> {{ $startTime }}</p>
                            <p><strong>End:</strong> {{ $endTime }}</p>
                            <p><strong>Type:</strong> {{ $card['customfield_shorttext145'] ?? '' }}</p>
                            @if(!empty($card['customfield_longtext13']))
                                <p>SL status -  {{ $card['customfield_longtext13'] ?? '' }}</p>
                            @endif
                            <div class="flex gap-3 mt-4">
                                @if ($reschedulePending)
                                    <div class="text-red-600 font-semibold">Reschedule already pending.</div>
                                    <button class="btn primary opacity-50 cursor-not-allowed" disabled>Reschedule</button>
                            	@elseif(isset($card['customfield_dropdown4']) && in_array($card['customfield_dropdown4'], ['Service Delivered', 'Cancelled', 'Closed', 'Terminated']))
                            		<button class="btn primary opacity-50 cursor-not-allowed" disabled>Reschedule</button>
                                @else
                                    <button @click="open = true" class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700 transition">Reschedule</button>
                                @endif
                            
								@if(isset($card['customfield_dropdown4']) && in_array($card['customfield_dropdown4'], ['Service Delivered', 'Cancelled', 'Closed', 'Terminated']))
                            		<button class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 opacity-50 cursor-not-allowed" disabled>
                                    	Cancel
                                	</button>
                                @else
                                    <button @click="confirmCancel = true" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 transition">
                                    	Cancel
                                	</button>
                                @endif
                                
                            </div>

                            {{-- Reschedule Modal --}}
                            <div x-show="open" x-cloak class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 z-50">
                                <div @click.away="open = false" class="bg-white rounded-lg shadow-lg p-6 w-full max-w-3xl">
                                    <div class="flex justify-between items-center mb-4">
                                        <h3 class="text-lg font-bold">Reschedule Appointment</h3>
                                        <button @click="open = false" class="text-2xl text-gray-700">&times;</button>
                                    </div>
                                    <livewire:superloop.manage-appointments
                                        :orderId="isset($card['customfield_shorttext122']) ? $card['customfield_shorttext122'] : ''"
                                        :appointmentId="isset($card['customfield_shorttext60']) ? $card['customfield_shorttext60'] : ''"
                                        :cardId="isset($card['id']) ? $card['id'] : ''"
                                    />
                                </div>
                            </div>

                            {{-- Cancel Confirmation Modal --}}
                            <div x-show="confirmCancel" x-cloak class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 z-50">
                                <div @click.away="confirmCancel = false" class="bg-white p-6 rounded-lg shadow-md max-w-md w-full">
                                    <h3 class="text-lg font-semibold mb-3">Confirm Cancellation</h3>
                                    <p class="mb-4 text-gray-700">Are you sure you want to cancel this appointment?</p>
                                    <div class="flex justify-end gap-3">
                                        <button @click="confirmCancel = false" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">No</button>
                                        <form method="POST" action="{{ route('qntrlservices.deleteAppointment') }}">
                                            @csrf
                                            <input type="hidden" name="card" value="{{ base64_encode(json_encode($card)) }}">
                                            <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">Yes, Cancel</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
