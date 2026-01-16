<x-app-layout>

    {{-- {{ $cleanText }} --}}
    @if ($reidrect_to_zoho)
        <script>
            //  window.location.href = "https://accounts.zoho.com.au/oauth/v2/auth?scope=Qntrl.job.READ,Qntrl.job.CREATE,Qntrl.job.UPDATE,Qntrl.job.DELETE,Qntrl.layout.READ,Qntrl.customfield.READ,Qntrl.customfield.CREATE,Qntrl.customfield.UPDATE,Qntrl.customfield.DELETE,Qntrl.blueprint.READ,Qntrl.stage.READ,Qntrl.stage.CREATE,Qntrl.stage.UPDATE,Qntrl.customview.READ,Qntrl.customfield.READ,Qntrl.customfunction.READ,Qntrl.customfunction.CREATE,Qntrl.customfunction.UPDATE,Qntrl.customfunction.DELETE,Qntrl.reports.READ,Qntrl.attachment.READ,Qntrl.attachment.CREATE,Orchestly.job.ALL,Orchestly.org.ALL,Orchestly.transition.ALL,Orchestly.jobcomment.ALL,Orchestly.customfield.ALL,Orchestly.layout.ALL,Orchestly.stage.ALL,Orchestly.attachment.ALL,Orchestly.blueprint.ALL,Orchestly.customview.ALL,Orchestly.customfunction.ALL,Orchestly.reports.ALL,Orchestly.table.ALL,Orchestly.connector.ALL,Qntrl.Card.Update,Qntrl.Card.All&client_id=1000.JB2S1HJEKEYZU63K857VSJJXHOHIGT&response_type=code&access_type=offline&redirect_uri=http://admin.localhost:8000/simcard-qntrl/handleCallback";
        </script>
    @endif

    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Create Order') }}
        </h2>
    </x-slot>

    <div class="mx-auto">
        <div class="bg-white shadow-xl rounded-xl">
            <livewire:mobileplans.assign :return_from="$return_from"/>
        </div>
    </div>

</x-app-layout>
