<?php

namespace App\Http\Livewire\Superloop;

use Livewire\Component;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;
use App\Models\Reseller;
use App\Models\NBNReseller;
use App\Models\NBNSpeeds;
use Filament\Notifications\Notification;
use App\Models\Tenant;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;

class ResellerConfig extends Component
{
    public $resellers;
    public $selectedReseller = '';
    public $speeds;

    public $resellerConfigured = false;
    public $isDefault = false;

    public $aaptSpeedIds = [];
    public $superloopSpeedIds = [];
    public $lastUpdatedBy = '';
    public $lastUpdatedAt = '';

    public $defaultSpeeds = [];

    public function mount()
    {
    	if (!tenant() || tenant()->id !== 'admin2') {
        	abort(403, 'Unauthorized');
    	}	
    
        $this->resellers = $this->fetchResellers();
        $this->speeds = NBNSpeeds::on('mysql')->get();
        $this->loadDefaultSpeeds();
    }

    protected function fetchResellers()
    {
        $currentTenant = tenant();

        // Admin tenant - show all resellers
        if ($currentTenant && $currentTenant->id === 'admin2') {

            $collection = collect();

            foreach (Tenant::all() as $ten) {

                if ($ten->id === 'admin2') {
                    continue;
                }

                Config::set('database.connections.tenant.database', 'tenant' . $ten->id);
                DB::purge('tenant');
                DB::reconnect('tenant');

                $res = Reseller::on('tenant')->find(1);

                if ($res) {
                    $collection->push((object) [
                        'reseller_id'   => $res->reseller_id,
                        'reseller_name' => $res->reseller_name,
                    ]);
                }
            }

            return $collection
                ->unique('reseller_name')
                ->sortBy('reseller_name')
                ->values();
        }

        $reseller = Reseller::find(1);

        return collect(
            $reseller ? [
                (object) [
                    'reseller_id'   => $reseller->reseller_id,
                    'reseller_name' => $reseller->reseller_name,
                ]
            ] : []
        );
    }

    public function updatedSelectedReseller($resellerId)
    {
        $this->loadResellerConfig($resellerId);
    }

    public function updatedIsDefault($value)
    {
        if ($value) {
            $this->resellerConfigured = false;
            $this->loadDefaultSpeeds();
        } else {
            $this->defaultSpeeds = [];
        }
    }

    public function updatedResellerConfigured($value)
    {
        if ($value) {
            $this->isDefault = false;
            $this->defaultSpeeds = [];
        }
    }

    public function loadDefaultSpeeds()
    {
        $this->defaultSpeeds = NBNSpeeds::on('mysql')->get();
    }

    public function loadResellerConfig($resellerId)
    {
        $this->aaptSpeedIds = [];
        $this->superloopSpeedIds = [];

        $config = NBNReseller::on('mysql')->where('reseller_id', $resellerId)->first();

        if ($config) {
            $this->selectedReseller = $resellerId;
            $this->resellerConfigured = (bool)$config->reseller_conf;
            $this->isDefault = (bool)$config->default;

            $this->aaptSpeedIds = is_array($config->aapt_speeds) ? $config->aapt_speeds : (array) json_decode($config->aapt_speeds ?? '[]', true);
            $this->superloopSpeedIds = is_array($config->superloop_speeds) ? $config->superloop_speeds : (array) json_decode($config->superloop_speeds ?? '[]', true);
            $this->lastUpdatedBy = $config->user ?? '';
    		$this->lastUpdatedAt = $config->updated_at ?? '';
        
            if ($this->isDefault) {
                $this->loadDefaultSpeeds();
            }
        } else {
            $this->selectedReseller = $resellerId;
            $this->resellerConfigured = false;
            $this->isDefault = true;
            $this->aaptSpeedIds = [];
            $this->superloopSpeedIds = [];
            $this->loadDefaultSpeeds();
        }
    }

    public function toggle($type, $speedId)
    {
        if ($type === 'aapt') {
            $this->superloopSpeedIds = array_values(array_diff($this->superloopSpeedIds, [$speedId]));

            if (in_array($speedId, $this->aaptSpeedIds)) {
                $this->aaptSpeedIds = array_values(array_diff($this->aaptSpeedIds, [$speedId]));
            } else {
                if (!in_array($speedId, $this->aaptSpeedIds)) {
                    $this->aaptSpeedIds[] = $speedId;
                }
            }
        } elseif ($type === 'superloop') {
            $this->aaptSpeedIds = array_values(array_diff($this->aaptSpeedIds, [$speedId]));

            if (in_array($speedId, $this->superloopSpeedIds)) {
                $this->superloopSpeedIds = array_values(array_diff($this->superloopSpeedIds, [$speedId]));
            } else {
                if (!in_array($speedId, $this->superloopSpeedIds)) {
                    $this->superloopSpeedIds[] = $speedId;
                }
            }
        }
    }


