<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Reseller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use App\Models\Radacct;


class QntrlNewControllerTest extends Controller
{
    public function index() 
    {
        $reseller = Reseller::find(1);
        $tenant = tenant();

        $token = ZohoOauth::on('mysql')->latest()->first();
        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

        $cards = [];

        $layoutIds = ['31914000001903207', '31914000008967923', '31914000009020091'];

        foreach ($layoutIds as $layoutId) {
            $response = Http::withHeaders([
                'Authorization' => $accessToken
            ])->get('https://orchestly.zoho.com/blueprint/api/buroserv/job', [
                'layout_id' => $layoutId,
                'sort_by' => 'modified_date',
                'sort_order' => 'descending'
            ]);

            if ($response->successful()) {
                $return_cards = $response->json();

                if ($tenant->id == 'admin2') {
                    $cards = array_merge($cards, $return_cards['job_list']);
                } else {
                    foreach ($return_cards['job_list'] as $card) {
                        if (
                            isset($card['fields']['customfield_shorttext46']) &&
                            $card['fields']['customfield_shorttext46'] == $reseller->reseller_id
                        ) {
                            $cards[] = $card;
                        }
                    }
                }
            } else {
                \Log::error("Zoho API request failed for layout_id {$layoutId}", [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
            }
        }
        return view('api.qntrlnewtest.index', ['cards' => $cards]);
    }

    public function orderDetails($orderId)
    {
        $token = ZohoOauth::on('mysql')->latest()->first();
        $accessToken = $token->access_token;
        // "Zoho-oauthtoken 1000.27cb28ac001d4f1b610f06c414fc5d5a.8fa8f34f61e4c2cc9c466e8aaccba395"

        if ($orderId) {
            $response = Http::withToken( $accessToken )
            ->get('https://orchestly.zoho.com/blueprint/api/buroserv/job/'.$orderId);

            if ($response->successful()) {
                $card = json_decode($response, true);
                $card = $card['job_details'];
            }
        }
		$liveStatus = $this->checkStatusPPPOE($card['customfield_shorttext47']);
        // dd($response->json());
        return view('api.qntrlnewtest.show', ['card' => $card,'liveStatus' => $liveStatus ?? null]);
    }


	function checkStatusPPPOE($username){
    // Filter rows where Username matches $username
		$online = Radacct::where('username', $username)
                     ->whereNull('acctstoptime')
                     ->exists();

    	return $online ? 'ONLINE' : 'OFFLINE';
	}


}
