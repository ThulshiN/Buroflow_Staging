<div>
    <form class="p-6" wire:submit.prevent="submit" method="POST" enctype="multipart/form-data" wire:loading.attr="disabled">
        
        {{ $this->form }}
    </form>
    <div class="px-5 py-4">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            Connect Outstanding and FTTP upgrade orders are not supported in Buroflow, so please create a Zoho ticket.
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