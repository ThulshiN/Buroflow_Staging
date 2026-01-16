@php
$slots = $slots();
//dd($slots);
@endphp

<x-forms::field-wrapper :id="$getId()" :label-sr-only="$isLabelHidden()" :helper-text="$getHelperText()" :hint="$getHint()" :hint-icon="$getHintIcon()"
                        :required="$isRequired()" :state-path="$getStatePath()">
    <fieldset>
        @unless(empty($slots))
        <legend class="text-sm font-medium leading-4 text-gray-700">Select an Appointment Slot</legend>
        @endunless
        <div class="grid grid-cols-1 mt-4 gap-y-6 sm:grid-cols-5 sm:gap-x-4" x-data="{ slotId: '' }"
             x-init="$watch('slotId', value => console.log(value))">
@foreach ($slots as $index => $slot)
    <label
        x-data
        x-on:click="$wire.set('selectedSlot', {{ json_encode($slot) }}); slotId = '{{ $slot['slotId'] }}'"
        class="relative flex p-4 bg-white border border-gray-300 rounded-lg shadow-sm cursor-pointer focus:outline-none"
        :class="{
            'border-indigo-500 ring-2 ring-indigo-500': slotId == '{{ $slot['slotId'] }}',
            'border-gray-300': slotId != '{{ $slot['slotId'] }}'
        }"
    >
        <input
            type="radio"
            class="sr-only"
            x-model="slotId"
            value="{{ $slot['slotId'] }}"
        >

        <!-- Slot content here -->
        <span class="flex flex-1">
            <span class="flex flex-col">
                <span class="block text-sm font-medium text-gray-900">
                    Slot Type: <strong>{{ $slot['slotType'] }}</strong>
                </span>
                <span class="text-sm text-gray-500">
                    {{ \Carbon\Carbon::parse($slot['startTime'])->setTimezone($slot['timezoneOffset'])->format('D, d M Y h:i A') }}
                    to
                    {{ \Carbon\Carbon::parse($slot['endTime'])->setTimezone($slot['timezoneOffset'])->format('h:i A') }}
                    ({{ $slot['leadTime'] }})
                </span>
            </span>
        </span>

        <svg class="invisible w-5 h-5 text-indigo-600"
             xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"
             :class="{ 'invisible': slotId != '{{ $slot['slotId'] }}' }"
             fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd"
                  d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586
                  7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                  clip-rule="evenodd" />
        </svg>
        <span class="absolute border-2 rounded-lg pointer-events-none -inset-px" aria-hidden="true"
              :class="{
                  'border border-indigo-500 ring-2 ring-indigo-500': slotId == '{{ $slot['slotId'] }}',
                  'border-transparent border-2': slotId != '{{ $slot['slotId'] }}'
              }"></span>
    </label>
@endforeach

        </div>
    </fieldset>
</x-forms::field-wrapper>
