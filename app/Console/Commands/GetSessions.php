<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Radacct;
use Symfony\Component\Process\Process;
use Throwable;

class GetSessions extends Command
{
    protected $signature = 'getsessions {username?}';

    protected $description = 'Get and disconnect active RADIUS sessions';

    public function handle()
    {
    	$username = $this->argument('username');

    	if (!$username) {
        	$this->error('Please provide a username.');
        	return Command::FAILURE;
    	}
    // DD($username);
        $result = $this->dropCurrentRadiusSession($username);

        if (!$result['status']) {
            $this->error($result['message']);

            if (isset($result['details'])) {
                $this->line($result['details']);
            }

            return Command::FAILURE;
        }

        $this->info($result['message']);

        $this->table(
            ['Field', 'Value'],
            [
                ['Username', $result['username']],
                ['RADIUS Account ID', $result['radacctid']],
                ['NAS IP Address', $result['nasipaddress']],
            ]
        );

        if (isset($result['details'])) {
            $this->line($result['details']);
        }

        return Command::SUCCESS;
    }

    /**
     * Drop current RADIUS session.
     */
    public function dropCurrentRadiusSession($username)
    {
        try {

            // Get latest active session
            $session = Radacct::leftJoin(
                    'nas',
                    'nas.nasname',
                    '=',
                    'radacct.nasipaddress'
                )
                ->where('radacct.username', $username)
                ->whereNull('radacct.acctstoptime')
                ->orderByDesc('radacct.Updated')
                ->select(
                    'radacct.username',
                    'radacct.radacctid',
                    'radacct.nasipaddress',
                    'nas.secret'
                )
                ->first();

            if (!$session) {
                return [
                    'status' => false,
                    'message' => 'No active RADIUS session found.',
                ];
            }

            // Validate session details
            if (!$session->username || !$session->nasipaddress || !$session->secret) {
                return [
                    'status' => false,
                    'message' => 'RADIUS session details are incomplete.',
                ];
            }

            // Prepare disconnect request
            $request = 'User-Name = "' . $session->username . '"' . PHP_EOL;

            // Execute radclient
            $process = new Process([
                'radclient',
                '-c', '1',
                '-n', '3',
                '-r', '3',
                '-t', '3',
                '-x',
                $session->nasipaddress . ':3799',
                'disconnect',
                $session->secret,
            ]);

            $process->setInput($request);
            $process->setTimeout(15);
            $process->run();

            $response = trim(
                $process->getOutput() . "\n" . $process->getErrorOutput()
            );

            // Check Disconnect ACK
            if (str_contains($response, 'Disconnect-ACK')) {
                return [
                    'status' => true,
                    'message' => 'Session successfully dropped!',
                    'radacctid' => $session->radacctid,
                    'username' => $session->username,
                    'nasipaddress' => $session->nasipaddress,
                    'details' => $response,
                ];
            }

            return [
                'status' => false,
                'message' => str_contains($response, 'Disconnect-NAK')
                    ? 'NAS rejected the disconnect request.'
                    : 'Failed to drop the RADIUS session.',
                'details' => $response,
            ];

        } catch (Throwable $e) {

            return [
                'status' => false,
                'message' => 'Unexpected error while dropping the RADIUS session.',
                'details' => $e->getMessage(),
            ];
        }
    }
}