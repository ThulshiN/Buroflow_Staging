@php
$infrastructureId = $this->data['infrastructureId'];
$serviceType = $this->data['service_type'];
$infrastructure = data_get($this->sq->raw, "infrastructures.{$infrastructureId}");
$ports = data_get($infrastructure, 'ntdPorts.*') ?? [];
$idLabel = data_get($infrastructure, 'infrastructureId');
$locStatus = "(" . data_get($this->sq->raw, "status") . ")" ?? '';
$status = data_get($infrastructure, 'serviceStatus') ?? '';
$upstream = data_get($infrastructure, 'upstream');
$downstream = data_get($infrastructure, 'downstream');
$providerName = data_get($infrastructure, 'referencedData.serviceProviderName');
$allPortsFree = collect($ports)->every(fn($port) => $port['status'] === 'Free');
$atLeastOneUsed = collect($ports)->contains(fn($port) => $port['status'] === 'Used');
@endphp

<x-forms::field-wrapper :id="$getId()" :label-sr-only="$isLabelHidden()" :helper-text="$getHelperText()" :hint="$getHint()" :hint-icon="$getHintIcon()" :required="$isRequired()" :state-path="$getStatePath()">
    <fieldset>
        @unless(empty($ports))
            <legend class="text-sm font-medium leading-4 text-gray-700">Select a Port</legend>
        @endunless
        <div class="grid grid-cols-1 mt-4 gap-y-6 sm:grid-cols-4 sm:gap-x-4" x-data="{ portId: '' }" x-init="$watch('portId', value => console.log(value))">
            @forelse (collect($ports)->sortBy('portId') as $index => $port)
                @php
				    $portProvider = data_get($port, 'referencedData.serviceProviderName');
				    $isSuperloop  = $portProvider === 'Superloop (Australia) Pty Ltd';

				    // Default: disable if not Used
				    $disablePort = $port['status'] !== 'Used';

				    // // Block Superloop → Superloop transfers (IPOE only)
				    // if ($serviceType === 'IPOE' && $isSuperloop) {
				    //     $disablePort = true;
				    // }
				@endphp


                <label class="relative flex p-4 bg-white border border-gray-300 rounded-lg shadow-sm cursor-pointer focus:outline-none"
                       :class="{
                           'border-indigo-500 ring-2 ring-indigo-500': portId == {{ $port['portId'] }},
                           'border-gray-300': portId != {{ $port['portId'] }}
                       }">
                    <input  name="data.portId"
                            wire:model.defer="data.portId"
                            id="{{ $getId() }}-{{ $port['portId'] }}" type="radio" value="{{ $port['portId'] }}"
                            class="sr-only"
                            aria-labelledby="portId-{{ $port['portId'] }}-label"
                            aria-describedby="portId-{{ $port['portId'] }}-type portId-{{ $port['portId'] }}-service-provider portId-{{ $port['portId'] }}-status"
                            x-model="portId"
                            @if ($disablePort) disabled @endif>

                    <span class="flex flex-1">
                        <span class="flex flex-col">
                            <span id="portId-{{ $port['portId'] }}-label" class="block text-sm font-medium text-gray-900">
                                Port ID: <strong>{{ $port['portId'] }}</strong> <br>
                                Port Name: <strong>{{ $port['portName'] }}</strong>
                                <span id="portId-{{ $port['portId'] }}-type" class="text-sm text-gray-500">
                                    ({{ $port['uniType'] }})
                                </span>
                            </span>

                            @if ($port['status'] === 'Used')
                                <span id="portId-{{ $port['portId'] }}-service-provider" class="text-gray-500">
                                    Service Provider: <strong>{{ $portProvider }}</strong>
                                </span>
                            @endif

                            <span id="portId-{{ $port['portId'] }}-status"
                                  class="text-sm font-semibold {{ $port['status'] == 'Free' ? 'text-green-600' : 'text-red-600' }}">
                                  Status: <strong>{{ $port['status'] }}</strong>
                            </span>                            
							@php
    							    $chargeApplies = false;
                                    $amount = 0;
                                    if(isset($port['subsequentInstallationCharge']) && $port['subsequentInstallationCharge']['applies']) {
                                        $fee = $port['subsequentInstallationCharge']['fees']['tc4'][0]['oneTimeCharge'] ?? null;
                                        if($fee && floatval($fee['amount']) > 0) {
                                            $chargeApplies = true;
                                            $amount = $fee['amount'];
                                        }
                                    }
                                @endphp
								<span>New Installation Charge:<strong class="{{ $chargeApplies ? 'text-green-600' : 'text-red-600' }}">{{ $chargeApplies ? 'Yes' : 'No' }}</strong></span>
                            @if (data_get($port, 'referencedData.serviceProviderId') == '')
                                <span class="block text-sm font-medium text-red-600">
                                    Warning: Free or empty ports are not supported for NBN transfers. Select another port or raise a provisioning ticket.
                                </span>
                            @endif

                        </span>
                    </span>

                    <!-- Heroicon: check-circle -->
                    <svg class="invisible w-5 h-5 text-indigo-600" xmlns="http://www.w3.org/2000/svg"
                         viewBox="0 0 20 20" :class="{ 'invisible': portId != {{ $port['portId'] }} }"
                         fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd"
                              d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                              clip-rule="evenodd" />
                    </svg>

                    <span class="absolute border-2 rounded-lg pointer-events-none -inset-px" aria-hidden="true"
                          :class="{
                              'border border-indigo-500 ring-2 ring-indigo-500': portId == {{ $port['portId'] }},
                              'border-transparent border-2': portId != {{ $port['portId'] }}
                          }"></span>
                </label>

            @empty
                <div class="relative p-4 bg-white border border-gray-300 rounded-lg shadow-sm cursor-pointer focus:outline-none">
                    @if (Str::startsWith($idLabel, 'CPI'))
                        @if ($status == '' || $status == 'Line Not In Use')
                            <span class="block text-sm font-medium text-red-600">
                                <strong>Not Available</strong><br />Select another copper pair or raise a provisioning ticket.
                            </span>
                        @endif
                        <strong>{{ $idLabel }}</strong> {{$locStatus}}<br>
                        <strong>Status:</strong> {{ $status }} <span class="text-gray-400">{{ "($providerName)" ?? '' }}</span><br>
                        <strong>Upstream:</strong> {{ $upstream['lowerRate'] }} - {{ $upstream['upperRate'] }}<br>
                        <strong>Downstream:</strong> {{ $downstream['lowerRate'] }} - {{ $downstream['upperRate'] }}<br>
                        <strong>Coexistence:</strong> {{ data_get($infrastructure, 'networkCoexistence') }}<br><br>
                    @endif

                    No ports on infrastructure

                    @if ($infrastructureId == null)
                        <span class="block text-sm font-medium text-red-600">
                            <strong><em>If Infrastructure Id is not available,</em><br />raise a provisioning ticket.</strong>
                        </span>
                    @endif
                </div>
            @endforelse
        </div>
    </fieldset>
</x-forms::field-wrapper>
