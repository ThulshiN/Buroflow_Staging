<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ __('Qntrl Card Details') }}
        </h2>
        <br>
        <a href="/qntrl/index" class="btn primary">Go Back</a>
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
                <div class="px-3 py-4 prose">
                <p>
				    <b>Status:</b>
    				<span class="{{ $liveStatus === 'ONLINE' ? 'text-green-600 font-semibold' : 'text-red-600 font-semibold' }}">
        				{{ $liveStatus }}
    				</span>
				</p>
                    <p><b>Reference:</b> {{ $card['customfield_shorttext22'] }} <br>
                    <b>Qntrl Card:</b> {{ $card['id'] }}<br>
                    <b>Qntrl Card No:</b> {{ $card['no'] }}<br>
                    <b>Reseller:</b> {{ $card['customfield_shorttext24'] }}<br>
                    <b>User:</b> {{ $card['customfield_shorttext53'] }}<br>
                    <b>User Email:</b> {{ $card['customfield_shorttext54'] }}<br>
                    <b>Order Status:</b> {{ $card['customfield_dropdown4'] }} <br>
                    <b>Stage:</b> {{ $card['stage_name'] }} <br>
                    <b>Transfer Date:</b> {{ $card['due_date_hours'] }} <br>
                  	<form action="{{ route('qntrltest.update') }}" method="POST">
                        @csrf
                        <input type="hidden" name="cardId" value="{{ $card['id'] }}">
                        {{-- <input type="text" name="due_date" id="due_date_picker"> --}}
                        <input type="datetime-local" name="due_date">
                        <input type="submit" class= "btn success" value="Change Transfer Date">
                        {{-- <script>
                            flatpickr('#due_date_picker', {
                                enableTime: true,
                                dateFormat: "Y-m-d H:i",
                                time_24hr: true,
                            });
                        </script> --}}
                    </form>
                    <br>
                    <b>Order Submission Date:</b> {{ $card['created_date_hours'] }}</p>
                    <b>Order Modified Date UTC:</b> {{ $card['modified_date_utc'] }}</p>

                    <h2>Order Details</h2>
                    <b>LOCID:</b> {{ $card['customfield_shorttext14'] }} <br>
                    <b>NTD ID:</b> {{ $card['customfield_shorttext37'] }} <br>
                    @if(!empty($card['customfield_shorttext42']) && $card['customfield_shorttext42'] != 0)
                    	<b>Copper Pair ID:</b> {{ $card['customfield_shorttext42'] }} <br>
                    @endif
                    <b>Previous ISP:</b> {{ $card['customfield_shorttext17'] }} <br>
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
                    <b>AVC ID:</b> {{ $card['customfield_shorttext99'] }} <br>
                    <b>New AVC ID:</b> {{ $card['customfield_shorttext100'] }} <br>
                </div>
                <div class="px-3 py-4 prose">
                    
                    @if (isset($card['customfield_dropdown4']) && !in_array($card['customfield_dropdown4'], ['Service Delivered','Transfer Completed', 'Cancelled', 'Closed', 'Terminated', 'Order Submitted']))
                    <form action="{{ route('qntrltest.update') }}" method="POST">
                        @csrf
                        <input type="hidden" name="cardId" value="{{ $card['id'] }}">
                        <input type="hidden" name="customfield_dropdown4" value="31914000000046150">
                        <input type="submit" class= "btn danger" value="Cancel Order">
                    </form>
                    @else
                    <button type="button" class="btn danger" disabled>Cancel Order</button>
                    @endif

                    <h2>Customer Order Details</h2>
                    <p>
                    	@if(!empty($card['customfield_shorttext18']) && $card['customfield_shorttext18'] != 0)
                        	<b>Customer Reference:</b> {{ $card['customfield_shorttext18'] }} <br>
                        @endif
                        <b>Customer Name:</b> {{ $card['customfield_shorttext21'] }} <br>
                        @if(!empty($card['customfield_shorttext16']) && $card['customfield_shorttext16'] != 0)
                        	<b>Customer Retail Account Number:</b> {{ $card['customfield_shorttext16'] }} <br>
                        @endif                        
                        <b>Site Name:</b> {{ $card['customfield_shorttext34'] }} <br>
                        <b>NBN Speed:</b> {{ $card['customfield_dropdown6'] }} <br>
                        <b>Contract Term:</b> {{ $card['customfield_dropdown14'] }} <br>
                    </p> 
                    <h3>Radius Connection Details</h3>
                    <p>
                        <b>Username:</b> {{ $card['customfield_shorttext47'] }} <br>
                        <b>Password:</b> {{ $card['customfield_shorttext49'] }} <br>
                        <b>IP Address:</b> {{ $card['customfield_shorttext28'] }}
                    </p>
                    <h3>Site Address</h3>
                    <p>
                        @if ( $card['customfield_shorttext20'] )
                            {{ $card['customfield_shorttext20'] }} <br> 
                        @endif
                        {{ $card['customfield_shorttext23'] }} {{ $card['customfield_shorttext9'] }} <br>
                        {{ $card['customfield_shorttext8'] }}, {{ $card['customfield_shorttext13'] }} {{ $card['customfield_shorttext11'] }}
                    </p>
                </div>
            </div>
            
        </div>
    </div>
</x-app-layout>
