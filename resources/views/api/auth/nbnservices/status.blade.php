<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="text-2xl font-bold text-gray-900">Last 3 Months of Service Status</h2>
            <a href="{{ url()->previous() }}" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">← Go Back</a>
        </div>
    </x-slot>

    <div class="mx-auto px-4 py-6">
        @if($service_status->isEmpty())
            <p class="text-gray-600">No status records found for this user.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white rounded shadow-md">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-4 py-2 text-left">NAS IP Address</th>
                            <th class="px-4 py-2 text-left">Session Life Time</th>
                            <th class="px-4 py-2 text-left">Start Date & Time</th>
                            <th class="px-4 py-2 text-left">Update Date & Time</th>
                            <th class="px-4 py-2 text-left">Stop Date & Time</th>
                            <th class="px-4 py-2 text-left">User Upload</th>
                            <th class="px-4 py-2 text-left">User Download</th>
                            <th class="px-4 py-2 text-left">Termination Cause</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($service_status as $record)
                            @php
                                $cause = $record->AcctTerminateCause;
                                $descriptions = [
                                    'User-Request' => 'User initiated the disconnect (logout).',
                                    'Lost-Carrier' => 'DCD was dropped on the port.',
                                    'Lost-Service' => 'User’s connection to a host was interrupted.',
                                    'Idle-Timeout' => 'Idle timer expired.',
                                    'Session-Timeout' => 'Max continuous time reached.',
                                    'Admin-Reset' => 'Admin reset the port/session.',
                                    'Admin-Reboot' => 'Admin terminated session before reboot.',
                                    'Port-Error' => 'Port error forced session end.',
                                    'NAS-Error' => 'NAS error forced session end.',
                                    'NAS-Request' => 'NAS ended session for a reason.',
                                    'NAS-Reboot' => 'Session ended due to NAS reboot.',
                                    'Port-Unneeded' => 'Bandwidth low, port released.',
                                    'Port-Preempted' => 'Port taken for higher priority use.',
                                    'Port-Suspended' => 'Session suspended.',
                                    'Service-Unavailable' => 'NAS couldn’t provide service.',
                                    'Callback' => 'NAS terminated session to callback.',
                                    'User-Error' => 'User input error.',
                                    'Host-Request' => 'Login host terminated session.',
                                    '' => 'Current Session. (Still online.)'
                                ];
                                $termination_description = $descriptions[$cause] ?? 'Unknown Error Type.';
                            @endphp
                            <tr class="border-t">
                                <td class="px-4 py-2">{{ $record->NASIPAddress }}</td>
                                <td class="px-4 py-2">{{ $record->AcctSessionMinutes }}</td>
                                <td class="px-4 py-2">{{ $record->AcctStartTime }}</td>
                                <td class="px-4 py-2">{{ $record->Updated }}</td>
                                <td class="px-4 py-2">{{ $record->AcctStopTime }}</td>
                                <td class="px-4 py-2">{{ $record->AcctInputMB }}</td>
                                <td class="px-4 py-2">{{ $record->AcctOutputMB }}</td>
                                <td class="px-4 py-2" title="{{ $termination_description }}">{{ $record->AcctTerminateCause ?: 'Online' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-app-layout>
