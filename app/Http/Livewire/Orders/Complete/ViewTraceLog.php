<?php

namespace App\Http\Livewire\Orders\Complete;

use Livewire\Component;
use Filament\Tables\Concerns\InteractsWithTable;
use App\Models\Order;
use App\Models\ServicesLog;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;

class ViewTraceLog extends Component implements HasTable
{
    use InteractsWithTable;

	public $tenant_id;
	public $order_id;

    protected $queryString = [
        'tableFilters',
        'tableSortColumn',
        'tableSortDirection',
        'tableSearchQuery' => ['except' => ''],
    ];

    public function mount(Order $order)
    {
        $this->tenant_id = tenant()?->id;

        $this->order_id = $order->order_id;

        tenancy()->initialize('admin2');
    }

    public function render()
    {
        return view('livewire.orders.complete.view-trace-log');
    }

    protected function getTableQuery(): Builder
    {
        tenancy()->initialize('admin2');

        return ServicesLog::where('order_id', $this->order_id)
            ->orderBy('created_at', 'DESC');
    }

    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('action')
                ->label('Action')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(),

            TextColumn::make('octane_order_id')
                ->label('Octane Order ID')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(),

            TextColumn::make('notes')
                ->label('Notes')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(),

            TextColumn::make('performed_by')
                ->label('Performed By')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(),

            TextColumn::make('performed_by_tenant')
                ->label('Performed By Tenant')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->searchable(),

            TextColumn::make('created_at')
                ->label('Performed At')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->dateTime('D jS M H:i:s')
                ->sortable(),

            TextColumn::make('status')
                ->label('Status')
                ->extraAttributes(['class' => 'p-px text-sm'])
                ->sortable()
                ->getStateUsing(fn (ServicesLog $record) => $this->getOctaneStatus($record)),
        ];
    }

    /**
     * Get the latest status from Octane for Pending or Queued orders.
     */
    public function getOctaneStatus(ServicesLog $record)
    {

        $currentStatus = strtolower(trim($record->status ?? ''));

        // Only check Pending or Queued statuses.
        if (!in_array($currentStatus, ['pending', 'queued', NULL,'committed'])) {
            return $record->status;
        }

        // No Octane order ID available.
        if (empty($record->octane_order_id)) {
            return $record->status;
        }

        try {
            $response = $this->orderQuery($record->octane_order_id);

            if (($response['errorCode'] ?? 1) !== 0) {
                return $record->status;
            }

            $element = $response['value'];

            $statusNodes = $element->xpath(
                './/*[local-name()="internalStatus"]'
            );

            if (!empty($statusNodes)) {

                $latestStatus = trim((string) $statusNodes[0]);

                if ($latestStatus !== '') {

                    $record->status = $latestStatus;
                    $record->save();

                    return $latestStatus;
                }
            }

        } catch (\Throwable $e) {

            \Log::error('Octane status update failed', [
                'octane_order_id' => $record->octane_order_id,
                'error' => $e->getMessage(),
            ]);
        }

        return $record->status;
    }

    /**
     * Query Octane order status using SOAP API.
     */
    public function orderQuery($octane_order_id)
    {
        try {

            $curl = curl_init();

            $postData = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ord="http://order.frontend.ws.utilibill.com.au/">
                <soapenv:Header/>
                <soapenv:Body>
                    <ord:orderQuery>
                        <login>
                            <password>' . htmlspecialchars(env('OCTANE_PASSWORD'), ENT_XML1, 'UTF-8') . '</password>
                            <userName>' . htmlspecialchars(env('OCTANE_USERNAME'), ENT_XML1, 'UTF-8') . '</userName>
                        </login>
                        <request>
                            <orderId>' . htmlspecialchars((string) $octane_order_id, ENT_XML1, 'UTF-8') . '</orderId>
                        </request>
                    </ord:orderQuery>
                </soapenv:Body>
            </soapenv:Envelope>';

            curl_setopt_array($curl, [
                CURLOPT_URL => env(
                    'OCTANE_BASE_URL',
                    'https://benzine.telcoinabox.com/tiab'
                ) . '/UtbOrder?wsdl',

                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => $postData,

                CURLOPT_HTTPHEADER => [
                    'Content-Type: text/xml;charset=utf-8',
                    'Accept: application/xml',
                ],
            ]);

            $response = curl_exec($curl);

            $curlError = curl_error($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

            curl_close($curl);

            // Check cURL errors.
            if ($response === false || !empty($curlError)) {
                throw new \Exception('Octane cURL Error: ' . $curlError);
            }

            // Check HTTP errors.
            if ($httpCode >= 400) {
                throw new \Exception('Octane HTTP Error: ' . $httpCode);
            }

            if (empty($response)) {
                throw new \Exception('Empty Octane response.');
            }

            // Parse XML response.
            libxml_use_internal_errors(true);

            $xml = new \SimpleXMLElement($response);

            $xpath = $xml->xpath('//*[local-name()="return"]');

            if (empty($xpath)) {
                throw new \Exception('Octane response does not contain return element.');
            }

            foreach ($xpath as $element) {

                if ((string) $element->errorCode == '0') {

                    return [
                        'errorCode' => 0,
                        'message' => 'Order query success',
                        'value' => $element,
                    ];

                }

                return [
                    'errorCode' => 1,
                    'message' => (string) ($element->message ?? 'Order query failed'),
                    'value' => $element,
                ];
            }

            return [
                'errorCode' => 1,
                'message' => 'Invalid Octane response',
                'value' => null,
            ];

        } catch (\Throwable $th) {

            \Log::error('Octane orderQuery failed', [
                'octane_order_id' => $octane_order_id,
                'error' => $th->getMessage(),
            ]);

            return [
                'errorCode' => 1,
                'message' => $th->getMessage(),
                'value' => null,
            ];
        }
    }
}
