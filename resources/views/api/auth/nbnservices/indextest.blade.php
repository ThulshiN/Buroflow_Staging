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
        #nbn-table td, #nbn-table th {
            padding-top: 1.25rem; /* py-5 */
            padding-bottom: 1.25rem;
        }

        #nbn-table tbody tr:hover {
            background-color: #f0f9ff;
        }

        .btn.info {
            @apply bg-blue-500 hover:bg-blue-600 text-white font-medium py-1 px-3 rounded text-sm;
        }

        .bg-red-100 {
            background-color: #fee2e2 !important; /* Terminated */
        }

        .bg-green-100 {
            background-color: #d1fae5 !important; /* Activated */
        }

        .action-menu-btn {
            background: transparent;
            border: none;
            font-size: 20px;
            cursor: pointer;
            user-select: none;
            padding: 0;
            line-height: 1;
            color: #333;
        }

        .action-menu {
            min-width: 140px;
            box-shadow: 0 2px 8px rgb(0 0 0 / 0.15);
        }

        .action-menu a, .action-menu button {
            display: block;
            padding: 8px 12px;
            text-decoration: none;
            color: #333;
            background: none;
            border: none;
            width: 100%;
            text-align: left;
        }

        .action-menu a:hover, .action-menu button:hover {
            background-color: #f0f0f0;
        }

        td.relative {
            position: relative;
        }

        td.relative.flex {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
    </style>

    <div class="p-6 bg-white rounded-lg shadow-md">
        <div class="overflow-x-auto">
            <table id="nbn-table" class="min-w-full divide-y divide-gray-300">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">Service Status</th>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">Service ID</th>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">Service Type</th>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">AVC ID</th>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">Sub Account</th>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">End User</th>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">Carrier</th>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">Username</th>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">Password</th>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">IP Address</th>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">Site Name</th>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">Site Address</th>
                        <th class="hidden">Created Date</th>
                        <th class="hidden">Status</th>
                        <th class="px-4 text-xs font-bold text-gray-700 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $cards = collect($cards)
                            ->filter(fn($card) => $card['fields']['customfield_shorttext35'] ?? null)
                            ->sortByDesc('created_time_long')
                            ->values();
                    @endphp
                    @foreach ($cards as $card)
                        @php
                            $layout = $card['layout_id'];
                            $carrier = match($layout) {
                                '31914000008967923', '31914000009019507', '31914000009020091', '31914000009009787' => 'Superloop',
                                '31914000000046029', '31914000001903207' => 'AAPT',
                                default => ''
                            };
                            $fields = $card['fields'];
                            $status = $fields['customfield_shorttext125'] ?? '';
                            $rowClass = $status === 'Terminated' ? 'bg-red-100' : ($status === 'Activated' ? 'bg-green-100' : '');
                        @endphp
                        <tr class="{{ $rowClass }}">
                            <td class="px-4">{{ $status }}</td>
                            <td class="px-4">{{ $fields['customfield_shorttext35'] ?? '' }}</td>
                            <td class="px-4">{{ $fields['customfield_shorttext101'] ?? '' }}</td>
                            <td class="px-4">{{ $fields['customfield_shorttext100'] ?? '' }}</td>
                            <td class="px-4">{{ $fields['customfield_shorttext46'] ?? '' }}</td>
                            <td class="px-4">{{ $fields['customfield_shorttext21'] ?? '' }}</td>
                            <td class="px-4">{{ $carrier }}</td>
                            <td class="px-4">{{ $fields['customfield_shorttext47'] ?? '' }}</td>
                            <td class="px-4">{{ $fields['customfield_shorttext49'] ?? '' }}</td>
                            <td class="px-4">{{ $fields['customfield_shorttext28'] ?? '' }}</td>
                            <td class="px-4">{{ $fields['customfield_shorttext34'] ?? '' }}</td>
                            <td class="px-4">
                                {!! 
                                    (($fields['customfield_shorttext20'] ?? '') . ' ' .
                                    ($fields['customfield_shorttext23'] ?? '') . ' ' .
                                    ($fields['customfield_shorttext9'] ?? '') . ' ' .
                                    ($fields['customfield_shorttext8'] ?? '') . ' ' .
                                    ($fields['customfield_shorttext13'] ?? '') . ' ' .
                                    ($fields['customfield_shorttext11'] ?? '')) 
                                !!}
                            </td>
                            <td class="hidden" data-order="{{ $card['created_time_long'] }}">
                                {{ isset($fields['customfield_date3']) ? \Carbon\Carbon::createFromTimestampMs((int) $fields['customfield_date3'])->format('Y-m-d H:i') : '' }}
                            </td>
                            <td class="hidden">{{ $status }}</td>
                            @php
                                $serviceId = $fields['customfield_shorttext35'];
                                $serviceType = $fields['customfield_shorttext101'];
                                $username = $serviceType === 'IPOE' ? $fields['customfield_shorttext100'] : $fields['customfield_shorttext47'];
                            @endphp
                            <td class="px-4 whitespace-nowrap relative flex items-center space-x-2">
                                <a href="{{ route('superloop.show-nbn-service', $card['id']) }}" class="btn info">Show</a>

                                <div class="relative">
                                    <button class="action-menu-btn" data-id="{{ $card['id'] }}">&#x22EE;</button>
                                    <div class="action-menu hidden absolute bg-white border rounded shadow-md right-0 mt-2 z-10">
                                        <form method="POST" action="{{ route('qntrlservices.cancel') }}">
                                            @csrf
                                            <input type="hidden" name="service_id" value="{{ $serviceId }}">
                                            <input type="hidden" name="username" value="{{ $username }}">
                                            <input type="hidden" name="service_type" value="{{ $serviceType }}">
                                            <button type="submit">Terminate Service</button>
                                        </form>

                                        <form method="POST" action="{{ route('qntrlservices.suspend') }}">
                                            @csrf
                                            <input type="hidden" name="service_id" value="{{ $serviceId }}">
                                            <input type="hidden" name="username" value="{{ $username }}">
                                            <input type="hidden" name="service_type" value="{{ $serviceType }}">
                                            <button type="submit">Suspend Service</button>
                                        </form>

                                        <form method="POST" action="{{ route('qntrlservices.reactivate') }}">
                                            @csrf
                                            <input type="hidden" name="service_id" value="{{ $serviceId }}">
                                            <input type="hidden" name="username" value="{{ $username }}">
                                            <input type="hidden" name="service_type" value="{{ $serviceType }}">
                                            <button type="submit">Reactivate Service</button>
                                        </form>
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
                pageLength: 25,
                order: [[10, 'desc']],
                columnDefs: [
                    { targets: [10, 11], visible: false, searchable: false }
                ]
            });

            // Toggle action menu
            $('#nbn-table').on('click', '.action-menu-btn', function (e) {
                e.stopPropagation();
                const menu = $(this).siblings('.action-menu');
                $('.action-menu').not(menu).addClass('hidden');
                menu.toggleClass('hidden');
            });

            $(document).click(function (e) {
                if (!$(e.target).closest('.action-menu-btn, .action-menu').length) {
                    $('.action-menu').addClass('hidden');
                }
            });
        });
    </script>
</x-app-layout>
