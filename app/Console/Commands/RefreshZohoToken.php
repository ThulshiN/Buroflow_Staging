<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;
class RefreshZohoToken extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'refresh:zohotoken';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Refresh Zoho Access token with 45mins';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {


        $client_id = env('ZOHO_CLIENT_ID');
        $client_secret = env('ZOHO_CLIENT_SECRET');
        $refresh_token = env('ZOHO_REFRESH_TOKEN');

        $process = new Process([
            'python3',
            'app/Console/Commands/get_oauth_token.py',
            $client_id,
            $client_secret,
            $refresh_token
        ]);

        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        $output = $process->getOutput();
        $data = json_decode($output, true);
        if (isset($data['access_token'])) {
            $token = ZohoOauth::create([
                'access_token' => $data['access_token'],
                'refresh_token' => $refresh_token,
                'expires_at' => now()->addSeconds($data['expires_in']),
                'token_type' => $data['token_type'],
                'api_domain' => $data['api_domain'],
            ]);
            $this->info('Token saved successfully.');
        } else {
            $this->error('Failed to fetch token.');
        }







//         $curl = curl_init();

//         $postData = 'refresh_token='.env('ZOHO_REFRESH_TOKEN').'&client_id='.env('ZOHO_CLIENT_ID').'&client_secret='.env('ZOHO_CLIENT_SECRET').'&grant_type=refresh_token';

//         curl_setopt_array($curl, array(
//         CURLOPT_URL => 'https://accounts.zoho.com.au/oauth/v2/token',
//         CURLOPT_RETURNTRANSFER => true,
//         CURLOPT_ENCODING => '',
//         CURLOPT_MAXREDIRS => 10,
//         CURLOPT_TIMEOUT => 0,
//         CURLOPT_FOLLOWLOCATION => true,
//         CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
//         CURLOPT_CUSTOMREQUEST => 'POST',
//         CURLOPT_POSTFIELDS => $postData,
//         CURLOPT_HTTPHEADER => array(
//             'Content-Type: application/x-www-form-urlencoded',
//             'Cookie: 3e285c6f31=ab4135fb07b081628e9395b1c3f85d5b; _zcsr_tmp=3d913364-8278-444c-8210-40b12c907210; iamcsr=3d913364-8278-444c-8210-40b12c907210'
//         ),
//         ));
// dd($postData);
//         $response = curl_exec($curl);
// dd($response);
//         curl_close($curl);
//         echo $response;

        // // $token = ZohoOauth::on('mysql')->latest()->first();
        // $refresh_token = env('ZOHO_REFRESH_TOKEN');
        // $tokenUrl = env('BASE_OAUTH_URL', 'https://accounts.zoho.com') . '/oauth/v2/token';
        // $params = [
        //     'grant_type' => 'refresh_token',
        //     'refresh_token' => env('ZOHO_REFRESH_TOKEN'),
        //     'client_id' => env('ZOHO_CLIENT_ID'),
        //     'client_secret' => env('ZOHO_CLIENT_SECRET'),
        // ];

        // $response = Http::asForm()->post($tokenUrl, $params);
        // if ($response->successful()) {
        //     $tokens = $response->json();

        //     $accessToken = $tokens['access_token'];

        //     $token = ZohoOauth::on('mysql')->create([
        //         'access_token' => $accessToken,
        //         'refresh_token' => env('ZOHO_REFRESH_TOKEN'),
        //         'expires_at' => now()->addHour(),
        //         'token_type' => 'Bearer',
        //         'api_domain' => 'https://www.modified-domain.com',
        //     ]);
        //     $res = [
        //         'success' =>true,
        //         'token'=> $tokens
        //     ];
        //     // return response()->json(['message' => 'Access token saved successfully']);
        //     return $res;
        //     // return response()->json($tokens); // Return tokens as JSON response
        // } else {
        //     $res = [
        //         'success' =>false,
        //         'token'=> null
        //     ];
        //     return $res;
        // }
    }


}
