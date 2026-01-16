<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OctaneServiceSuspendRequest extends FormRequest
{
    protected $username;
    protected $password;
    protected $custNo;
    protected $lineSeqNo;


    public function __construct(array $data)
    {
        $this->username = $data['username'];
        $this->password = $data['password'];
        $this->custNo = $data['custNo'];
        $this->lineSeqNo = $data['lineSeqNo'];
    }
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            //
        ];
    }

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return false;
    }

    public function getXmlBody()
    {
        $xmlTemplate = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
        <soapenv:Header/>
        <soapenv:Body>
           <ord:orderCreate>
              <login>
                    <password>%password%</password>
                    <userName>%username%</userName>
              </login>
              <createRequest>
                 <custNo>%custNo%</custNo>
                 <orderType>SRVC_ORD</orderType>
                 <orderAction>ADD_WME_ACCESS</orderAction>
                 <orderItems>
                    <wmeAccessReqItem>
                       <lineSeqNo>%lineSeqNo%</lineSeqNo>
                       <accessLevel>2</accessLevel>
                    </wmeAccessReqItem>
                 </orderItems>
              </createRequest>
           </ord:orderCreate>
        </soapenv:Body>';

                return str_replace(
                    ['%password%', '%username%','%custNo%','%lineSeqNo%'],
                    [$this->password,$this->username, $this->custNo,$this->lineSeqNo],
                    $xmlTemplate
                );
    }
}
