<div class="mx-auto px-4 py-6">
    <x-slot name="header">
		<div class="flex justify-between items-center">
            <h2 class="text-2xl font-bold text-gray-900">Order Details</h2>
            <a href="{{ url()->previous() }}" class="btn px-4 py-2 bg-blue-600 rounded hover:bg-blue-700 transition">← Go Back</a>
        </div>
    </x-slot>

    <div class="p-6 bg-white shadow rounded-b-xl">
        <form wire:submit.prevent="submit" class="space-y-6">
            @php
        	$isCancelDisabled = false;
            if ($order_details->carrier == 'superloop') {
                $isCancelDisabled = in_array($order_status, [
                    'Completed',
                    'Rejected',
                    'Cancelled',
                    'Closed',
                    'Terminated',
                	'Pending Activation'
                ]);
            } elseif ($order_details->carrier == 'aapt') {
                $isCancelDisabled = in_array($order_status, [
                    'Completed',
                    'Rejected',
                    'Cancelled',
                    'Closed',
                    'Terminated',
                    'Order Submitted',
                	'Pending Activation'
                ]);
            }
            @endphp

            <div class="flex items-center gap-3">

                <!-- Cancel Order Button -->
                <button type="button" class="btn red"
                    @click.prevent="$wire.cancelOrder('{{ $urlId }}')"
                    wire:loading.attr="disabled" wire:target="cancelOrder"
                    @if($isCancelDisabled) disabled @endif>
                    <span wire:loading.remove wire:target="cancelOrder">Cancel Order</span>
                    <span wire:loading wire:target="cancelOrder">Cancelling...</span>
                </button>

                <!-- Preferred Date -->
@php
    use Carbon\Carbon;

    $preferredDatePassed = !empty($preffered_order_submission_date) && Carbon::parse($preffered_order_submission_date)->isPast();
    $isCancelled = isset($order_status) && strtolower($order_status) === 'cancelled';

    $disablePreferredDate = $preferredDatePassed || $isCancelled;
@endphp

<div x-data="{ open: false, dueDate: '' }" class="relative">
    
    <button type="button" class="btn green" 
        @click="open = !open" 
        @if($disablePreferredDate) disabled @endif>
        <span x-show="!open">Set Preferred Date</span>
        <span x-show="open">Submit Date</span>
    </button>

    <div x-show="open" x-cloak class="absolute mt-2 bg-white p-3 rounded shadow z-50">
        
        <input type="datetime-local" 
            x-model="dueDate" 
            class="border px-2 py-1 rounded" 
            @if($disablePreferredDate) disabled @endif />

        <button type="button" class="btn primary mt-2"
            @click.prevent="$wire.updatePreferredDate('{{ $urlId }}', dueDate)"
            wire:loading.attr="disabled" 
            wire:target="updatePreferredDate"
            @if($disablePreferredDate) disabled @endif>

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

    @php    
        use App\Models\Appointment;

		$appointment = Appointment::on('mysql')
    		->where('order_id', $order_details->order_id)
    		->orderByDesc('updated_at')
    		->orderByDesc('id')
    		->first();
    @endphp

    {{-- Appointment Details --}}
    @if(!empty($appointment) && $appointment->appointment_id != '0')
        @php
            $startTime = !empty($appointment->start_time) 
                ? \Carbon\Carbon::parse($appointment->start_time)->format('Y-m-d H:i') 
                : '';

            $endTime = !empty($appointment->end_time) 
                ? \Carbon\Carbon::parse($appointment->end_time)->format('Y-m-d H:i') 
                : '';
        @endphp

        <div class="flex justify-center mt-6">
            <div x-data="{ open: false, confirmCancel: false }"
                class="bg-white shadow-lg rounded-lg p-6 w-full max-w-3xl text-center flex flex-col items-center">

                <h3 class="text-lg font-semibold mb-4">Appointment Details</h3>

                <p><strong>Status:</strong> {{ $appointment->superloop_appointment_status ?? '' }}</p>
                <p><strong>ID:</strong> {{ $appointment->appointment_id ?? '' }}</p>
                <p><strong>Start:</strong> {{ $startTime }}</p>
                <p><strong>End:</strong> {{ $endTime }}</p>
                <p><strong>Type:</strong> {{ $appointment->appointment_type ?? '' }}</p>

                @if(!empty($appointment->appointment_description))
                    <p>SL status - {{ $appointment->appointment_description }}</p>
                @endif
                
                @php
                    $isCompleted = strtolower(trim($order_details->order_status ?? '')) === 'completed';
                @endphp

                <div class="flex gap-3 mt-4 justify-center">

                    <!-- Reschedule Button -->
                    <button
                        @click="open = true"
                        @if($isCompleted) disabled @endif
                        class="px-4 py-2 bg-indigo-600 text-white rounded transition
                            {{ $isCompleted ? 'opacity-50 cursor-not-allowed' : 'hover:bg-indigo-700' }}">
                        Reschedule
                    </button>

                    <!-- Cancel Button -->
                    <button
                        @click="confirmCancel = true"
                        @if($isCompleted) disabled @endif
                        class="px-4 py-2 bg-red-600 text-white rounded transition
                            {{ $isCompleted ? 'opacity-50 cursor-not-allowed' : 'hover:bg-red-700' }}">
                        Cancel
                    </button>

                </div>

                {{-- Reschedule Modal --}}
                <div x-show="open" x-cloak
                    class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 z-50">
                    <div @click.away="open = false"
                        class="bg-white rounded-lg shadow-lg p-6 w-full max-w-3xl">

                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-bold">Reschedule Appointment</h3>
                            <button @click="open = false"
                                    class="text-2xl text-gray-700">&times;</button>
                        </div>

                        <livewire:superloop.manage-appointment
                            :orderId="$order_details->order_id ?? ''"
                            :appointmentId="$appointment->appointment_id ?? ''"
                            :orderDetails="$order_details"
                        />
                    </div>
                </div>

                {{-- Cancel Confirmation Modal --}}
                <div x-show="confirmCancel" x-cloak class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 z-50">
                    <div @click.away="confirmCancel = false" class="bg-white p-6 rounded-lg shadow-md max-w-md w-full text-center">
                        <h3 class="text-lg font-semibold mb-3">Confirm Cancellation</h3>
                        <p class="mb-4 text-gray-700">Are you sure you want to cancel this appointment?</p>
                        <div class="flex justify-center gap-3">
                            <button @click="confirmCancel = false" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">No</button>
                            <form method="POST" action="{{ route('deleteAppointment') }}">
                                @csrf
                                <input type="hidden" name="order_id" value="{{ $order_details->order_id ?? '' }}">
                                <input type="hidden" name="appointment_id" value="{{ $appointment->appointment_id ?? '' }}">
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
                        $created_at = !empty($orderlog->created_at)
                                    ? \Carbon\Carbon::parse($orderlog->created_at)->format('Y-m-d H:i:s') : '';
                    @endphp
                    <tr>
                        <td class="border p-2">{{ $orderlog->action ??  $orderlog->activity }}</td>
                        <td class="border p-2">{{ $orderlog->triggered_user ?? $orderlog->user_name }}</td>
                        <td class="border p-2">{{ $orderlog->tenant }}</td>
                        <td class="border p-2">{{ $created_at }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
