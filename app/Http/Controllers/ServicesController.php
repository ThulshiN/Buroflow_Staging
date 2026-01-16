<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MobileService;
use App\Models\Order;

class ServicesController extends Controller
{
    public function index(Request $request)
    {
        return view('services.index');
    }

    public function store(array $data, integer $order_id){
        $order = Order::find($order_id);

        $mobile_service = new MobileService();
        $mobile_service->company_id = 1; //set correct company ID
        $mobile_service->mobile_service_id = $order->order_id;
        // $mobile_service->octane_order_id = rand(10000, 99999);
        $mobile_service->$order->order_id = "active";
        $mobile_service->mobile_number = $order->mobile_number;
        $mobile_service->retail_account_name = $data["retail_account_name"];
        // $order->site = $data["cost_centre"];
        $mobile_service->cost_centre = $data["cost_centre"];
        $mobile_service->customer_id = $customer_id;
        $mobile_service->wholesale_package_id = $data["wholesale_package_id"];
        $mobile_service->wholesale_package_option_id = $data["wholesale_package_option_id"];
        $mobile_service->retail_package_id = isset($data['retail_package_id']) ? $data['retail_package_id'] : 0;
        $mobile_service->retail_package_option_id = isset($data['retail_package_option_id']) ? $data['retail_package_option_id'] : 0;
        $mobile_service->retails_discount_mrc_dollar = $data["retails_discount_mrc_dollar"];
        $mobile_service->retails_discount_mrc_precentage = $data["retails_discount_mrc_precentage"];
        $mobile_service->reseller_id = $data["reseller_id"];
        $mobile_service->data_pool_id = isset($data['data_pool_id']) ? $data['data_pool_id'] : null;
        $mobile_service->end_user_name = $data["end_user_name"];
        $mobile_service->end_user_email = $data["end_user_email"];
        $mobile_service->end_user_date_of_birth = $data["end_user_date_of_birth"];
        $mobile_service->end_user_address_line_one = $data["end_user_address_line_one"];
        $mobile_service->end_user_address_line_two = $data["end_user_address_line_two"];
        $mobile_service->city = $data["end_user_city"];
        $mobile_service->state = $data["end_user_state"];
        $mobile_service->country = $data["end_user_country"];
        $mobile_service->postal_code = $data["end_user_postal_code"];
        $mobile_service->save();
    }

    public function changeServiceAccess(){
        $curl = curl_init();
        $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
        <soapenv:Header/>
        <soapenv:Body>
           <ord:orderCreate>
              <login>
                  <password>8Y10*Wnti$</password>
                  <userName>buroserv.api</userName>
              </login>
              <createRequest>
                 <custNo>382422</custNo>
                 <orderType>SRVC_ORD</orderType>
                 <orderAction>CHANGE_WME_PRODUCT</orderAction>
                 <orderItems>
                    <wmeChangeProductReqItem>
                    <lineSeqNo>51</lineSeqNo>
                       <productCodes>
                          <products>
                             <accessLevel>1</accessLevel>
                             <classCode>E0001</classCode>
                             <productCode>OBAOC</productCode>
                          </products>
                          <products>
                              <accessLevel>1</accessLevel>
                              <classCode>E0021</classCode>
                              <productCode>GVMS</productCode>
                          </products>
                          <products>
                              <accessLevel>1</accessLevel>
                              <classCode>E0012</classCode>
                              <productCode>GSMIR</productCode>
                          </products>
                          <products>
                              <accessLevel>1</accessLevel>
                              <classCode>E0001</classCode>
                              <productCode>CBAID</productCode>
                          </products>
                       </productCodes>
                    </wmeChangeProductReqItem>
                 </orderItems>
              </createRequest>
           </ord:orderCreate>
        </soapenv:Body>
     </soapenv:Envelope>';
        $curlArray = $this->buildCurlArray('UtbOrder', $postData);
        curl_setopt_array($curl, $curlArray);
        $response = curl_exec($curl);
        curl_close($curl);

        $array = $this->cleanXMLSIM($response);
        $error = $array["return"]["errorCode"];
        if ($error == 0) {
           return array(TRUE, $array);
        } else {
           $error_message = $array["return"]["errorMessage"];
           return array(FALSE, $error_message);
        }
    }

    function buildCurlArray($endPoint, $postdata)
    {
       $curlArray = array(
          CURLOPT_URL => env('OCTANE_BASE_URL','https://benzine.telcoinabox.com/tiab') . $endPoint,
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_ENCODING => '',
          CURLOPT_MAXREDIRS => 10,
          CURLOPT_TIMEOUT => 0,
          CURLOPT_FOLLOWLOCATION => true,
          CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
          CURLOPT_CUSTOMREQUEST => 'POST',
          CURLOPT_POSTFIELDS => $postdata,
          CURLOPT_HTTPHEADER => array(
             'Content-Type: text/xml;charset=utf-8',
             'Accept: application/xml'
          )
       );
       return $curlArray;
    }

    function cleanXMLSIM($xml)
    {

       $response1 = str_replace('<S:Envelope xmlns:S="http://schemas.xmlsoap.org/soap/envelope/" xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/"><SOAP-ENV:Header/>', "", $xml);
       $response2 = str_replace("</S:Body>", "", $response1);
       $response3 = str_replace("<S:Body>", "", $response2);
       $response4 = str_replace("</S:Envelope>", "", $response3);
       //return $response4;
       $cleanXml = simplexml_load_string($response4);
       $json = json_encode($cleanXml);
       $array = json_decode($json, TRUE);
       return $array;
    }
}
