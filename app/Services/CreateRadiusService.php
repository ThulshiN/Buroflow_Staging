<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use App\Models\Radcheck;
use App\Models\Radreply;
use App\Models\Radusergroup;
use App\Models\IPOERadcheck;
use App\Models\IPOERadreply;
use App\Models\IPOERadusergroup;

class CreateRadiusService
{
    public function create($order)
    {
        DB::transaction(function () use ($order) {

            if ($order->service_type === 'IPOE') {
                $this->createIpoeRadius($order);
            }

            $this->createMainRadius($order);

            $order->save();
        });
    }

    private function createIpoeRadius($order)
    {
        $username = $order->avc_id;

        IPOERadcheck::create([
            'username'  => $username,
            'attribute' => 'Auth-Type',
            'op'        => ':=',
            'value'     => 'Accept',
        ]);

        IPOERadreply::create([
            'username'  => $username,
            'attribute' => 'Framed-IP-Address',
            'op'        => ':=',
            'value'     => $order->ip_address ?? '',
        ]);

        IPOERadusergroup::create([
            'username'  => $username,
            'groupname' => 'IPOE',
            'priority'  => 0,
        ]);

        $order->radius2_created = true;
    }

    private function createMainRadius($order)
    {
        $username = $order->service_type === 'PPPOE'
            ? $order->username
            : $order->avc_id;

        $password = $order->password;

        Radcheck::create([
            'username'  => $username,
            'attribute' => $order->service_type === 'PPPOE'
                ? 'Cleartext-Password'
                : 'Auth-Type',
            'op'        => ':=',
            'value'     => $order->service_type === 'PPPOE'
                ? ($password ?? '')
                : 'Accept',
        ]);

        Radreply::create([
            'username'  => $username,
            'attribute' => 'Framed-IP-Address',
            'op'        => ':=',
            'value'     => $order->ip_address ?? '',
        ]);

        Radusergroup::create([
            'username'  => $username,
            'groupname' => $order->service_type === 'PPPOE'
                ? 'NBN-UNLIMITED'
                : 'IPOE',
            'priority'  => 0,
        ]);

        $order->radius1_created = true;
    }
}