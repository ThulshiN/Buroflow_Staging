<?php

namespace App\Console\Commands;

use App\Models\OrderDetails;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Firebase\JWT\JWT;
use Carbon\CarbonImmutable;
use GuzzleHttp\Client;
use App\Models\NBNTraceLog;
use App\Models\EmailDetail;
use Illuminate\Support\Facades\Mail;
use App\Services\AuthTokenService;

class CreateSuperloopOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'superloop:createOrders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create Superloop Orders';

    /**
     * Execute the console command.
     *
     * @return int
     */
    private $api_url = "https://sso.superloop.com/auth/realms/superloop/protocol/openid-connect/token";
    private $clientId = "sl-360-buroserv";
    private $privateKeyFile;
    private $passphrase = "Bm@8T4mo";

    public function __construct()
    {
        parent::__construct();
        $this->privateKeyFile = storage_path('app/public/buroserv.key');
    }

    public function handle(AuthTokenService $authService)
    {
        
        $token = $authService->getToken();
        $accessToken = $token['access_token'];

        $orders = OrderDetails::where('carrier', 'Superloop')->where('order_status', 'New')->where('schedule_date', '<=', now())->get();
        foreach ($orders as $order) {
            $res = $this->createOrder($order, $accessToken);
            if($res['success'] == 1) {
                $order->order_status = "Order Submitted";
                $order->order_stage = "Order Submitted";
                $order->order_id = $res['body']['id'] ?? null;
                $order->superloop_status = $res['body']['status'] ?? null;
                $order->avc_id = $res['body']['avcId'] ?? null;
                $order->poi = $res['body']['poi'] ?? null;
                $order->poi_name = $res['body']['poiName'] ?? null;
                $order->region = $res['body']['region'] ?? null;
                $order->cvc_inclusion = $res['body']['cvcInclusion'] ?? null;
            } else {
                $order->order_status = "Order Submission Failed";
                $nbn_trace_log = new NBNTraceLog();
                $nbn_trace_log->buroflow_reference = $order->reference ?? null;
                $nbn_trace_log->action = "Create Superloop Order";
                $nbn_trace_log->request = $res['body'];
                $nbn_trace_log->response = $res['req_body'];;
                $nbn_trace_log->save();
            }
            $order->save();
        }
    }

    public function createOrder($order, $accessToken)
    {

        $body =[];
        if($order->order_type == "New Order" && ($order->infrastructure_id != null || $order->infrastructure_id != "")){
            //Create Superloop New Order
            $body = [
                "sourceType" => "nbn",
                "planName" => $order->plan_name,
                "term" => $order->superloop_term,
                "trafficClass" => $order->traffic_class,
                "remoteQualificationSearchId" => $order->nbn_qualification_id,
                "qualificationSearchId" => $order->qualification_id,
                "locationId" => $order->loc_id,
                "remoteOrderId" => $order->nbn_order_id,
                "productType" => "Access Only",
                "restorationSla" => "Standard",
                "contactName" => $order->contact_name,
                "contactPhone" => $order->contact_phone,
                "contactEmail" => $order->contact_email,
                "infrastructureId" => $order->infrastructure_id,
				"portId" => (!empty($order->port_id) && $order->port_id != 0) ? $order->port_id : null,
                "requireVLAN" => false,
                "ntdInstallation" => $order->installation_type,
                "customerReference" => $order->customer_reference,
                "aggregationMethod" => $order->aggregation_method,
            ];

            // Only add NTD fields if installation_type is 'nbn-dispatch'
            if ($order->installation_type === 'nbn-dispatch') {
                $body = array_merge($body, [
                    "ntdName" => $order->ntd_name ?? "",
                    "ntdBusinessName" => $order->ntd_business_name ?? "",
                    "ntdAddressLine1" => $order->ntd_address_line_1 ?? "",
                    "ntdAddressLine2" => $order->ntd_address_line_2 ?? "",
                    "ntdSuburb" => $order->ntd_suburb ?? "",
                    "ntdPostcode" => $order->ntd_postcode ?? "",
                    "ntdState" => $order->ntd_state ?? "",
                    "ntdPhoneNumber" => $order->ntd_phone_number ?? "",
                    "ntdAuthorityToLeave" => is_null($order->ntd_authority_to_leave) ? " " : (bool)$order->ntd_authority_to_leave,
                    "ntdDeliveryInstructions" => $order->ntd_delivery_instructions ?? "",
                    "ntdSameAddressDelivery" => is_null($order->ntd_same_address_delivery) ? " " : (bool)$order->ntd_same_address_delivery,
                ]);
            }

        }elseif($order->order_type == "New Order" && ($order->infrastructure_id == null || $order->infrastructure_id == "")){
            //Create Superloop New Order
            $body = [
                "sourceType" => "nbn",
                "planName" => $order->plan_name,
                "term" => $order->superloop_term,
                "trafficClass" => $order->traffic_class,
                "remoteQualificationSearchId" => $order->nbn_qualification_id,
                "qualificationSearchId" => $order->qualification_id,
                "locationId" => $order->loc_id,
                "remoteOrderId" => $order->nbn_order_id,
                "productType" => "Access Only",
                "restorationSla" => "Standard",
                "contactName" => $order->contact_name,
                "contactPhone" => $order->contact_phone,
                "contactEmail" => $order->contact_email,
                "infrastructureId" => null,
                "infrastructure" => new \stdClass(),
                "requireVLAN" => false,
                "ntdInstallation" => $order->installation_type,
                "customerReference" => $order->customer_reference,
                "aggregationMethod" => $order->aggregation_method,
            ];

            // Only add NTD fields if installation_type is 'nbn-dispatch'
            if ($order->installation_type === 'nbn-dispatch') {
                $body = array_merge($body, [
                    "ntdName" => $order->ntd_name ?? "",
                    "ntdBusinessName" => $order->ntd_business_name ?? "",
                    "ntdAddressLine1" => $order->ntd_address_line_1 ?? "",
                    "ntdAddressLine2" => $order->ntd_address_line_2 ?? "",
                    "ntdSuburb" => $order->ntd_suburb ?? "",
                    "ntdPostcode" => $order->ntd_postcode ?? "",
                    "ntdState" => $order->ntd_state ?? "",
                    "ntdPhoneNumber" => $order->ntd_phone_number ?? "",
                    "ntdAuthorityToLeave" => is_null($order->ntd_authority_to_leave) ? " " : (bool)$order->ntd_authority_to_leave,
                    "ntdDeliveryInstructions" => $order->ntd_delivery_instructions ?? "",
                    "ntdSameAddressDelivery" => is_null($order->ntd_same_address_delivery) ? " " : (bool)$order->ntd_same_address_delivery,
                ]);
            }

        }elseif($order->order_type == "Transfer Order" && ($order->infrastructure_id != null || $order->infrastructure_id != "")){
            //Create Superloop Transfer Order
            $body = [
                "sourceType" => "nbn",
                "planName" => $order->plan_name,
                "term" => $order->superloop_term,
                "trafficClass" => $order->traffic_class,
                "remoteQualificationSearchId" => $order->nbn_qualification_id,
                "qualificationSearchId" => $order->qualification_id,
                "locationId" => $order->loc_id,
                "remoteOrderId" => $order->nbn_order_id,
                "productType" => "Access Only",
                "restorationSla" => "Standard",
                "contactName" => $order->contact_name,
                "contactPhone" => $order->contact_phone,
                "contactEmail" => $order->contact_email,
                "infrastructureId" => $order->infrastructure_id,
				"portId" => (!empty($order->port_id) && $order->port_id != 0) ? $order->port_id : null,
                "requireVLAN" => false,
                "ntdInstallation" => $order->installation_type,
                "customerReference" => $order->customer_reference,
                "aggregationMethod" => $order->aggregation_method,
                "avcIdForTransfer" => $order->old_avc_id,
                "transferType" => "SERVICE_TRANSFER"
            ]; 

        }elseif($order->order_type == "Transfer Order" && ($order->infrastructure_id == null || $order->infrastructure_id == "")){
            //Create Superloop Transfer Order
            $body = [
                "sourceType" => "nbn",
                "planName" => $order->plan_name,
                "term" => $order->superloop_term,
                "trafficClass" => $order->traffic_class,
                "remoteQualificationSearchId" => $order->nbn_qualification_id,
                "qualificationSearchId" => $order->qualification_id,
                "locationId" => $order->loc_id,
                "remoteOrderId" => $order->nbn_order_id,
                "productType" => "Access Only",
                "restorationSla" => "Standard",
                "contactName" => $order->contact_name,
                "contactPhone" => $order->contact_phone,
                "contactEmail" => $order->contact_email,
                "infrastructureId" => null,
                "infrastructure" => new \stdClass(),
                "requireVLAN" => false,
                "ntdInstallation" => $order->installation_type,
                "customerReference" => $order->customer_reference,
                "aggregationMethod" => $order->aggregation_method,
                "avcIdForTransfer" => $order->old_avc_id,
                "transferType" => "SERVICE_TRANSFER"
            ]; 

        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $accessToken,
                'X-API-VERSION' => '7',
                'Content-Type' => 'application/json;charset=UTF-8',
            ])->post('https://360-api.superloop.com/api/connect/orders/create', $body);

            $statusCode = $response->status();
            $bodyArray = $response->json();

            if ($response->successful()) {
                return [
                    'success' => 1,
                    'body' => $bodyArray,
                    'req_body' => $body,
                    'http_code' => $statusCode
                ];
            } else {
                $nbn_trace_log = new NBNTraceLog();
                $nbn_trace_log->buroflow_reference = $order->reference ?? null;
                $nbn_trace_log->action = "Create Superloop Order";
                $nbn_trace_log->request = json_encode($body);
                $nbn_trace_log->response = $response->body();
                $nbn_trace_log->save();                

                $error = "API Error";
                $responseArray = json_decode($response->body(), true);

                // Get main error message
                $errMsg = $responseArray['message'] ?? "Unknown error";

                if (isset($responseArray['apiSubErrors']) && is_array($responseArray['apiSubErrors'])) {
                    foreach ($responseArray['apiSubErrors'] as $errs) {
                        $ermsglong = $errs['message'] ?? '';
                        $ermsgfield = $errs['field'] ?? '';
                        $ermsgval = $errs['rejectedValue'] ?? '';
                        $errMsg .= "; " . $ermsglong . " for value '" . $ermsgval . "' in field '" . $ermsgfield . "'";
                    }
                }

                $maildata = [
                    "email" => ['thulshibitzify@gmail.com','ritu.agarwal@buroserv.com.au','akshar.gajjar@buroserv.com.au','richasharma.datta@buroserv.com.au','provisioning@buroserv.com.au'],
                    "title" => 'NBN '. $order->order_type. ' Rejected '. $order->reference.' - '. $order->end_user
                ];

                Mail::send('nbn_email.nbn-order-reject-api-error', ['order' => $order, 'errMsg' => $errMsg, 'err' => $error], function ($message) use ($maildata) {
                    $message->to($maildata["email"])
                        ->subject($maildata["title"]);
                });

                EmailDetail::on('mysql')->create([
                    'reference' => $order->reference,
                    'email_sub' => 'NBN '. $order->order_type. ' Rejected '. $order->reference.' - '. $order->end_user,
		    		'email_address' => json_encode($maildata['email']),
                ]);

                return [
                    'success' => 0,
                    'body' => $response->body(),
                    'req_body' => $body,
                    'http_code' => $statusCode
                ];
            }
        } catch (\Exception $e) {
            $nbn_trace_log = new NBNTraceLog();
            $nbn_trace_log->buroflow_reference = $order->reference ?? null;
            $nbn_trace_log->action = "Create Superloop Order Exception";
            $nbn_trace_log->request = json_encode($body);
            $nbn_trace_log->response = $e->getMessage();
            $nbn_trace_log->save();

            return [
                'success' => 0,
                'body' => $e->getMessage(),
                'req_body' => $body,
                'http_code' => null
            ];
        }

    }
    
}
