<div class="p-4">
    <div class="w-full max-w-md">
        <label for="selectedReseller" class="block text-sm font-medium text-gray-700 mb-1">
            Select Reseller
        </label>
        <select 
            id="selectedReseller"
            wire:model="selectedReseller"
            class="block w-full border-gray-300 rounded-md shadow-sm focus:border-primary-500 focus:ring-primary-500 text-sm"
        >
            <option value="">-- Select --</option>
            @foreach ($resellers as $reseller)
                @php
                    $resellerId = is_array($reseller) ? $reseller['reseller_id'] : $reseller->reseller_id;
                    $resellerName = is_array($reseller) ? $reseller['reseller_name'] : $reseller->reseller_name;
                @endphp
                <option value="{{ $resellerId }}">{{ $resellerName }}</option>
            @endforeach
        </select>
    </div>

    @if ($selectedReseller)
        <div class="my-2 flex items-center space-x-6">
            <label class="inline-flex items-center">
                <input type="checkbox" wire:model="resellerConfigured">
                <span class="ml-2">Reseller Configured</span>
            </label>
            <label class="inline-flex items-center">
                <input type="checkbox" wire:model="isDefault">
                <span class="ml-2">Default</span>
            </label>
        </div>

        {{-- Reseller Config Table --}}
        @if ($resellerConfigured)
            <table class="table-auto w-full mt-4 border border-collapse border-gray-300">
                <thead>
                    <tr class="bg-gray-100">
                        <th class="border px-4 py-2">Speed</th>
                        <th class="border px-4 py-2">AAPT</th>
                        <th class="border px-4 py-2">Superloop</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($speeds as $speed)
                        <tr wire:key="speed-row-{{ $speed->id }}">
                            <td class="border px-4 py-2">{{ $speed->speed }}</td>
                            <td class="border px-4 py-2 text-center">
                                <!-- we call selectOnly which removes from both and adds to AAPT -->
                                <input type="checkbox"
                                       wire:click.prevent="selectOnly('aapt', {{ $speed->id }})"
                                       @checked(in_array($speed->id, $aaptSpeedIds))>
                            </td>
                            <td class="border px-4 py-2 text-center">
                                <input type="checkbox"
                                       wire:click.prevent="selectOnly('superloop', {{ $speed->id }})"
                                       @checked(in_array($speed->id, $superloopSpeedIds))>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        {{-- Default Speeds Table --}}
        @if ($isDefault)
            <h3 class="mt-6 mb-2 font-bold text-lg">Default Speeds</h3>
            <table class="table-auto w-full border border-collapse border-gray-300">
                <thead>
                    <tr class="bg-gray-100">
                        <th class="border px-4 py-2">Speed</th>
                        <th class="border px-4 py-2">AAPT</th>
                        <th class="border px-4 py-2">Superloop</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($defaultSpeeds as $speed)
                        <tr>
                            <td class="border px-4 py-2">{{ $speed->speed }}</td>
                            <td class="border px-4 py-2 text-center">
                                <input type="checkbox" disabled @checked($speed->aapt)>
                            </td>
                            <td class="border px-4 py-2 text-center">
                                <input type="checkbox" disabled @checked($speed->superloop)>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        @if (!empty($lastUpdatedBy) && !empty($lastUpdatedAt))
            <div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-800 p-4 rounded mt-4 mx-6">
                <strong>Important Notice:</strong>
                This configuration was last updated by {{ $lastUpdatedBy }} on {{ $lastUpdatedAt }}.
            </div>

            <div class="flex gap-4 mt-6 mx-6">
                <!-- Show Request Logs button only if updated -->
                <x-filament::button
                    type="button"
                    color="secondary"
                    wire:click="reqLogs"
                >
                    Request Logs
                </x-filament::button>
            </div>
        @endif

        <div class="flex gap-4 mt-6 mx-6">
            <!-- Save Configuration is always visible -->
            <x-filament::button
                type="button"
                color="primary"
                wire:click="saveChanges"
            >
                Save Configuration
            </x-filament::button>
        </div>
    @endif
</div>
