<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="text-2xl font-bold text-gray-900">
                Last 3 Months of Service Authentications
            </h2>

            <a href="{{ url()->previous() }}"
               class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                ← Go Back
            </a>
        </div>
    </x-slot>

    <div class="mx-auto px-4 py-6">
        @if($authRecords->isEmpty())
            <p class="text-gray-600">
                No authentication records found for this user.
            </p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white rounded shadow-md">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-4 py-2 text-left">Username</th>
                            <th class="px-4 py-2 text-left">Reply</th>
                            <th class="px-4 py-2 text-left">Date</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($authRecords as $record)
                            <tr class="border-t">
                                <td class="px-4 py-2">
                                    {{ $record->user }}
                                </td>

                                <td class="px-4 py-2">
                                    {{ $record->reply ?? '-' }}
                                </td>

                                <td class="px-4 py-2">
                                    {{ $record->date }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="mt-6">
                {{ $authRecords->links() }}
            </div>
        @endif
    </div>
</x-app-layout>