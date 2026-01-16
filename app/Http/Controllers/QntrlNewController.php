<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Reseller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;

class QntrlNewController extends Controller
{
    public function index()
    {
        $reseller = Reseller::find(1);
        $tenant = tenant();
        
        $token = ZohoOauth::on('mysql')->latest()->first();
        $accessToken = $token->access_token;
        // "Zoho-oauthtoken 1000.27cb28ac001d4f1b610f06c414fc5d5a.8fa8f34f61e4c2cc9c466e8aaccba395"

        $cards = [];
        $response = Http::withToken( $accessToken )
            ->get('https://orchestly.zoho.com/blueprint/api/buroserv/job', [
                'layout_id' => '31914000001903207',
                'sort_by' => 'modified_date',
                'sort_order' => 'descending'
            ]);

        if ($response->successful()) {

            $return_cards = json_decode($response, true);

            if ($tenant->id == 'admin2') {
                $cards = $return_cards['job_list'];
            } else {
                foreach ($return_cards['job_list'] as $card) {
                    if ($card['fields']['customfield_shorttext46'] == $reseller->reseller_id) {
                        $cards[] = $card;
                    }
                }
            }

        }
        
        // dd($cards);
        return view('api.qntrlnew.index', ['cards' => $cards]);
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

        // dd($response->json());
        return view('api.qntrlnew.show', ['card' => $card]);
    }


}
