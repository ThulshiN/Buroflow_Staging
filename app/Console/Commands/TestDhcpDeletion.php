<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TestDhcpDeletion extends Command
{
    protected $signature = 'test:dhcpdelete';
    protected $description = 'Fetch DHCP, VLAN, and filter records from routers without deleting them';

    public function handle()
    {
        $this->terminateDhcpAndInterfaces();
    }

    public function terminateDhcpAndInterfaces()
    {
        $routers = [
            'eqxmktipoe.buroserv.com.au',
            'gsmktipoe.buroserv.com.au',
        ];

        $filterComment = '113.61.96.237';
        $dhcpName = 'Vlan208.219';
        $vlanName = 'Vlan208.219';

        foreach ($routers as $router) {
            $this->info("Checking router: {$router}");

            try {
                $filterId = $this->getMikrotikResourceId($router, 'routing/filter/rule', ['comment' => $filterComment]);
                $this->line("Filter ID: " . ($filterId ?? 'Not found'));

                $dhcpId = $this->getMikrotikResourceId($router, 'ip/dhcp-server', ['name' => $dhcpName]);
                $this->line("DHCP Server ID: " . ($dhcpId ?? 'Not found'));
				
            	$ipAddress = $this->getMikrotikResourceId($router,'ip/address',['interface' => $vlanName]);
            	$this->line("Ip Address ID: " . ($ipAddress ?? 'Not found'));
            	
            	$vlanId = $this->getMikrotikResourceId($router, 'interface/vlan', ['name' => $vlanName]);
            	$this->line("VLAN Interface ID: " . ($vlanId ?? 'Not found'));

            } catch (\Exception $e) {
                Log::error("Router lookup failed for {$router}", [
                    'error' => $e->getMessage(),
                ]);
                $this->error("Error accessing {$router}: " . $e->getMessage());
            }

            $this->line(str_repeat('-', 40));
        }
    }

    protected function getMikrotikResourceId($router, $endpoint, array $queryParams)
    {
        $username = 'buroflow';
        $password = $router === 'gsmktipoe.buroserv.com.au'
            ? 'fhu37hfjyu7erh*tU'
            : 'qehf73j2*fdsh712jhkasdu7GHyt62jH';

        $response = Http::withBasicAuth($username, $password)
            ->get("https://{$router}/rest/{$endpoint}", $queryParams);
		// dd($response);
        if ($response->successful() && !empty($response->json())) {
            $data = $response->json();
        	// dd($response);
            return $data[0]['.id'] ?? null;
        }

        return null;
    }
}
