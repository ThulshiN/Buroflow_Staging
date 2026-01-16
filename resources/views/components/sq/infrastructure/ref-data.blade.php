@props(["item" => null])

<div class="pb-3 text-gray-700">
    <strong class="underline">Reference Data</strong><br>
    @isset($item['referencedData'])
        <strong>ProductInstanceId</strong> {{$item['referencedData']['productInstanceId']}}<br>
        <strong>ServiceProvider</strong> {{$item['referencedData']['serviceProviderName']}} ({{$item['referencedData']['serviceProviderId']}})<br>
    @endisset

    {{-- Check new installation charge --}}
    @php
        $chargeApplies = false;
        $amount = 0;
        if(isset($item['subsequentInstallationCharge']) && $item['subsequentInstallationCharge']['applies']) {
            $fee = $item['subsequentInstallationCharge']['fees']['tc4'][0]['oneTimeCharge'] ?? null;
            if($fee && floatval($fee['amount']) > 0) {
                $chargeApplies = true;
                $amount = $fee['amount'];
            }
        }
    @endphp

    <strong>New Installation Charge:</strong> {{ $chargeApplies ? 'Yes ' : 'No' }}<br>
</div>
