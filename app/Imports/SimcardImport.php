<?php

namespace App\Imports;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use App\Models\SimCard;
use Maatwebsite\Excel\Concerns\Importable;
use Filament\Notifications\Notification;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use App\Models\User;
use Illuminate\Support\Str;
use App\Models\Tenant;
use App\Models\Reseller;
class SimcardImport implements ToModel,WithHeadingRow, WithBatchInserts
{
    use Importable;

    private $batch_number;
    private $carrier_id;
    private $reseller_id;
    private $tenant_id;

    public function __construct($batch_number,$reseller_id,$carrier_id,$tenant_id)
    {
        $this->batch_number = $batch_number;
        $this->carrier_id = $carrier_id;
        $this->reseller_id = $reseller_id;
        $this->tenant_id = $tenant_id;
    }

    public function model(array $row)
    {
        if(strlen($row['sim_card_code']) === 13){
        
        	 $existingSimCard = SimCard::where('sim_card_code', $row['sim_card_code'])->first();

        	if ($existingSimCard) {
            	// Skip this record if it already exists
            	return null;
        	}
        
            list($array1, $array2) = $this->splitString($row['sim_card_code']);
            $last_digit = $this->generateLuhnCheckDigit($array1[0]);
            if ($array2[0] == $last_digit) {
                if($this->tenant_id=='admin2')
                {
                    return new SimCard([
                        'puk_code' => rand(100000, 999999),
                        'sim_card_code' => $row['sim_card_code'],
                        'batch_number' => $this->batch_number,
                        'mobile_number' => 'NA',
                        'status' => 'Available',
                        'shipvia_id' => $this->carrier_id,
                        'company_id' => 1,
                        'reseller_id' => $this->reseller_id,
                        'tenant_id' => $this->tenant_id,
                    ]);
                    
                }else{
                    return new SimCard([
                        'puk_code' => rand(100000, 999999),
                        'sim_card_code' => $row['sim_card_code'],
                        'batch_number' => $this->batch_number,
                        'mobile_number' => 'NA',
                        'status' => 'Available',
                        'shipvia_id' => $this->carrier_id,
                        'company_id' => 1,
                        'reseller_id' => 1,
                        'tenant_id' => $this->tenant_id,
                    ]);
                }
            }
            else{
                Notification::make()
                    ->title('Please check your sim card list is valid.')
                    ->danger()
                    ->persistent()
                    ->send();
            }
                
            //tenancy()->end();
        }
       
    }

    public function batchSize(): int
    {
        return 1000;
    }

    private function generateLuhnCheckDigit($sim_number)
    {
        $sim_number = strrev($sim_number);
        $sum = 0;

        for ($i = 0, $length = strlen($sim_number); $i < $length; $i++) {
            $digit = (int)$sim_number[$i];
            if ($i % 2 === 0) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }
            $sum += $digit;
        }

        $checkDigit = (10 - ($sum % 10)) % 10;

        return $checkDigit;
    }

	public function splitString($inputString) {
        // Ensure the input string is 14 characters long
        if (strlen($inputString) !== 13) {
            throw new \InvalidArgumentException('Input string must be exactly 14 characters long.');
        }

        // Extract the first 13 characters
        $firstPart = substr($inputString, 0, 12);

        // Extract the last character
        $lastPart = substr($inputString, -1);

        // Store them in arrays
        $array1 = [$firstPart];
        $array2 = [$lastPart];

        return [$array1, $array2];
    }
}
