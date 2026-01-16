<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ __('Qntrl New Orders') }}
        </h2>
    </x-slot>

    <div class="flex flex-col">
        <div class="-my-2 overflow-x-auto">
            <div class="inline-block min-w-full py-2 align-middle">
                <div class="overflow-hidden border-b border-gray-200 shadow sm:rounded-lg">
                    <table class="min-w-full table-fixed divide-y divide-gray-200">
                      <div class="relative rounded-md shadow-sm fixed right-0 top-0 p-4">
                         <input type="text" id="searchInput" placeholder="Search..." class="px-3 py-1 border border-gray-300 rounded-md">
                      </div>
                        <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-3 py-3 text-xs font-medium tracking-wider text-left text-gray-500 uppercase">Card No.</th>
                            <th scope="col" class="px-3 py-3 text-xs font-medium tracking-wider text-left text-gray-500 uppercase">Card ID</th>
                            <th scope="col" class="px-3 py-3 text-xs font-medium tracking-wider text-left text-gray-500 uppercase">Reference</th>
                            <th scope="col" class="px-3 py-3 text-xs font-medium tracking-wider text-left text-gray-500 uppercase">Reseller</th>
                            <th scope="col" class="px-3 py-3 text-xs font-medium tracking-wider text-left text-gray-500 uppercase">Card Stage</th>
                            <th scope="col" class="px-3 py-3 text-xs font-medium tracking-wider text-left text-gray-500 uppercase">Order Status</th>
                            {{-- <th scope="col" class="px-3 py-3 text-xs font-medium tracking-wider text-left text-gray-500 uppercase">Transfer Date</th> --}}
                            <th scope="col" class="px-3 py-3 text-xs font-medium tracking-wider text-left text-gray-500 uppercase">LOC ID</th>
                            <th scope="col" class="px-4 py-3 text-xs font-medium tracking-wider text-left text-gray-500 uppercase">Address</th>
            
                            <th scope="col" class="px-4 py-3 text-xs font-medium tracking-wider text-left text-gray-500 uppercase">Show</th>
                            
                        </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                                @if (count($cards) > 0)
                                    @foreach ($cards as $card)
                                        <?php $orderStatus = $card['fields']['customfield_dropdown4'];
                                        switch($orderStatus)
                                        {
                                            case '31914000000046147':
                                                $card['fields']['customfield_dropdown4'] =  'Submitted';
                                                break;
                                            case '31914000000046148':
                                                $card['fields']['customfield_dropdown4'] =  'Awaiting Transfer';
                                                break;
                                            case '31914000000046149':
                                                $card['fields']['customfield_dropdown4'] =  'Transfer Completed';
                                                break;
                                            case '31914000000046150':
                                                $card['fields']['customfield_dropdown4'] =  'Cancelled';
                                                break;
                                            case '31914000000046151':
                                                $card['fields']['customfield_dropdown4'] =  'Error';
                                                break;
                                            case '31914000000046152':
                                                $card['fields']['customfield_dropdown4'] =  'Closed';
                                                break;
                                            case '31914000010021065':
                                                $card['fields']['customfield_dropdown4'] =  'Order Submitted';
                                                break;
                                            case '31914000010021054':
                                                $card['fields']['customfield_dropdown4'] =  'Awaiting Order Submission';
                                                break;
                                            case '31914000009803403':
                                                $card['customfield_dropdown4'] =  'Terminated';
                                                break;
                                            default:
                                                $card['fields']['customfield_dropdown4'] =  '';
                                        } ?>
                                        <tr>
                                            <td class="px-3 py-3 whitespace-wrap"> {{ $card['prefix'] }}-{{ $card['no'] }}</td>
                                            <td class="px-3 py-3 whitespace-wrap">{{ $card['id'] }}</td>
                                            <td class="px-3 py-3 whitespace-wrap">{{ $card['fields']['customfield_shorttext22'] }}</td>
                                            <td class="px-3 py-3 whitespace-wrap">{{ $card['fields']['customfield_shorttext24'] }}</td>
                                            <td class="px-3 py-3 whitespace-wrap">{{ $card['stage_name'] }}</td>
                                            <td class="px-3 py-3 whitespace-wrap">{{ $card['fields']['customfield_dropdown4'] }}</td>
                                            {{-- <td class="px-3 py-3 whitespace-wrap">{{ $card['due_date_hours'] }}</td> --}}
                                            <td class="px-3 py-3 whitespace-nowrap">{{ $card['fields']['customfield_shorttext14'] }}</td>
                                            <td class="px-4 py-3 whitespace-wrap">{{ $card['fields']['customfield_shorttext23'].' '. $card['fields']['customfield_shorttext9']}}<br>{{ $card['fields']['customfield_shorttext8'] }}, {{ $card['fields']['customfield_shorttext13'] }} {{ $card['fields']['customfield_shorttext11'] }}</td>
                
                                            <td class="px-4 py-3 whitespace-nowrap">
                                                <a href="{{ route('orderdetails', $card['id']) }}" class="btn blue btn info">
                                                    Show
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</x-app-layout>

<script>
    document.getElementById("searchInput").addEventListener("keyup", function() {
        var input, filter, table, tr, td, i, txtValue;
        input = document.getElementById("searchInput");
        filter = input.value.toUpperCase();
        table = document.getElementsByTagName("table")[0];
        tr = table.getElementsByTagName("tr");
        for (i = 0; i < tr.length; i++) {
            td = tr[i].getElementsByTagName("td")[2]; // Change index to the appropriate column
            if (td) {
                txtValue = td.textContent || td.innerText;
                if (txtValue.toUpperCase().indexOf(filter) > -1) {
                    tr[i].style.display = "";
                } else {
                    tr[i].style.display = "none";
                }
            }
        }
    });
</script>