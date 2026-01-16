<div>
    <!-- Assuming you're using TailwindCSS -->
    <div x-data="{ open: false }" @open-record-modal.window="if ($event.detail.id === {{ $recordId }}) open = true">
        <div x-show="open" @click.away="open = false" class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity">
            <!-- Modal content here -->
            <div class="bg-white p-4">
                <h2 class="text-xl font-bold">Record Details</h2>
                <p>Name: {{ $record->name }}</p>
                <!-- Add more details as needed -->
                <button @click="open = false">Close</button>
            </div>
        </div>
    </div>
</div>
