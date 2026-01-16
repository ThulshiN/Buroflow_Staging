<div>
    <form class="p-6" wire:submit.prevent="update">
        <div class="p-1">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <div class="mb-3">
                        <label class="block text-gray-400 text-sm font-semibold  mb-2" for="datapool_id">Data Pool ID</label>
                        <input type="text" wire:model="datapool_id" id="datapool_id" class="form-input rounded-md shadow-sm mt-1 block w-full border-gray-300 text-gray-405" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="block text-gray-400 text-sm font-semibold  mb-2" for="pool_name">Pool Name</label>
                        <input type="text" wire:model="pool_name" id="pool_name" class="form-input rounded-md shadow-sm mt-1 block w-full border-gray-300 text-gray-405" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="block text-gray-400 text-sm font-semibold mb-2" for="email1">Email #1</label>
                        <input type="text" wire:model="email_address_1" id="email_1" class="form-input rounded-md shadow-sm mt-1 block w-full border-gray-300 text-gray-405" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="block text-gray-400 text-sm font-semibold mb-2" for="email3">Email #3</label>
                        <input type="text" wire:model="email_address_3" id="email_3" class="form-input rounded-md shadow-sm mt-1 block w-full border-gray-300 text-gray-405" readonly>
                    </div>
                </div>
                <div>
                    <div class="mb-3">
                        <label class="block text-gray-400 text-sm font-semibold  mb-2" for="reseller_id">Reseller</label>
                        <input type="text" wire:model="reseller_name" id="reseller_id" class="form-input rounded-md shadow-sm mt-1 block w-full border-gray-300 text-gray-405" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="block text-gray-400 text-sm font-semibold  mb-2" for="datapool_type">Data Pool Type</label>
                        <input type="text" wire:model="rate_plan_name" id="rate_plan" class="form-input rounded-md shadow-sm mt-1 block w-full border-gray-300 text-gray-405" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="block text-gray-400 text-sm font-semibold mb-2" for="email2">Email #2</label>
                        <input type="text" wire:model="email_address_2" id="email_2" class="form-input rounded-md shadow-sm mt-1 block w-full border-gray-300 text-gray-405" readonly>
                    </div>
                </div>
            </div>
        </div>
        {{-- {{ $this->form }}
        <div class="flex justify-end py-6">
            <div class="mr-auto" wire:loading>
                Updating Data Pool Details. Please wait...
            </div>
            <x-ui.forms.btn-load label="Update" loadingLabel='Saving' id="update-button" disabled />
        </div> --}}
    </form>
</div>

{{-- Enable Update Button Only if Field is Updated : START--}}
<script>
    const updateButton = document.getElementById('update-button');
    const formInputs = document.querySelectorAll('input, select, textarea');

    formInputs.forEach(input => {
        input.addEventListener('input', () => {
            updateButton.disabled = false; // Enable the button when input changes
        });
    });
</script>
{{-- Enable Update Button Only if Field is Updated : END --}}
