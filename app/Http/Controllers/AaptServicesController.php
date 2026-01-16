<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Log;

class AaptServicesController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        
        return view('api.aapt.index');
    }

    public function handleFirstApiCall(Request $request) {
        if ($request->has('serviceID')) {
            $serviceID = $request->input('serviceID');
            $response = Http::post('https://apihub.buroserv.net.au/api/product/b_aapt/aaptEnquireService_prod', [ 
                'NWBserviceID' => $serviceID, 
            ]);

           // Check if the response was successful and doesn't contain an error message
            if ($response->successful() && !isset($response->json()['faultstring'])) {
                $enquiries = $response->json();
                $standardServiceID = $enquiries['serviceOrderDetails'][1]['serviceOrderID'];
                $nbnLocationID = $enquiries['serviceDetails']['nationalWholesaleBroadbandService']['nbnLocationID'] ?? null;

                if ($nbnLocationID) {
                    //Additional API call to get technologyType
                    $secondResponse = Http::timeout(45)->post('https://apihub.buroserv.net.au/api/product/superloop/sq/qualification/request-results', [
                        "password" => "!Froot6Loops",
                        "sourceType" => "nbn",
                        "locationId" => $nbnLocationID
                    ]);

                    if ($secondResponse->successful()) {
                        $data = $secondResponse->json();
                        $technologyType = $data['data']['technologyType'] ?? null;
    
                        if ($technologyType) {
                            $enquiries += ['technologyType' => $technologyType];
                        }
                    }
                }

                $serviceStatus = $this->currentState($standardServiceID, $technologyType);
                $enquiries += ['conversationID' => $serviceStatus];

                return view('api.aapt.enquire', ['enquiries' => $enquiries]);

            } 
            // elseif (isset($response->json()['faultstring'])) {
            //     // API returned an error. Use its message to inform the user.
            //     return redirect()->back()->with('error', $response->json()['detail']['Error']['message']);
            // } 
            else {
                // For any other kind of response or failure.
                return redirect()->route('reset')->withErrors(['msg' => 'Invalid Service ID or an unknown error occurred.']);
            }
        }
        
    }

    public function currentState($standardServiceID, $technologyType) {
        // Determine the AAPT port reset end point based on technology type.
        $endpoint = $technologyType;
        switch ($endpoint) {
            case 'FTTC':
                $endpoint = 'aaptncdUNIDStatus_prod';
                break;
            case 'FTTB':
                $endpoint = 'aaptlineState_prod';
                break;
            case 'FTTN':
                $endpoint = 'aaptlineState_prod';
                break;
            case 'NFAS':
                $endpoint = 'aaptuniDStatus_prod';
                break;
            case 'FTTP':
                $endpoint = 'aaptuniDStatus_prod';
                break;
            case 'HFC':
                $endpoint = 'aaptntdStatus_prod';
                break; 
            default:
                $endpoint = 'aaptntdStatus_prod';
                break;
        }

        $serviceState = Http::post('https://apihub.buroserv.net.au/api/product/b_aapt/'.$endpoint, [ 
            'serviceOrderID' => $standardServiceID, 
        ]);
        
        if ($serviceState->successful()) {
            
            $stateResponse = $serviceState->json();
            $conversationID = $stateResponse['nbnDiagnosticTestDetail']['conversationId'];
            
            return $conversationID;
        }

    }

    public function handleSecondApiCall(Request $request) {
        if ($request->has('serviceOrderID', 'technologyType')) {
            
            $serviceOrderID = $request->input('serviceOrderID');
            $technologyType = $request->input('technologyType');
            
            // Determine the AAPT port reset end point based on technology type.
            $endpoint = $technologyType;
            switch ($endpoint) {
                case 'FTTC':
                    $endpoint = 'aaptncdPortReset_prod';
                    break;
                case 'FTTB':
                    $endpoint = 'aaptportReset_prod';
                    break;
                case 'FTTN':
                    $endpoint = 'aaptportReset_prod';
                    break;
                case 'NFAS':
                    $endpoint = 'aaptportReset_prod';
                    break;
                case 'FTTP':
                    $endpoint = 'aaptportReset_prod';
                    break;
                case 'HCF':
                    $endpoint = 'aaptntdReset_prod';
                default:
                    $endpoint = 'aaptportReset_prod';
                    break;
            }

            $response = Http::post('https://apihub.buroserv.net.au/api/product/b_aapt/'.$endpoint, [ 
                'serviceOrderID' => $serviceOrderID, 
            ]);
    
            $portReset = [];
            if ($response->successful()) {
                $portReset = $response->json();
                $portReset += ['service' => 'Port Reset'];
            }
    
            return view('api.aapt.portreset', ['portReset' => $portReset]);
        }
    
        return redirect()->back()->with('error', 'Invalid Service Order ID');
    }

    public function handleDeviceReset(Request $request) {
        if ($request->has('serviceOrderID', 'technologyType')) {
            
            $serviceOrderID = $request->input('serviceOrderID');
            $technologyType = $request->input('technologyType');

            $deviceEndpoint = ($technologyType == 'FTTC') ? 'aaptncdReset_prod.php' : 'aaptntdReset_prod.php'; // FTTC or HFC


            $response = Http::post('https://apihub.buroserv.net.au/api/product/b_aapt/'.$deviceEndpoint, [ 
                'serviceOrderID' => $serviceOrderID, 
            ]);
    
            $portReset = [];
            if ($response->successful()) {
                $portReset = $response->json();
                $portReset += ['service' => 'Device Reset'];
            }
    
            return view('api.aapt.portreset', ['portReset' => $portReset]);
        }
    
        return redirect()->back()->with('error', 'Invalid Service Order ID');
    }

    public function pollLastEndpoint(Request $request) {
        Log::info('Request received: ', $request->all());
        $conversationID = $request->input('conversationID');
        // Log the conversationID for debugging
        Log::info('Received conversationID: ', ['conversationID' => $conversationID]);
        
        if ($request->has('conversationID')) {
           
            $retrievalResponse = Http::post('https://apihub.buroserv.net.au/api/product/b_aapt/aaptretrieveResponse_prod.php', ['conversationId' => $conversationID]);
    
            return $retrievalResponse->json();
        }
    
        return response()->json(['error' => 'Invalid Conversation ID'], 400);
    }

}
