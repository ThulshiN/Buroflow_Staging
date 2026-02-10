<x-app-layout>
    <x-slot name="header">
        <h2 class="text-2xl font-bold text-gray-900">
            {{ __('NBN Services') }}
        </h2>
    </x-slot>

    <!-- DataTables & jQuery -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

    <style>
        div.dataTables_filter { margin-bottom: 1rem; }
        #nbn-table td, #nbn-table th { padding-top: 1.25rem; padding-bottom: 1.25rem; }
        #nbn-table tbody tr:hover { background-color: #f0f9ff; }
        .btn.info { @apply bg-blue-500 hover:bg-blue-600 text-white font-medium py-1 px-3 rounded text-sm; }
        .bg-red-100 { background-color: #fee2e2 !important; }
        .action-menu-btn { background: transparent; border: none; font-size: 20px; cursor: pointer; color: #333; }
        .action-menu { min-width: 140px; box-shadow: 0 2px 8px rgb(0 0 0 / 0.15); }
        .action-menu a, .action-menu button { display: block; width: 100%; padding: 8px 12px; text-align: left; text-decoration: none; color: #333; }
        .action-menu a:hover, .action-menu button:hover { background-color: #f0f0f0; }
        td.relative { position: relative; }
        td.relative.flex { display: flex; align-items: center; gap: 0.5rem; }
    </style>

    <div class="p-6 bg-white rounded-lg shadow-md">
        <div class="overflow-x-auto">
            <table id="nbn-table" class="min-w-full divide-y divide-gray-300">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">Service Status</th>  					
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">Service ID</th>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">Service Type</th>
    					<th class="px-4 text-xs font-bold text-gray-700 uppercase">Reference</th>
                		<th class="px-4 text-xs font-bold text-gray-700 uppercase">Reseller</th>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">AVC ID</th>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">End User</th>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">Carrier</th>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">Username</th>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">Password</th>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">IP Address</th>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">Site Name</th>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">Site Address</th>
                        <th class="hidden">Created Date</th>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">Actions</th>
                    </tr>
                    <tr class="bg-white">
                        @for ($i = 0; $i < 14; $i++)
                            @if ($i === 10 || $i === 11)
                                <th></th>
                            @else
                                <th><input type="text" class="w-full px-3 py-2 text-sm border rounded" placeholder="Search..." /></th>
                            @endif
                        @endfor
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $cards = collect($cards)
                            ->filter(function($card) {
                                $fields = $card['fields'];
                                $layout = $card['layout_id'];
                                $isSuperloop = in_array($layout, [
                                    '31914000008967923', '31914000009019507', '31914000009020091', '31914000009009787'
                                ]);
                                $status = $fields['customfield_shorttext125'] ?? '';
								$serviceId = $fields['customfield_shorttext35'] ?? 0;

            					// Skip cards without valid service ID
            					if (empty($serviceId) || $serviceId == 0 || $fields['customfield_dropdown4'] === '31914000000046150') {
            					    return false;
            					}
                                // Determine service status
                                if ($fields['customfield_dropdown4'] === '31914000009803403') {
                                    $serviceStatus = 'Terminated';
                                } else if ($isSuperloop) {
                                    $serviceStatus = $status;
                                } else {
                                    $serviceStatus = ($status === 'Activated' || !empty($fields['customfield_shorttext35'])) ? 'Activated' : 'Terminated';
                                }

                                if ($isSuperloop && !in_array($serviceStatus, ['Activated', 'Terminated'])) {
                                    return false;
                                }
                                return true;
                            })
                            ->sortByDesc('created_time_long')
                            ->values();
                    @endphp

                    @foreach ($cards as $card)
                        @php
                            $layout = $card['layout_id'];
                            $carrier = match ($layout) {
                                '31914000008967923', '31914000009019507', '31914000009020091', '31914000009009787' => 'Superloop',
                                '31914000000046029', '31914000001903207' => 'AAPT',
                                default => '',
                            };

                            $fields = $card['fields'];
                            $serviceId = $fields['customfield_shorttext35'] ?? '';
                            $serviceType = $fields['customfield_shorttext101'] ?? 'PPPOE';
                            $username = $serviceType === 'IPOE' ? ($fields['customfield_shorttext100'] ?? '') : ($fields['customfield_shorttext47'] ?? '');
                            $isSuperloop = in_array($layout, ['31914000008967923', '31914000009019507', '31914000009020091', '31914000009009787']);
                            $status = $fields['customfield_shorttext125'] ?? '';
                            $password = $fields['customfield_shorttext49'] ?? '';  
                            $ipAddress = $fields['customfield_shorttext28'] ?? ''; 
                            $createdDate = isset($fields['customfield_date3']) ? \Carbon\Carbon::createFromTimestampMs((int) $fields['customfield_date3'])->format('Y-m-d H:i') : '';
                            $svlan = $fields['customfield_shorttext106'] ?? '';
                            $cvlan = $fields['customfield_shorttext114'] ?? '';

                            // Determine service status
                            if ($fields['customfield_dropdown4'] === '31914000009803403') {
                                $serviceStatus = 'Terminated';
                            } else if ($isSuperloop) {
                                $serviceStatus = $status;
                            } else {
                                $serviceStatus = ($status === 'Activated' || !empty($fields['customfield_shorttext35'])) ? 'Activated' : 'Terminated';
                            }

                            $statusLabel = match ($serviceStatus) {
                                'Terminated' => 'bg-red-100 text-red-700',
                                'Activated' => 'bg-green-100 text-green-700',
                                default => 'bg-gray-100 text-gray-700',
                            };
                        @endphp

                        <tr>
                            <td class="px-4 whitespace-wrap">
                                <span class="px-2 py-1 rounded text-sm font-semibold {{ $statusLabel }}">
                                    {{ $serviceStatus === 'Activated' ? 'Active' : $serviceStatus }}
                                </span>
                            </td>                               
                            <td class="px-4 whitespace-wrap">{{ $serviceId }}</td>
                            <td class="px-4 whitespace-wrap">{{ $serviceType }}</td>
                            <td class="px-4 whitespace-wrap">{{ $card['fields']['customfield_shorttext22'] }}</td>
                            <td class="px-4 whitespace-wrap">{{ $card['fields']['customfield_shorttext24'] }}</td>
                            <td class="px-4 whitespace-wrap">{{ $fields['customfield_shorttext100'] ?? '' }}</td>
                            <td class="px-4 whitespace-wrap">{{ $fields['customfield_shorttext21'] ?? '' }}</td>
                            <td class="px-4 whitespace-wrap">{{ $carrier }}</td>
                            <td class="px-4 whitespace-wrap">{{ $fields['customfield_shorttext47'] ?? '' }}</td>
                            <td class="px-4 whitespace-wrap">{{ $password }}</td>
                            <td class="px-4 whitespace-wrap">{{ $ipAddress }}</td>
                            <td class="px-4 whitespace-wrap">{{ $fields['customfield_shorttext34'] ?? '' }}</td>
                            <td class="px-4 whitespace-wrap">
                                {!! implode(' ', array_filter([
                                    $fields['customfield_shorttext20'] ?? '',
                                    $fields['customfield_shorttext23'] ?? '',
                                    $fields['customfield_shorttext9'] ?? '',
                                    $fields['customfield_shorttext8'] ?? '',
                                    $fields['customfield_shorttext13'] ?? '',
                                    $fields['customfield_shorttext11'] ?? '',
                                ])) !!}
                            </td>
                            <td class="hidden" data-order="{{ $card['created_time_long'] }}">{{ $createdDate }}</td>

                           <td class="px-4 whitespace-nowrap relative flex items-center space-x-2">
                                <a href="{{ route('superloop.show-nbn-serviceqntrlservices.show', $card['id']) }}" class="btn info">Show</a>
                                <div class="relative">
                                    <button class="action-menu-btn" data-id="{{ $card['id'] }}">&#x22EE;</button>
                                    <div class="action-menu hidden absolute bg-white border rounded shadow-md right-0 mt-2 z-10">
                                        @foreach (['cancel' => 'Terminate', 'suspend' => 'Suspend', 'reactivate' => 'Reactivate'] as $action => $label)
                                            @php
									            $isDisabled = ($serviceStatus === 'Terminated');
									        @endphp
                                            @if($action === 'cancel' && in_array($card['layout_id'], ['31914000000046029', '31914000001903207']))
                                                <form method="POST" action="{{ route('qntrlservices.aaptcancel') }}" class="service-action-form">
                                                    @csrf
                                                    <input type="hidden" name="contact_name" value="{{ $fields['customfield_shorttext52'] ?? '' }}">
                                                    <input type="hidden" name="contact_email" value="{{ $fields['customfield_shorttext10'] ?? '' }}">
                                                    <input type="hidden" name="contact_phone" value="{{ $fields['customfield_shorttext15'] ?? '' }}">
                                                    <input type="hidden" name="access_id" value="{{ $fields['customfield_shorttext45'] ?? '' }}">
                                                    <input type="hidden" name="service_id" value="{{ $serviceId }}">
                                                    <input type="hidden" name="card_id" value="{{ $card['id'] }}">
                                            		<input type="hidden" name="username" value="{{ $username }}">
                                                    <input type="hidden" name="password" value="{{ $password }}">
                                                    <input type="hidden" name="ipAddress" value="{{ $ipAddress }}">
                                                    <input type="hidden" name="service_type" value="{{ $serviceType }}">
                                                    <button type="submit" class="action-item w-full px-4 py-2 hover:bg-gray-100 {{ $isDisabled ? 'opacity-50 cursor-not-allowed' : '' }}"  {{ $isDisabled ? 'disabled' : '' }}>{{ $label }} Service</button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route("qntrlservices.$action") }}" class="service-action-form">
                                                    @csrf
                                                    <input type="hidden" name="service_id" value="{{ $serviceId }}">
                                                    <input type="hidden" name="username" value="{{ $username }}">
                                                    <input type="hidden" name="password" value="{{ $password }}">
                                                    <input type="hidden" name="ipAddress" value="{{ $ipAddress }}">
                                                    <input type="hidden" name="service_type" value="{{ $serviceType }}">
                                                    <input type="hidden" name="service_carrier" value="{{ $carrier }}">
                                                    <input type="hidden" name="card_id" value="{{ $card['id'] }}">
                                                    <input type="hidden" name="cvlan" value="{{ $cvlan }}">
                                                    <input type="hidden" name="svlan" value="{{ $svlan }}">
                                                    <button type="submit" class="action-item w-full px-4 py-2 hover:bg-gray-100 {{ $isDisabled ? 'opacity-50 cursor-not-allowed' : '' }}"  {{ $isDisabled ? 'disabled' : '' }}>{{ $label }} Service</button>
                                                </form>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <script>
        $(document).ready(function () {
            const table = $('#nbn-table').DataTable({
                orderCellsTop: true,
                fixedHeader: true,
                pageLength: 25,
                order: [[10, 'desc']],
                columnDefs: [{ targets: [10, 11], visible: false, searchable: false }],
                createdRow: function (row, data) {
                    if (data[11] === 'Terminated') {
                        $(row).addClass('bg-red-100');
                        $('td', row).addClass('line-through text-red-600');
                    }
                }
            });

            $('#nbn-table thead tr:eq(1) th').each(function (i) {
                $('input', this).on('keyup change', function () {
                    if (table.column(i).search() !== this.value) {
                        table.column(i).search(this.value).draw();
                    }
                });
            });

            $(document).click(function (e) {
                if (!$(e.target).closest('.action-menu-btn, .action-menu').length) {
                    $('.action-menu').addClass('hidden');
                }
            });

            $('#nbn-table').on('click', '.action-menu-btn', function (e) {
                e.stopPropagation();
                const menu = $(this).siblings('.action-menu');
                $('.action-menu').not(menu).addClass('hidden');
                menu.toggleClass('hidden');
            });
        });
    </script>
</x-app-layout>
