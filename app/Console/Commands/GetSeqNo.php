// <?php

// namespace App\Console\Commands;

// use App\Models\PortOut;
// use Illuminate\Console\Command;
// use SimpleXMLElement;

// class GetSeqNo extends Command
// {
//     /**
//      * The name and signature of the console command.
//      *
//      * @var string
//      */
//     protected $signature = 'service:seqnum {tenant}';

//     /**
//      * The console command description.
//      *
//      * @var string
//      */
//     protected $description = 'Get Service Sequence Number';

//     /**
//      * Execute the console command.
//      *
//      * @return int
//      */
//     public function handle()
//     {
//         $tenant = $this->argument('tenant');
//         tenancy()->initialize($tenant);

//         $services = PortOut::select('port_out.service_number')
//             ->where('port_out.status', '=', 'pending')
//             ->get()->toArray();
//         foreach ($services as $service) {
//             $serviceNumber = (string) $service['service_number'];
//             if ($serviceNumber[0] !== '0') {
//                 $serviceNumber = '0' . $serviceNumber;
//             }
//             $serviceDetailResponse = $this->getServiceDetails($serviceNumber);
//             if ($serviceDetailResponse['error_code'] === 0) {
//                 foreach ($serviceDetailResponse['data']->Instances->Instance->serviceNumberDetail->lineSeqno as $e4) {
//                     $res_line_seq_number = (string) $e4;
//                     break;
//                 }
//                 if ($res_line_seq_number) {
//                     $portout = PortOut::where('service_number', $service['service_number'])->first();
//                     if ($portout) {
//                         $portout->lineSeqNo = $res_line_seq_number;
//                         $portout->save();
//                     }
//                 }
//             }
//         }

//     }
//     public function getServiceDetails($service_number)
//     {


//         try {
//             $curl = curl_init();
//             $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:v3="http://v3.service.frontend.ws.utilibill.com.au/">
//             <soapenv:Header/>
//             <soapenv:Body>
//                <v3:getServiceDetail>
//                   <login>
//                   <password>' .env('OCTANE_PASSWORD'). '</password>
//                   <userName>' .env('OCTANE_USERNAME'). '</userName>
//                   </login>
//                   <serviceDetail>
//                      <serviceDetails>
//                         <custno>' .env('OCTANE_DEFAULT_CUSTNO'). '</custno>
//                         <serviceNumber>' . $service_number . '</serviceNumber>
//                      </serviceDetails>
//                   </serviceDetail>
//                </v3:getServiceDetail>
//             </soapenv:Body>
//             </soapenv:Envelope>';
//             curl_setopt_array($curl, array(
//                 CURLOPT_URL => env('OCTANE_BASE_URL', 'https://benzine.telcoinabox.com/tiab') . '/UtbServiceV3?wsdl',
//                 CURLOPT_RETURNTRANSFER => true,
//                 CURLOPT_ENCODING => '',
//                 CURLOPT_MAXREDIRS => 10,
//                 CURLOPT_TIMEOUT => 0,
//                 CURLOPT_FOLLOWLOCATION => true,
//                 CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
//                 CURLOPT_CUSTOMREQUEST => 'POST',
//                 CURLOPT_POSTFIELDS => $postData,
//                 CURLOPT_HTTPHEADER => array(
//                     'Content-Type: text/xml;charset=utf-8',
//                     'Accept: application/xml',
//                 ),
//             )
//             );

//             $response = curl_exec($curl);
//             curl_close($curl);
//             $xml = new SimpleXMLElement($response);
//             $xpath = $xml->xpath('//return');
//             foreach ($xpath as $element) {
//                 if ($element->errorCode == 0) {
//                     $res = [
//                         "error_code" => 0,
//                         "data" => $element
//                     ];
//                     return $res;
//                 } else {
//                     $res = [
//                         "error_code" => 1,
//                         "data" => $element->errorMessage
//                     ];
//                     return $res;
//                 }
//             }

//             return $response;
//         } catch (\Throwable $th) {
//             return $th;
//         }
//     }
// }
