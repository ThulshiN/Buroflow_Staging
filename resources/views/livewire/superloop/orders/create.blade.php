<div>
    <form class="p-6" wire:submit.prevent="submit" method="POST" enctype="multipart/form-data" wire:loading.attr="disabled">
        
        {{ $this->form }}
    </form>
    <div class="px-5 py-4">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            New Orders are currently only supported for service classes 3 (FTTP) & 13 (FTTN).
        </h2>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    window.addEventListener('disable-button', function () {
        const submitButton = document.getElementById('submitButton');
        if (submitButton) {
            submitButton.disabled = true;
            console.log('Button has been disabled'); // Log the disabled state
        }
    });
});
</script>