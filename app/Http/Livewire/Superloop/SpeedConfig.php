<?php

namespace App\Http\Livewire\Superloop;

use Livewire\Component;
use App\Models\NBNSpeeds;
use Filament\Notifications\Notification;

class SpeedConfig extends Component
{
    public $speeds;

    public $aaptEnabled = [];
    public $superloopEnabled = [];

    public function mount()
    {
    	if (!tenant() || tenant()->id !== 'admin2') {
        	abort(403, 'Unauthorized');
    	}
    
        $this->speeds = NBNSpeeds::on('mysql')->get();

        foreach ($this->speeds as $speed) {
            $this->aaptEnabled[$speed->id] = $speed->aapt;
            $this->superloopEnabled[$speed->id] = $speed->superloop;
        }
    }

    public function selectOnly($type, $speedId)
    {
        $this->aaptEnabled[$speedId] = false;
        $this->superloopEnabled[$speedId] = false;

        if ($type === 'aapt') {
            $this->aaptEnabled[$speedId] = true;
        } elseif ($type === 'superloop') {
            $this->superloopEnabled[$speedId] = true;
        }
    }
    public function saveChanges()
    {
        try {
            foreach ($this->speeds as $speed) {
                $speed->aapt = $this->aaptEnabled[$speed->id] ?? false;
                $speed->superloop = $this->superloopEnabled[$speed->id] ?? false;
                $speed->save();
            }

            Notification::make()
                ->title('Changes saved successfully!')
                ->success()
                ->persistent()
                ->send();
        } catch (\Exception $e) {
            Notification::make()
                ->title('Error saving changes: ' . $e->getMessage())
                ->danger()
                ->persistent()
                ->send();
        }
    }

    public function render()
    {
        return view('livewire.superloop.speed-config');
    }
}