    public function selectOnly($type, $speedId)
    {
        $this->aaptSpeedIds = array_values(array_diff($this->aaptSpeedIds, [$speedId]));
        $this->superloopSpeedIds = array_values(array_diff($this->superloopSpeedIds, [$speedId]));

        if ($type === 'aapt') {
            $this->aaptSpeedIds[] = $speedId;
        } elseif ($type === 'superloop') {
            $this->superloopSpeedIds[] = $speedId;
        }
    }

    public function saveChanges()
    {
        try {
        	if($this->resellerConfigured === false && $this->isDefault === false){
            	Notification::make()
                	->title('Select a Reseller Configured or use the Default option to proceed.')
                	->danger()
                	->persistent()
                	->send();
            	return;
            }
			
			$allSpeeds = $this->speeds->pluck('id')->toArray();

			foreach ($allSpeeds as $speedId) {
				if (!in_array($speedId, $this->aaptSpeedIds) && !in_array($speedId, $this->superloopSpeedIds)) {
					Notification::make()
						->title('Please select at least one carrier for each speed before saving.')
						->danger()
						->persistent()
						->send();
					return;
				}
			}

        	if ($this->resellerConfigured && empty($this->aaptSpeedIds) && empty($this->superloopSpeedIds)) {
            	Notification::make()
                	->title('Please select at least one speed before saving.')
                	->danger()
                	->persistent()
                	->send();
            	return;
        	}
            if (empty($this->selectedReseller)) {
                Notification::make()
					->title('Please select a reseller')
					->danger()
					->send();
                return;
            }

            $existReseller = NBNReseller::on('mysql')->where('reseller_id', $this->selectedReseller)->first();

            // if ($this->isDefault) {
            //     NBNReseller::on('mysql')->where('default', true)->update(['default' => false]);
            // }

            $resellerName = Reseller::where('reseller_id', $this->selectedReseller)->value('reseller_name') ?? 'Unknown';
            $userId = auth()->id();
            $userName = auth()->user() ? auth()->user()->name : null;

            if (!$existReseller) {
                $config = new NBNReseller();
                $config->setConnection('mysql');

                $config->reseller_id = $this->selectedReseller;
                $config->name = $resellerName;
                $config->aapt_speeds = array_values($this->aaptSpeedIds);
                $config->superloop_speeds = array_values($this->superloopSpeedIds);
                $config->reseller_conf = $this->resellerConfigured;
                $config->default = $this->isDefault;
                $config->old_aapt_speeds = null;
                $config->old_superloop_speeds = null;
                $config->user = $userName;
                $config->save();
            } else {
                $oldAapt = $existReseller->aapt_speeds;
                $oldSuperloop = $existReseller->superloop_speeds;

                $existReseller->update([
                    'old_aapt_speeds' => $oldAapt,
                    'old_superloop_speeds' => $oldSuperloop,
                    'aapt_speeds' => array_values($this->aaptSpeedIds),
                    'superloop_speeds' => array_values($this->superloopSpeedIds),
                    'reseller_conf' => $this->resellerConfigured,
                    'default' => $this->isDefault,
                    'user' => $userName,
                ]);
            }

            Notification::make()
                ->title('Configuration saved successfully')
                ->success()
                ->persistent()
                ->send();
        } catch (\Exception $e) {
            Notification::make()
                ->title('Error saving: ' . $e->getMessage())
                ->danger()
                ->persistent()
                ->send();
        }
    }

    public function reqLogs()
    {
        try{
            $user = Auth::user()->name;
            $userEmail = Auth::user()->email;
            $resellerName = Reseller::where('reseller_id', $this->selectedReseller)->value('reseller_name');
            $toEmail = ['thulshi.karunawansha@bitzify.com','waranga.perera@bitzify.com'];
            $subject = 'Requesting Reseller Configuration Logs';
            // Email message
            $message = "
            Hi Team,

            Requesting Logs for Last Update

            Reseller: {$resellerName}
            Last Updated By: {$this->lastUpdatedBy}
            Last Updated At: {$this->lastUpdatedAt}

            Please provide the logs for this update.

            Best regards,
            {$user}
            {$userEmail}
            ";

            Mail::raw($message, function ($mail) use ($toEmail, $subject) {
                $mail->to($toEmail)
                        ->subject($subject);
            });

            Notification::make()
                    ->title('Request Logs email sent!')
                    ->success()
                    ->persistent()
                    ->send();
        } catch (\Exception $e) {
            Notification::make()
                ->title('Error sending email request.')
                ->danger()
                ->persistent()
                ->send();
        }        

    }

    public function render()
    {
        return view('livewire.superloop.reseller-config');
    }
}
