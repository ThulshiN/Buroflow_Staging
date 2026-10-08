<?php

namespace App\Console\Commands;

use App\Models\EmailDetail;
use App\Models\NBNTraceLog;
use App\Models\OrderDetails;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Models\RadiusIP;


class CreateDHCPManually extends Command
{
    protected $signature = 'create:dhcp';
    protected $description = 'Create DHCP Manually If Not Exists';

//     public function handle()
//     {
//         $order = OrderDetails::on('mysql')
//             ->where(function ($query) {
//                 $query->where('dhcp1_created', false)
//                     ->orWhere('dhcp2_created', false);
//             })
//             ->where('service_type', 'IPOE')
//             ->where('order_id', '908772')
//             ->first();

//         if (! $order) {
//             return;
//         }

//         $stag = '207';
//         $ctag = '355';

//         if ($order->service_type === 'IPOE') {
//             $dhcpResults = $this->createDHCP($stag, $ctag, $order->ip_address, $order);

//             // Check if any errors exist
//             $hasErrors = collect($dhcpResults)->contains(function ($serverResult) {
//                 return ! empty($serverResult['errors']);
//             });

//             if ($hasErrors) {
//                 $maildata = [
//                     'email' => ['thulshibitzify@gmail.com'],
//                     'title' => 'DHCP Creation Failed '.$order->reference.' - '.$order->end_user,
//                 ];

//                 $body = "
//                     DHCP Creation Failed<br><br>

//                     Dear Customer,<br><br>

//                     DHCP creation has failed due to an API error.<br><br>

//                     <strong>Service Details:</strong><br>
//                     SLAN: {$stag}<br>
//                     CLAN: {$ctag}<br>
//                     IP Address: {$order->ip_address}<br><br>

//                     Best Regards,<br>
//                     Buroserv Provisioning Team
//                 ";

//                 Mail::send([], [], function ($message) use ($maildata, $body) {
//                     $message->to($maildata['email'])
//                         ->subject($maildata['title'])
//                         ->html($body);
//                 });

//                 EmailDetail::on('mysql')->create([
//                     'reference' => $order->reference,
//                     'email_sub' => 'DHCP Creation Failed '.$order->reference.' - '.$order->end_user,
//                     'email_address' => implode(',', $maildata['email']),
//                 ]);
//             }
//         }
//     }

//     public function createDHCP(string $slan, string $clan, string $ipAddress, OrderDetails $order): array
//     {
//     // dd("S ".$slan." C ".$clan." IP ".$ipAddress);
//         $result = [];

//         if ($slan === '0' || $clan === '0') {
//             return ['errors' => ['SLAN or CLAN cannot be 0']];
//         }

//         $servers = [
//             'eqxmktipoe.buroserv.com.au',
//         	'gsmktipoe.buroserv.com.au'
//         ];

//         foreach ($servers as $server) {
//             $radiusIP = RadiusIP::on('mysql')->where('ip_address', $ipAddress)->first();

//             $gatewayIp = null;

//             if ($radiusIP) {
//                 $gatewayIp = $server === 'eqxmktipoe.buroserv.com.au'
//                     ? ($radiusIP->gateway_ip2 ?? null)
//                     : ($radiusIP->gateway_ip1 ?? null);
//             }

//             $gatewayIp = $gatewayIp ?: (
//                 $server === 'eqxmktipoe.buroserv.com.au'
//                     ? '103.232.196.2'
//                     : '103.232.196.1'
//             );

//             $serverResult = [
//                 'server' => $server,
//                 'vlan' => null,
//                 'ip' => null,
//                 'dhcp' => null,
//                 'filter' => null,
//                 'errors' => []
//             ];

//             $baseUrl = "https://$server/rest/";
//             $headers = ['Content-Type' => 'application/json'];

//             // Create VLAN
//             $vlanData = [
//                 "arp" => "proxy-arp",
//                 "disabled" => "false",
//                 "interface" => "Vlan$slan",
//                 "mtu" => "1500",
//                 "name" => "Vlan$slan.$clan",
//                 "use-service-tag" => "false",
//                 "vlan-id" => $clan
//             ];

//             $vlanResp = $this->sendRequest($baseUrl . "interface/vlan", $vlanData, $headers, $server);

//             NBNTraceLog::create([
//                 'buroflow_reference' => $order->reference,
//                 'action' => 'VLAN Creation',
//                 'response' => json_encode($vlanResp)
//             ]);

//             if ($vlanResp['error']) {
//                 $serverResult['vlan'] = 'No';
//                 $serverResult['errors'][] = "VLAN creation failed: " . $vlanResp['message'];
//                 $result[] = $serverResult;
//                 continue;
//             }
//             $serverResult['vlan'] = 'Yes';

//             // Create IP 
//             $ipData = [
//                 "address" => "$gatewayIp/32",
//                 "disabled" => "false",
//                 "interface" => "Vlan$slan.$clan",
//                 "network" => $ipAddress
//             ];

//             $ipResp = $this->sendRequest($baseUrl . "ip/address", $ipData, $headers, $server);

//             NBNTraceLog::create([
//                 'buroflow_reference' => $order->reference,
//                 'action' => 'IP Creation',
//                 'response' => json_encode($ipResp)
//             ]);

//             if ($ipResp['error']) {
//                 $serverResult['ip'] = 'No';
//                 $serverResult['errors'][] = "IP creation failed: " . $ipResp['message'];
//                 $result[] = $serverResult;
//                 continue;
//             }
//             $serverResult['ip'] = 'Yes';

//             // Create DHCP
//             $dhcpData = [
//                 "interface" => "Vlan$slan.$clan",
//                 "disabled" => "false",
//                 "name" => "Vlan$slan.$clan",
//                 "use-radius" => "yes",
//                 "add-arp" => "yes",
//                 "lease-script" => "IPOERoute"
//             ];

//             $dhcpResp = $this->sendRequest($baseUrl . "ip/dhcp-server", $dhcpData, $headers, $server);

//             NBNTraceLog::create([
//                 'buroflow_reference' => $order->reference,
//                 'action' => 'DHCP Creation',
//                 'response' => json_encode($dhcpResp)
//             ]);

//             if ($dhcpResp['error']) {
//                 $serverResult['dhcp'] = 'No';
//                 $serverResult['errors'][] = "DHCP server creation failed: " . $dhcpResp['message'];
//                 $result[] = $serverResult;
//                 continue;
//             }
//             $serverResult['dhcp'] = 'Yes';

//             //Update Order
//             if ($server === 'gsmktipoe.buroserv.com.au') {
//                 $order->dhcp1_created = true;
//             } else {
//                 $order->dhcp2_created = true;
//             }
//             $order->save();

//             // Filter 
//             $filterData = [
//                 "chain" => "BURONET-IPV4-IBGP-STATICS",
//                 "disabled" => "false",
//                 "rule" => "if (dst in $ipAddress/32 && dst-len==32) {reject}",
//                 "comment" => $ipAddress,
//                 "place-before" => "0"
//             ];

//             $filterResp = $this->sendRequest($baseUrl . "routing/filter/rule", $filterData, $headers, $server);

//             NBNTraceLog::create([
//                 'buroflow_reference' => $order->reference,
//                 'action' => 'Filter Creation',
//                 'response' => json_encode($filterResp)
//             ]);

//             if ($filterResp['error']) {
//                 $serverResult['filter'] = 'No';
//                 $serverResult['errors'][] = "Filter creation failed: " . $filterResp['message'];
//                 $result[] = $serverResult;
//                 continue;
//             }
//             $serverResult['filter'] = 'Yes';

//             $result[] = $serverResult;
//         }

//         return $result;
//     }

//     protected function sendRequest(string $url, array $data, array $headers, string $router): array
//     {
//         try {

//         $username = 'buroflow';
//         $password = $router === 'gsmktipoe.buroserv.com.au'
//             ? 'fhu37hfjyu7erh*tU'
//             : 'qehf73j2*fdsh712jhkasdu7GHyt62jH';

//             $response = Http::withBasicAuth($username, $password)
//                 ->withHeaders($headers)
//                 ->timeout(30)
//                 ->put($url, $data);
//             if ($response->successful()) {
//                 return [
//                     'error' => false,
//                     'data'  => $response->json()
//                 ];
//             }

//             return [
//                 'error' => true,
//                 'message' => $response->body(),
//                 'status' => $response->status()
//             ];

//         } catch (\Exception $e) {

//             return [
//                 'error' => true,
//                 'message' => $e->getMessage()
//             ];
//         }
//     }
}
