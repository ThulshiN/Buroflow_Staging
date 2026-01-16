<div class="p-4">
    <h2 class="text-xl font-semibold mb-4">Default Carrier Preference</h2>

    <table class="table-auto w-full border">
        <thead>
            <tr>
                <th class="border px-4 py-2">Speed</th>
                <th class="border px-4 py-2">AAPT</th>
                <th class="border px-4 py-2">Superloop</th>
            </tr>
        </thead>
        <tbody>
            @foreach($speeds as $speed)
            <tr>
                <td class="border px-4 py-2">{{ $speed->speed }}</td>

                {{-- AAPT --}}
                <td class="border px-4 py-2 text-center">
                    <input type="checkbox"
                        wire:click="selectOnly('aapt', {{ $speed->id }})"
                        @checked($aaptEnabled[$speed->id] ?? false)>
                </td>

                {{-- Superloop --}}
                <td class="border px-4 py-2 text-center">
                    <input type="checkbox"
                        wire:click="selectOnly('superloop', {{ $speed->id }})"
                        @checked($superloopEnabled[$speed->id] ?? false)>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

<x-filament::button
            type="button"
            color="primary"
            wire:click="saveChanges"
        >
        Save Configuration
        </x-filament::button>
</div>
