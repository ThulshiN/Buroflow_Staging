<div class="mx-auto px-4 py-6">
	<x-slot name="header">
    	<h2 class="text-xl font-semibold text-gray-800 leading-tight">
            {{ "Order Details" }}
        </h2>
   	</x-slot>


    <div class="p-6 bg-white shadow rounded-b-xl">
        <form wire:submit.prevent="submit" class="space-y-6">
			
            @php
                $isCancelDisabled = in_array($order_status, [
                    'Service Delivered',
                    'Transfer Completed',
                    'Cancelled',
                    'Closed',
                    'Terminated',
                    'Order Submitted'
                ]);

            @endphp

            <div class="flex items-center gap-3">

                <!-- Cancel Order Button -->
                <button
                    type="button"
                    class="btn red"
                    wire:click="cancelOrder"
                    wire:loading.attr="disabled"
                    wire:target="cancelOrder"
                    @if($isCancelDisabled) disabled @endif
                >
                    <span wire:loading.remove wire:target="cancelOrder">
                        Cancel Order
                    </span>
                    <span wire:loading wire:target="cancelOrder">
                        Cancelling...
                    </span>
                </button>

                @php
                    use Carbon\Carbon;

                    $preferredDatePassed = !empty($preffered_order_submission_date) && Carbon::parse($preffered_order_submission_date)->isPast();
                @endphp

                <div x-data="{ open: false, dueDate: '' }" class="relative">
                    <button
                        type="button"
                        class="btn green"
                        @click="open = !open"
                        @if($preferredDatePassed) disabled @endif
                    >
                        <span x-show="!open">Set Preferred Date</span>
                        <span x-show="open">Submit Date</span>
                    </button>

                    <!-- Date/Time Input -->
                    <div x-show="open" x-cloak class="absolute mt-2 bg-white p-3 rounded shadow z-50">
                        <input
                            type="datetime-local"
                            x-model="dueDate"
                            class="border px-2 py-1 rounded"
                            @if($preferredDatePassed) disabled @endif
                        />

                        <button
                            type="button"
                            class="btn primary mt-2"
                            @click.prevent="$wire.updatePreferredDate('{{ $card['id'] ?? '' }}', dueDate)"
                            wire:loading.attr="disabled"
                            wire:target="updatePreferredDate"
                            @if($preferredDatePassed) disabled @endif
                        >
                            <span wire:loading.remove wire:target="updatePreferredDate">Update</span>
                            <span wire:loading wire:target="updatePreferredDate">Updating...</span>
                        </button>
                    </div>
                </div>
            </div>
            <div class="pt-4 border-t">
                {{ $this->form }}
            </div>

        </form>
    </div>        
        
	{{-- Appointment Details --}}
    @if(!empty($card['customfield_shorttext60']) && $card['customfield_shorttext60'] != '0')
        @php
            $startTime = !empty($card['customfield_shorttext142']) ? \Carbon\Carbon::parse($card['customfield_shorttext142'])->format('Y-m-d H:i') : '';
            $endTime = !empty($card['customfield_shorttext134']) ? \Carbon\Carbon::parse($card['customfield_shorttext134'])->format('Y-m-d H:i') : '';
        @endphp

        <div class="flex justify-center mt-6">
            <div x-data="{ open: false, confirmCancel: false }" class="bg-white shadow-lg rounded-lg p-6 w-full max-w-3xl text-center flex flex-col items-center">
                
                <h3 class="text-lg font-semibold mb-4">Appointment Details</h3>

                <p><strong>Status:</strong> {{ $card['customfield_shorttext133'] ?? '' }}</p>
                <p><strong>ID:</strong> {{ $card['customfield_shorttext60'] ?? '' }}</p>
                <p><strong>Start:</strong> {{ $startTime }}</p>
                <p><strong>End:</strong> {{ $endTime }}</p>
                <p><strong>Type:</strong> {{ $card['customfield_shorttext145'] ?? '' }}</p>
                @if(!empty($card['customfield_longtext13']))
                    <p>SL status - {{ $card['customfield_longtext13'] }}</p>
                @endif

                <div class="flex gap-3 mt-4 justify-center">
                    <button @click="open = true" class="px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700 transition">Reschedule</button>
                    <button @click="confirmCancel = true" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 transition">Cancel</button>
                </div>

                {{-- Reschedule Modal --}}
                <div x-show="open" x-cloak class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 z-50">
                    <div @click.away="open = false" class="bg-white rounded-lg shadow-lg p-6 w-full max-w-3xl">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-bold">Reschedule Appointment</h3>
                            <button @click="open = false" class="text-2xl text-gray-700">&times;</button>
                        </div>
                        <livewire:superloop.manage-appointments
                            :orderId="$card['customfield_shorttext122'] ?? ''"
                            :appointmentId="$card['customfield_shorttext60'] ?? ''"
                            :cardId="$card['id'] ?? ''"
                        />
                    </div>
                </div>

                {{-- Cancel Modal --}}
                <div x-show="confirmCancel" x-cloak class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 z-50">
                    <div @click.away="confirmCancel = false" class="bg-white p-6 rounded-lg shadow-md max-w-md w-full text-center">
                        <h3 class="text-lg font-semibold mb-3">Confirm Cancellation</h3>
                        <p class="mb-4 text-gray-700">Are you sure you want to cancel this appointment?</p>
                        <div class="flex justify-center gap-3">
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
        </div>
    @endif
    @if(!empty($orderLogList))
    <div class="mt-10 bg-white p-4 shadow rounded-xl">
    <h3 class="text-lg font-bold mb-4">Action History</h3>

        <table class="w-full text-sm border">
            <thead>
            <tr class="bg-gray-100">
                <th class="border p-2">Action</th>
                <th class="border p-2">Actioned By</th>
                <th class="border p-2">Tenant</th>
                <th class="border p-2">Created At</th>
            </tr>
            </thead>
            <tbody>
            @foreach($orderLogList as $orderlog)
                @php
                    $created_at = !empty($orderlog['created_at'])
                                ? \Carbon\Carbon::parse($orderlog['created_at'])->format('Y-m-d H:i:s') : '';
                @endphp
                <tr>
                    <td class="border p-2">{{ $orderlog['action'] ??  $orderlog['activity'] }}</td>
                    <td class="border p-2">{{ $orderlog['triggered_user'] ?? $orderlog['user_name'] }}</td>
                    <td class="border p-2">{{ $orderlog['tenant'] }}</td>
                    <td class="border p-2">{{ $created_at }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>
