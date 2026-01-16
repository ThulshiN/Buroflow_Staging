<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ __('Qntrl New Order Details') }}
        </h2>
        <br>
        <a href="/neworders" class="btn primary">Go Back</a>
    </x-slot>
	@if(isset($card['customfield_shorttext175']) && $card['customfield_shorttext175'] === 'Yes')
        <div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-800 p-4 rounded mt-4 mx-6">
            ⚠️ <strong>Important Notice:</strong> This order was added manually.
        </div>
        <br>
    @endif
    <?php 
        $newOrderStatus = $card['customfield_dropdown4'];
        switch($newOrderStatus)
        {
			case '31914000000046147':
                $card['customfield_dropdown4'] =  'Submitted';
                break;
            case '31914000000046148':
                $card['customfield_dropdown4'] =  'Awaiting Transfer';
                break;
            case '31914000000046149':
                $card['customfield_dropdown4'] =  'Transfer Completed';
                break;
            case '31914000010021054':
                $card['customfield_dropdown4'] =  'Awaiting Order Submission';
                break;
            case '31914000000046150':
                $card['customfield_dropdown4'] =  'Cancelled';
                break;
            case '31914000010021065':
                $card['customfield_dropdown4'] =  'Order Submitted';
                break;
            case '31914000000046151':
                $card['customfield_dropdown4'] =  'Error';
                break;
            case '31914000001903501':
                $card['customfield_dropdown4'] =  'Service Delivered';
                break;
            case '31914000000046152':
                $card['customfield_dropdown4'] =  'Closed';
                break;
            case '31914000009803403':
                $card['customfield_dropdown4'] =  'Terminated';
                break;
            default:
                $card['customfield_dropdown4'] =  '';
        }

        $cardPlan = $card['customfield_dropdown6'];
        switch($cardPlan)
        {
            case '31914000000046203':
                $card['customfield_dropdown6'] = '25Mbps/5-10Mbps';
                break;
            case '31914000000046204':
                $card['customfield_dropdown6'] =  '25-50Mbps/5-20Mbps';
                break;
            case '31914000000046208':
                $card['customfield_dropdown6'] =  '25-100Mbps/5-40Mbps';
                break;
            case '31914000000046209':
                $card['customfield_dropdown6'] =  '100Mbps/40Mbps';
                break;
            case '31914000000046201':
                $card['customfield_dropdown6'] =  '12Mbps/1Mbps';
                break;
            case '31914000000046202':
                $card['customfield_dropdown6'] =  '25Mbps/5Mbps';
                break;
            case '31914000000046205':
                $card['customfield_dropdown6'] =  '25Mbps/10Mbps';
                break;
            case '31914000000046206':
                $card['customfield_dropdown6'] =  '50Mbps/20Mbps';
                break;
            case '31914000000046207':
                $card['customfield_dropdown6'] =  '100Mbps/20Mbps';
                break;
            case '31914000000046210':
                $card['customfield_dropdown6'] =  '250Mbps/25Mbps';
                break;
            case '31914000000046212':
                $card['customfield_dropdown6'] =  '250Mbps/100Mbps';
                break;
            case '31914000000046211':
                $card['customfield_dropdown6'] =  '500Mbps/200Mbps';
                break;
            case '31914000000046214':
                $card['customfield_dropdown6'] =  '1000Mbps/50Mbps';
                break;
            case '31914000000046213':
                $card['customfield_dropdown6'] =  '1000Mbps/400Mbps';
                break;
            case '31914000009361996': 
                $card['customfield_dropdown6'] =  '50-100Mbps/20-40Mbps';
                break;
            case '31914000000046216':
                $card['customfield_dropdown6'] =  'FW Plus';
                break;
            case '31914000011832277': 
                $card['customfield_dropdown6'] =  '500Mbps/50Mbps';
                break;
            case '31914000011832278': 
                $card['customfield_dropdown6'] =  '750Mbps/50Mbps';
                break;
            case '31914000011832279': 
                $card['customfield_dropdown6'] =  '1000Mbps/100Mbps';
                break;
            case '31914000011832280': 
                $card['customfield_dropdown6'] =  '200-250Mbps/8-20Mbps';
                break;
            case '31914000011832281': 
                $card['customfield_dropdown6'] =  '400Mbps/10-40Mbps';
                break;
            case '31914000011832282': 
                $card['customfield_dropdown6'] =  '2000Mbps/100Mbps';
                break;
            default:
                $card['customfield_dropdown6'] =  '';
        }

        $cardTerm = $card['customfield_dropdown14'];
        switch($cardTerm)
        {
            case '31914000001197934':
                $card['customfield_dropdown14'] =  '0 Months';
                break;
            case '31914000001197935':
                $card['customfield_dropdown14'] =  '12 Months';
                break;
            case '31914000001197936':
                $card['customfield_dropdown14'] =  '24 Months';
                break;
            case '31914000001197937':
                $card['customfield_dropdown14'] =  '36 Months';
                break;
            case '31914000001197938':
                $card['customfield_dropdown14'] =  '48 Months';
                break;
            default:
                $card['customfield_dropdown14'] =  '';
        }
    ?>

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
                    <p><b>Buroflow Reference:</b> {{ $card['customfield_shorttext22'] }} <br>
                    <b>Qntrl Card:</b> {{ $card['id'] }}<br>
                    <b>Qntrl Card No:</b> {{ $card['prefix'] }}-{{ $card['no'] }}<br>
                    <b>Buroflow User:</b> {{ $card['customfield_shorttext53'] }}<br>
                    <b>Buroflow User Email:</b> {{ $card['customfield_shorttext54'] }}<br>
                    <b>Order Status:</b> {{ $card['customfield_dropdown4'] }} <br>
                    <b>Stage:</b> {{ $card['stage_name'] }} <br>
                    <b>Installation Date:</b> {{ $card['due_date_hours'] }} <br>
                    <form action="{{ route('qntrltest.update') }}" method="POST">
                        @csrf
                        <input type="hidden" name="cardId" value="{{ $card['id'] }}">
                        {{-- <input type="text" name="due_date" id="due_date_picker"> --}}
                        <input type="datetime-local" name="due_date">
                        <input type="submit" class= "btn success" value="Change Installation Date">
                        {{-- <script>
                            flatpickr('#due_date_picker', {
                                enableTime: true,
                                dateFormat: "Y-m-d H:i",
                                time_24hr: true,
                            });
                        </script> --}}
                    </form>
                    <b>Order Submission Date:</b> {{ $card['created_date_hours'] }}</p>
					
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
                        {{-- <b>Customer Reference:</b> {{ $card['customfield_shorttext28'] }} <br> --}}
                        {{-- <b>Customer Name:</b> {{ $card['customfield_shorttext30'] }} <br> --}}
                        {{-- <b>Customer Account Number:</b> {{ $card['customfield_shorttext36'] }} <br> --}}
                        <b>Site Name:</b> {{ $card['customfield_shorttext34'] }} <br>
                        <b>LOCID:</b> {{ $card['customfield_shorttext14'] }} <br>
                        <b>NTD ID:</b> {{ $card['customfield_shorttext37'] }} <br>
                        <b>Port ID:</b> {{ $card['customfield_shorttext39'] }} <br>
                        <b>Copper Pair ID:</b> {{ $card['customfield_shorttext42'] }} <br>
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
                        @if ( $card['customfield_shorttext20'] ) {{ $card['customfield_shorttext20'] }} <br> @endif
                        {{ $card['customfield_shorttext23'] }} {{ $card['customfield_shorttext9'] }} <br>
                        {{ $card['customfield_shorttext8'] }}, {{ $card['customfield_shorttext13'] }} {{ $card['customfield_shorttext11'] }}
                    </p>
                </div>
                
            </div>
            
        </div>
    </div>

</x-app-layout>