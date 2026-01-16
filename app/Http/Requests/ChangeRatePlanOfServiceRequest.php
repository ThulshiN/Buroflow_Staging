<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChangeRatePlanOfServiceRequest extends FormRequest
{
    protected $username;
    protected $password;
    protected $cust_no;

    protected $lineSeq_no;
    protected $plan_no;
    protected $current_date;

    public function __construct(array $data)
    {
        $this->username = $data['username'];
        $this->password = $data['password'];
        $this->cust_no  = $data['cust_no'];

        $this->lineSeq_no = $data['lineSeq_no'];
        $this->plan_no    = $data['plan_no'];

        $this->current_date = now()->format('d-m-Y');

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
                                <custNo>%cust_no%</custNo>
                                <orderType>SRVC_ORD</orderType>
                                <orderAction>CHANGE_WME_PLAN</orderAction>
                                <orderItems>
                                    <wmeModifyPlanReqItem>
                                    <lineSeqNo>%lineSeq_no%</lineSeqNo>
                                    <planno>%plan_no%</planno>
                                    <custReqDate>%current_date%</custReqDate>
                                    </wmeModifyPlanReqItem>
                                </orderItems>
                            </createRequest>
                        </ord:orderCreate>
                        </soapenv:Body>
                    </soapenv:Envelope>';

                return str_replace(
                    ['%password%', '%username%','%cust_no%','%lineSeq_no%','%plan_no%','%current_date%'],
                    [$this->password,$this->username, $this->cust_no,$this->lineSeq_no,$this->plan_no,$this->current_date],
                    $xmlTemplate
                );
    }
}
