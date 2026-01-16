<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Njoguamos\LaravelZohoOauth\Models\ZohoOauth;
use App\Models\NBNServiceActionLog;
use App\Models\IPOERadcheck;
use App\Models\IPOERadreply;
use App\Models\IPOERadusergroup;
use App\Models\AppointmentDetail;
use App\Models\Radcheck;
use App\Models\Radreply;
use App\Models\Radusergroup;
use App\Models\RadiusIP;
use App\Models\SuperloopWebhook;
use App\Models\NbnOrder;

class WebhookController extends Controller
{
    const ZOHO_BASE_URL = 'https://orchestly.zoho.com/blueprint/api/buroserv/job';

    public function handle(Request $request)
    {
        $eventType = $request->header('z-event-type') ?? 'unknown';
        $notificationModel = $request->header('z-notification-model') ?? 'unknown';
    	$notificationId = $request->header('z-notification-id') ?? 'unknown';
        $notificationType = $request->header('z-notification-type') ?? 'unknown';
        $payload = $request->all();

        Log::info('Superloop Webhook Received', [
            'event_type' => $eventType,
            'notification_model' => $notificationModel,
        	'notification_id' => $notificationId,
            'notification_type' => $notificationType,
            'payload' => $payload
        ]);
    	
    	if (!empty($notificationId)) {
            $record = SuperloopWebhook::where('notification_id', $notificationId)->first();
            if (!empty($record)) {
                Log::warning('Duplicate Superloop Webhook detected. Skipping processing.', [
                    'notification_id' => $notificationId,
                    'payload' => $payload
                ]);
                return response()->json(['message' => 'Duplicate notification. Skipped.'], 200);
            }
        }
    
    	try {
            SuperloopWebhook::on('mysql')->create([
                'service_id'          => $payload['serviceId'] ?? $payload['id'],
                'order_id'            => $payload['orderId'] ?? $payload['id'],
                'event_type'          => $eventType,
                'notification_model'  => $notificationModel,
                'notification_id'     => $notificationId,
                'notification_type'   => $notificationType,
                'payload'             => $payload,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to save Superloop Webhook', [
                'error' => $e->getMessage(),
                'payload' => $payload
            ]);
        }

        switch ($eventType) {
            case 'order.aggregation-completed.event':
                $orderId = $payload['id'] ?? null;
                $serviceId = $payload['serviceId'] ?? null;

                if (!$orderId || !$serviceId) {
                    Log::warning("Missing orderId or serviceId in payload");
                    break;
                }

                $cardId = $this->getCardIdByOrderId($orderId);
        		$cardStage = $this->getCardStage($cardId);
        
                if ($cardId) {
                    if ($cardStage != 'Activated' && $cardStage != 'Terminated') {
                        $formData = [
                            'customfield_shorttext35' => $serviceId,
                            'customfield_shorttext125' => 'Completed',
                            'customfield_shorttext128' => $payload['bandwidthProfile']['speedDown'] ?? null,
                            'customfield_shorttext124' => $payload['bandwidthProfile']['speedUp'] ?? null,
                            'customfield_shorttext40'  => $payload['infrastructure']['productId'] ?? null,
                            'customfield_shorttext106' => $payload['subscriberSTag'] ?? null,
                            'customfield_shorttext114' => $payload['subscriberCTag'] ?? null,
                            'customfield_shorttext100' => $payload['avcId'] ?? null,
                            'customfield_shorttext120' => $payload['poi'] ?? null,
                            'customfield_shorttext123' => $payload['region'] ?? null,
                            'customfield_shorttext119' => $payload['bandwidthProfile']['cvcInclusion'] ?? null,
                        ];
                    } else {
                        $formData = [
                            'customfield_shorttext35' => $serviceId,
                            'customfield_shorttext128' => $payload['bandwidthProfile']['speedDown'] ?? null,
                            'customfield_shorttext124' => $payload['bandwidthProfile']['speedUp'] ?? null,
                            'customfield_shorttext40'  => $payload['infrastructure']['productId'] ?? null,
                            'customfield_shorttext106' => $payload['subscriberSTag'] ?? null,
                            'customfield_shorttext114' => $payload['subscriberCTag'] ?? null,
                            'customfield_shorttext100' => $payload['avcId'] ?? null,
                            'customfield_shorttext120' => $payload['poi'] ?? null,
                            'customfield_shorttext123' => $payload['region'] ?? null,
                            'customfield_shorttext119' => $payload['bandwidthProfile']['cvcInclusion'] ?? null,
                        ];
                    }
                    $this->updateQntrlCard($cardId, $formData);
                } else {
                    Log::warning("No matching card found for order ID: $orderId");
                }

                break;

            case 'service.activated.event':
                $serviceId = $payload['id'] ?? null;
                $aggregationMethod = $payload['aggregationMethod'] ?? null;
                Log::info($serviceId);

                if (!$serviceId) {
                    Log::warning("Missing serviceId in service.activated.event payload");
                    break;
                }

                $cardId = $this->getCardIdByServiceId($serviceId, $aggregationMethod);
                if ($cardId) {
                    $formData = [
                        'customfield_date22' => !empty($payload['nbnServiceActivatedOn']) && strtotime($payload['nbnServiceActivatedOn']) !== false ? date('Y-m-d\TH:i:sO', strtotime($payload['nbnServiceActivatedOn'])) : '',
                    	'customfield_shorttext125' => 'Activated',
                    	'customfield_shorttext40' => $payload['infrastructure']['productId'],
                    	'customfield_shorttext113' => $payload['infrastructure']['id'] ?? null,
                    	'customfield_shorttext115' => $payload['infrastructure']['portId'] ?? null,
                    ];
                    $this->updateQntrlCard($cardId, $formData);
                } else {
                    Log::warning("No matching card found for service ID: $serviceId");
                }

                break;
        	case 'appointment.booked.event':
                $orderId = $payload['orderId'] ?? null;
                $serviceId = $payload['serviceId'] ?? null;

                if (!$orderId || !$serviceId) {
                    Log::warning("Missing orderId or serviceId in payload");
                    break;
                }

                $cardId = $this->getCardIdByOrderId($orderId);
                if ($cardId) {

                    // Parse timezone offset
                    $timezoneOffset = $payload['timezoneOffset'] ?? '+00:00';

                    // Convert startTime and endTime to DateTime objects with correct offset
                    $startTime = !empty($payload['startTime']) ? new \DateTime($payload['startTime']) : null;
                    $endTime   = !empty($payload['endTime']) ? new \DateTime($payload['endTime']) : null;

                    // Apply timezone offset
                    $tz = new \DateTimeZone($timezoneOffset);
                    if ($startTime) $startTime->setTimezone($tz);
                    if ($endTime) $endTime->setTimezone($tz);

                    // Format for card (ISO8601)
                    $formData = [
                        'customfield_shorttext60'  => $payload['id'] ?? null,
                        'customfield_shorttext148' => $payload['nbnAppointmentId'] ?? null,
                        'customfield_shorttext133' => $payload['status'] ?? null,
                        'customfield_shorttext142' => $startTime ? $startTime->format('Y-m-d\TH:i:s') : null,
                        'customfield_shorttext134' => $endTime ? $endTime->format('Y-m-d\TH:i:s') : null,
                        'customfield_shorttext145' => $payload['demandType'] ?? null,
                        'customfield_shorttext146' => str_replace(':', '', $timezoneOffset), // still store offset if needed
                        'customfield_dropdown20'   => !empty($payload['priorityAssist']) && $payload['priorityAssist'] === true
                                                        ? '31914000001903308'
                                                        : '31914000001903309',
                        'customfield_date23'       => !empty($payload['bookedOn']) && strtotime($payload['bookedOn']) !== false
                                                        ? date('Y-m-d\TH:i:sO', strtotime($payload['bookedOn']))
                                                        : '',
                    ];

                    $this->updateQntrlCard($cardId, $formData);

                } else {
                    Log::warning("No matching card found for order ID: $orderId");
                }

                break;
            case 'order.rejected.event':
                    $orderId = $payload['id'] ?? null;

                    if (!$orderId) {
                        Log::warning("Missing orderId in payload");
                        break;
                    }

                    $cardId = $this->getCardIdByOrderId($orderId);
                    if ($cardId) {
                        $formData = [
                            'customfield_shorttext125' => 'Rejected',
                            'customfield_longtext10' =>  $payload['rejectedReason'] ?? null
                        ];
                        $this->updateQntrlCard($cardId, $formData);
                    } else {
                        Log::warning("No matching card found for order ID: $orderId");
                    }

                break;
            case 'service.cancelled.event':
                $serviceId = $payload['id'] ?? null;
                $aggregationMethod = $payload['aggregationMethod'] ?? null;

                if (!$serviceId) {
                    Log::warning("Missing serviceId in payload");
                    break;
                }
        
               $existLogs = NBNServiceActionLog::on('mysql')->where('service_id', $serviceId)
                    ->where('action', 'Termination')
                    ->orderByDesc('created_at')
                    ->first();

                if(empty($existLogs)) {
                    $nbnOrder = NbnOrder::on('mysql')->where('service_id', $serviceId)->first();
                    if(!empty($nbnOrder)) {
                        $metadata = [
                                'service_id'   => $nbnOrder->service_id,
                                'username'     => $nbnOrder->username,
                                'password'     => $nbnOrder->password,
                                'ipAddress'    => $nbnOrder->ipAddress,
                                'service_type' => $nbnOrder->service_type,
                                'carrier'      => $nbnOrder->carrier,
                                'card_id'      => $nbnOrder->card_id,
                                'cvlan'        => $nbnOrder->cvlan,
                                'svlan'        => $nbnOrder->svlan,
                            ];

                        NBNServiceActionLog::on('mysql')->create([                        
                            'action'         => 'Termination',
                            'service_id'     => $nbnOrder['service_id'],
                            'username'       => $nbnOrder['username'],
                            'password'       => $nbnOrder['password'],
                            'ipAddress'      => $nbnOrder['ipAddress'],
                            'service_type'   => $nbnOrder['service_type'],                        
                            'status'         => 'In Progress',
                            'triggered_user' => 'system',
                            'metadata'       => json_encode($metadata),
                            'tenant'         => 'system',
                        ]);
                    }
                }
                // $cardId = $cardIdMeta ?? $this->getCardIdByServiceId($serviceId, $aggregationMethod);
                $record = NBNServiceActionLog::on('mysql')->where('service_id', $serviceId)
                    ->where('action', 'Termination')
                    ->orderByDesc('created_at')
                    ->first();

                $radiusDeleted = false;
                $dhcpDeleted = false;
                $formData = [];

                if ($record) {
                    $metadata = json_decode($record->metadata, true);

                    $username    = $metadata['username'] ?? null;
                    $ipAddress   = $metadata['ipAddress'] ?? null;
                    $cvlan       = $metadata['cvlan'] ?? null;
                    $svlan       = $metadata['svlan'] ?? null;
                    $cardIdMeta  = $metadata['card_id'] ?? null;
                    $serviceType  = $metadata['service_type'] ?? null;

                    if ($username) {
                        $radiusResult = $this->terminateRadiusEntries($username, $serviceType);

                        if ($radiusResult['deleted']) {
                            $record->delete_radius = 1;
                            $radiusDeleted = true;
                            $formData = array_merge($formData, $radiusResult['formData']);
                        }
                    }


                    if ($ipAddress && $cvlan && $svlan && $cardIdMeta && $serviceType === 'IPOE') {
                        $dhcpDeleted = $this->terminateDhcpAndInterfaces($ipAddress, $cvlan, $svlan, $cardIdMeta, $formData);
                        if ($dhcpDeleted) {
                            $record->delete_dhcp = 1;
                        }
                    }
                    $record->status = 'Terminated';
                    $record->save();
                    
                    if($record->action == 'Termination'){
                        // Determine flags based on serviceType
                        $ipoe = 0;
                        $pppoe = 0;

                        if ($serviceType === 'IPOE') {
                            $ipoe = 1;
                        } elseif ($serviceType === 'PPPOE') {
                            $pppoe = 1;
                        }

                        if($ipAddress !== null && $ipAddress !== '' && $ipAddress !== 0 ){
                            RadiusIP::on('mysql')->where('ip_address', $ipAddress)->delete();		

                            RadiusIP::on('mysql')->create([
                                'ip_address'         => $ipAddress,
                                'buroflow_reference' => '',
                                'user_id'            => null,
                                'pppoe'              => $pppoe,
                                'ipoe'               => $ipoe,
                                'created_at'         => now(),
                                'updated_at'         => now(),
                                'status'             => null,
                            ]);
                        }
                    }
                }

                $cardId = $cardIdMeta ?? $this->getCardIdByServiceId($serviceId, $aggregationMethod);

                if ($cardId) {
                    $formData['customfield_shorttext125'] = 'Terminated';
                    $formData['customfield_dropdown4'] = '31914000009803403';

                    $this->updateQntrlCard($cardId, $formData);
                } else {
                    Log::warning("No matching card found for order ID: $serviceId");
                }

                break;
            case 'service.cancellation-rejected.event':
                    $serviceId = $payload['id'] ?? null;
                    $rejectedReason = $payload['rejectedReason'] ?? null;

                    if (!$serviceId) {
                        Log::warning("Missing serviceId in payload");
                        break;
                    }

                    $record = NBNServiceActionLog::on('mysql')->where('service_id', $serviceId)
                        ->where('action', 'Pending Termination')
                        ->orderByDesc('created_at')
                        ->first();
                    $record->status = $rejectedReason;

                    break;
            case 'appointment.reschedule-required.event':
                    $orderId = $payload['orderId'] ?? null;
                    $serviceId = $payload['serviceId'] ?? null;

                    if (!$orderId || !$serviceId) {
                        Log::warning("Missing orderId or serviceId in payload");
                        break;
                    }
                    // Parse timezone offset
                    $timezoneOffset = $payload['timezoneOffset'] ?? '+00:00';

                    // Convert startTime and endTime to DateTime objects with correct offset
                    $startTime = !empty($payload['startTime']) ? new \DateTime($payload['startTime']) : null;
                    $endTime   = !empty($payload['endTime']) ? new \DateTime($payload['endTime']) : null;

                    // Apply timezone offset
                    $tz = new \DateTimeZone($timezoneOffset);
                    if ($startTime) $startTime->setTimezone($tz);
                    if ($endTime) $endTime->setTimezone($tz);
            
                    $cardId = $this->getCardIdByOrderId($orderId);
                    if ($cardId) {
                        $formData = [
                            'customfield_shorttext60' => $payload['id'] ?? null,
                            'customfield_shorttext148' => $payload['nbnAppointmentId'] ?? null,
                            'customfield_shorttext133' => $payload['status'] ?? null,
                            'customfield_shorttext142' => $startTime ? $startTime->format('Y-m-d\TH:i:s') : null,
                            'customfield_shorttext134' => $endTime ? $endTime->format('Y-m-d\TH:i:s') : null,
                            'customfield_shorttext152' => $payload['reason'],
                        ];
                        $this->updateQntrlCard($cardId, $formData);
                    } else {
                        Log::warning("No matching card found for order ID: $orderId");
                    }

                    break;
            case 'appointment.rescheduled.event':
                    $orderId = $payload['orderId'] ?? null;
                    $serviceId = $payload['serviceId'] ?? null;

                    if (!$orderId || !$serviceId) {
                        Log::warning("Missing orderId or serviceId in payload");
                        break;
                    }
                    // Parse timezone offset
                    $timezoneOffset = $payload['timezoneOffset'] ?? '+00:00';

                    // Convert startTime and endTime to DateTime objects with correct offset
                    $startTime = !empty($payload['startTime']) ? new \DateTime($payload['startTime']) : null;
                    $endTime   = !empty($payload['endTime']) ? new \DateTime($payload['endTime']) : null;

                    // Apply timezone offset
                    $tz = new \DateTimeZone($timezoneOffset);
                    if ($startTime) $startTime->setTimezone($tz);
                    if ($endTime) $endTime->setTimezone($tz);

                    $cardId = $this->getCardIdByOrderId($orderId);
                    if ($cardId) {
                        $formData = [
                            'customfield_shorttext60' => $payload['id'] ?? null,
                            'customfield_shorttext148' => $payload['nbnAppointmentId'] ?? null,
                            'customfield_shorttext133' => 'rescheduled',
                            'customfield_shorttext142' => $startTime ? $startTime->format('Y-m-d\TH:i:s') : null,
                            'customfield_shorttext134' => $endTime ? $endTime->format('Y-m-d\TH:i:s') : null,
                            'customfield_date24' => !empty($payload['rescheduledOn']) && strtotime($payload['rescheduledOn']) !== false ? date('Y-m-d\TH:i:sO', strtotime($payload['rescheduledOn'])) : '',
                        ];
                        $this->updateQntrlCard($cardId, $formData);
                    
                    } else {
                        Log::warning("No matching card found for order ID: $orderId");
                    }

                    break;
            case 'appointment.completed.event':
                    $orderId = $payload['orderId'] ?? null;
                    $serviceId = $payload['serviceId'] ?? null;

                    if (!$orderId || !$serviceId) {
                        Log::warning("Missing orderId or serviceId in payload");
                        break;
                    }

                    $cardId = $this->getCardIdByOrderId($orderId);
                    if ($cardId) {
                        $formData = [
                            'customfield_shorttext60' => $payload['id'] ?? null,
                            'customfield_shorttext148' => $payload['nbnAppointmentId'] ?? null,
                            'customfield_shorttext133' => $payload['status'] ?? null,
                            'customfield_shorttext142'  => $payload['startTime'] ?? null,
                            'customfield_shorttext134' => $payload['endTime'] ?? null,
                            'customfield_date10' => !empty($payload['completedOn']) && strtotime($payload['completedOn']) !== false ? date('Y-m-d\TH:i:sO', strtotime($payload['completedOn'])) : '',
                        ];
                        $this->updateQntrlCard($cardId, $formData);
                    } else {
                        Log::warning("No matching card found for order ID: $orderId");
                    }

                    break;
            case 'appointment.cancelled.event':
                    $orderId = $payload['orderId'] ?? null;
                    $serviceId = $payload['serviceId'] ?? null;
                
                    if (!$orderId || !$serviceId) {
                        Log::warning("Missing orderId or serviceId in payload");
                        break;
                    }
                
                    // Get the Zoho card ID for this order
                    $cardId = $this->getCardIdByOrderId($orderId);
                
                    if ($cardId) {
                        // Update Zoho card with cancelled status
                        $formData = [
                            'customfield_shorttext133' => $payload['status'] ?? null,
                        ];
                        $this->updateQntrlCard($cardId, $formData);
                
                        // Update the corresponding AppointmentDetail record
                        $appointment = AppointmentDetail::on('mysql')
                            ->where('order_id', $orderId)
                            ->where('new_appointment_id', $payload['nbnAppointmentId'] ?? null)
                            ->where('activity', 'Cancelled')
                            ->where('qntrl_card_id', $cardId)
                            ->where('status', 'pending') // only pending ones
                            ->first();
                
                        if ($appointment) {
                            $appointment->update([
                                'status' => 'completed'
                            ]);
                        } else {
                            Log::info("No pending appointment found for orderId $orderId, cardId $cardId");
                        }
                    } else {
                        Log::warning("No matching card found for order ID: $orderId");
                    }
            
                    break;
            case 'order.nbn-action-required.event':
                    $orderId = $payload['id'] ?? null;
                    $serviceId = $payload['serviceId'] ?? null;
                
                    if (!$orderId || !$serviceId) {
                        Log::warning("Missing orderId or serviceId in payload");
                        break;
                    }
                
                    // Get the Zoho card ID for this order
                    $cardId = $this->getCardIdByOrderId($orderId);
                
                    if ($cardId) {
                        $formData = [
                            'customfield_longtext13' => $payload['description'] ?? null,
                        ];
                        $this->updateQntrlCard($cardId, $formData);              
                        
                    } else {
                        Log::warning("No matching card found for order ID: $orderId");
                    }
            
                    break;
			case 'order.nbn-action-completed.event':
                    $orderId = $payload['id'] ?? null;
                    $serviceId = $payload['serviceId'] ?? null;
                
                    if (!$orderId || !$serviceId) {
                        Log::warning("Missing orderId or serviceId in payload");
                        break;
                    }
                
                    // Get the Zoho card ID for this order
                    $cardId = $this->getCardIdByOrderId($orderId);
                
                    if ($cardId) {
                        $formData = [
                            'customfield_longtext13' => $payload['description'] ?? null,
                        ];
                        $this->updateQntrlCard($cardId, $formData);              
                        
                    } else {
                        Log::warning("No matching card found for order ID: $orderId");
                    }
            
                    break;

                default:
                Log::warning("Unhandled event type: $eventType");
        }

        return response()->json(['status' => 'ok']);
    }

    private function getCardIdByOrderId($orderId)
    {
        $token = ZohoOauth::on('mysql')->latest()->first();
        if (!$token) {
            Log::error("Zoho token not found.");
            return null;
        }

        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

        $layoutIds = [
            '31914000008967923',
            '31914000009019507',
            '31914000009020091',
            '31914000009009787'
        ];

        foreach ($layoutIds as $layoutId) {
            $startIndex = 1;
            $hasMore = true;

            while ($hasMore) {
                $response = Http::withHeaders([
                    'Authorization' => $accessToken
                ])->get(self::ZOHO_BASE_URL, [
                    'layout_id'  => $layoutId,
                    'sort_by'    => 'modified_date',
                    'sort_order' => 'descending',
                    'index'      => $startIndex,
                    'range'      => 100
                ]);

                if (!$response->successful()) {
                    Log::error("Zoho API request failed for layout_id {$layoutId}", [
                        'status' => $response->status(),
                        'body'   => $response->body()
                    ]);
                    break; // skip this layout
                }

                $data = $response->json();
                $jobList = $data['job_list'] ?? [];
                $count = count($jobList);

                foreach ($jobList as $card) {
                    $fieldValue = $card['fields']['customfield_shorttext122'] ?? null;
                    if ($fieldValue === (string) $orderId) {
                        Log::info('Matched card ID:', [
                            'layout_id' => $layoutId,
                            'card_id'   => $card['id']
                        ]);
                        return $card['id'];
                    }
                }

                // Check if more pages exist
                $hasMore = $data['Next'] ?? ($count === 100);
                if ($hasMore) {
                    $startIndex += 100;
                }
            }
        }

        Log::info("No matching card found for order ID: {$orderId}");
        return null;
    }


    private function getCardIdByServiceId($serviceId)
    {
        $token = ZohoOauth::on('mysql')->latest()->first();
        if (!$token) {
            Log::error("Zoho token not found.");
            return null;
        }

        $accessToken = 'Zoho-oauthtoken ' . $token->access_token;

        $layoutIds = [
            '31914000008967923',
            '31914000009019507',
            '31914000009020091',
            '31914000009009787'
        ];

        foreach ($layoutIds as $layoutId) {
            $startIndex = 1;
            $hasMore = true;

            while ($hasMore) {
                $response = Http::withHeaders([
                    'Authorization' => $accessToken
                ])->get(self::ZOHO_BASE_URL, [
                    'layout_id'  => $layoutId,
                    'sort_by'    => 'modified_date',
                    'sort_order' => 'descending',
                    'index'      => $startIndex,
                    'range'      => 100
                ]);

                if (!$response->successful()) {
                    Log::error("Zoho API request failed for layout_id {$layoutId}", [
                        'status' => $response->status(),
                        'body'   => $response->body()
                    ]);
                    break; // skip to next layoutId
                }

                $data = $response->json();
                $jobList = $data['job_list'] ?? [];
                $count = count($jobList);

                foreach ($jobList as $card) {
                    $fieldValue = $card['fields']['customfield_shorttext35'] ?? null;
                    if ($fieldValue === (string) $serviceId) {
                        Log::info('Matched card ID:', ['id' => $card['id']]);
                        return $card['id'];
                    }
                }

                // Check if more pages exist
                $hasMore = $data['Next'] ?? ($count === 100);
                if ($hasMore) {
                    $startIndex += 100;
                }
            }
        }

        Log::info("No matching card found for service ID: {$serviceId}");
        return null;
    }


    private function updateQntrlCard($cardId, array $fields)
    {
        $token = ZohoOauth::on('mysql')->latest()->first();
        if (!$token) {
            Log::error("Zoho token not found.");
            return false;
        }

        $accessToken = $token->access_token;
        $formData = array_filter($fields, fn($value) => $value !== null);

        $response = Http::asForm()->withHeaders([
            'Authorization' => "Zoho-oauthtoken {$accessToken}"
        ])->post('https://orchestly.zoho.com/blueprint/api/buroserv/job/' . $cardId, $formData);

        if (!$response->successful()) {
            Log::error("Failed to update card", [
                'cardId' => $cardId,
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            return false;
        }

        Log::info("Qntrl card updated successfully", ['cardId' => $cardId]);
        return true;
    }

    private function terminateRadiusEntries(string $username, $serviceType): array
    {
        $trimmedUsername = trim($username);
        $formData = [];

        $radcheckDeleted = 0;
        $radreplyDeleted = 0;
        $radusergroupDeleted = 0;
        $ipoeRadcheckDeleted = 0;
        $ipoeRadreplyDeleted = 0;
        $ipoeRadusergroupDeleted = 0;

        if ($serviceType === 'PPPOE' || $serviceType === 'IPOE') {
            $radcheckDeleted = Radcheck::where('username', $trimmedUsername)->delete();
            $radreplyDeleted = Radreply::where('username', $trimmedUsername)->delete();
            $radusergroupDeleted = Radusergroup::where('username', $trimmedUsername)->delete();

            if ($serviceType === 'IPOE') {
                $ipoeRadcheckDeleted = IPOERadcheck::where('username', $trimmedUsername)->delete();
                $ipoeRadreplyDeleted = IPOERadreply::where('username', $trimmedUsername)->delete();
                $ipoeRadusergroupDeleted = IPOERadusergroup::where('username', $trimmedUsername)->delete();
            }
        }

        $classicRadiusDeleted = ($radcheckDeleted + $radreplyDeleted + $radusergroupDeleted) > 0;
        $ipoeRadiusDeleted = ($ipoeRadcheckDeleted + $ipoeRadreplyDeleted + $ipoeRadusergroupDeleted) > 0;

        $deleted = false;
	    
    	if ($serviceType === 'PPPOE') {
    	    $deleted = $classicRadiusDeleted;
        	if ($deleted) {
            	$formData['customfield_shorttext29'] = 'Yes';
        	}
    	} elseif ($serviceType === 'IPOE') {
        	$deleted = $classicRadiusDeleted && $ipoeRadiusDeleted;
        	if ($deleted) {
            	$formData['customfield_shorttext29'] = 'Yes';
            	$formData['customfield_shorttext155'] = 'Yes';
        	}
    	}

        return [
            'formData' => $formData,
            'deleted' => $deleted,
        ];
    }

    public function terminateDhcpAndInterfaces(string $ipAddress, string $cvlan, string $svlan, string $cardId, array &$formData): bool
    {
        $routers = [
            'eqxmktipoe.buroserv.com.au',
            'gsmktipoe.buroserv.com.au',
        ];

        $filterComment = $ipAddress;
        $dhcpName = "Vlan{$svlan}.{$cvlan}";
        $vlanName = "Vlan{$svlan}.{$cvlan}";

        $overallSuccess = true;

        foreach ($routers as $router) {
            try {
                $allDeleted = true;

                $filterId = $this->getMikrotikResourceId($router, 'routing/filter/rule', ['comment' => $filterComment]);
                if ($filterId) {
                    $allDeleted &= $this->deleteMikrotikResource($router, 'routing/filter/rule', $filterId)->successful();
                }

                $dhcpId = $this->getMikrotikResourceId($router, 'ip/dhcp-server', ['name' => $dhcpName]);
                if ($dhcpId) {
                    $allDeleted &= $this->deleteMikrotikResource($router, 'ip/dhcp-server', $dhcpId)->successful();
                }

                $ipAddrId = $this->getMikrotikResourceId($router, 'ip/address', ['interface' => $vlanName]);
                if ($ipAddrId) {
                    $allDeleted &= $this->deleteMikrotikResource($router, 'ip/address', $ipAddrId)->successful();
                }

                $vlanId = $this->getMikrotikResourceId($router, 'interface/vlan', ['name' => $vlanName]);
                if ($vlanId) {
                    $allDeleted &= $this->deleteMikrotikResource($router, 'interface/vlan', $vlanId)->successful();
                }

                if ($allDeleted) {
                    if ($router === 'eqxmktipoe.buroserv.com.au') {
                        $formData['customfield_shorttext159'] = 'Yes';
                    } elseif ($router === 'gsmktipoe.buroserv.com.au') {
                        $formData['customfield_shorttext158'] = 'Yes';
                    }
                }

                $overallSuccess &= $allDeleted;

            } catch (\Exception $e) {
                Log::error("Router cleanup failed for {$router}", ['error' => $e->getMessage()]);
                $overallSuccess = false;
            }
        }

        return $overallSuccess;
    }

    protected function getMikrotikResourceId($router, $endpoint, array $queryParams)
    {
        $username = '';
        $password = '';

        if ($router === 'gsmktipoe.buroserv.com.au') {
            $username = 'buroflow';
            $password = 'fhu37hfjyu7erh*tU';
        } elseif ($router === 'eqxmktipoe.buroserv.com.au') {
            $username = 'buroflow';
            $password = 'qehf73j2*fdsh712jhkasdu7GHyt62jH';
        }

        $response = Http::withBasicAuth($username, $password)
            ->get("https://{$router}/rest/{$endpoint}", $queryParams);

        if ($response->successful() && !empty($response->json())) {
            $data = $response->json();
            return $data[0]['.id'] ?? null;
        }

        return null;
    }

    protected function deleteMikrotikResource($router, $endpoint, $id)
    {
        $username = '';
        $password = '';

        if ($router === 'gsmktipoe.buroserv.com.au') {
            $username = 'buroflow';
            $password = 'fhu37hfjyu7erh*tU';
        } elseif ($router === 'eqxmktipoe.buroserv.com.au') {
            $username = 'buroflow';
            $password = 'qehf73j2*fdsh712jhkasdu7GHyt62jH';
        }

        return Http::withBasicAuth($username, $password)
            ->delete("https://{$router}/rest/{$endpoint}/{$id}");
    }

    protected function getCardStage($cardId)
    {
        $token = ZohoOauth::on('mysql')->latest()->first();

        if (!$token) {
            Log::error("Zoho token not found.");
            return false;
        }

        $accessToken = $token->access_token;

        try {
            $response = Http::withHeaders([
                'Authorization' => "Zoho-oauthtoken {$accessToken}"
            ])->get("https://orchestly.zoho.com/blueprint/api/buroserv/job/{$cardId}");

            $data = $response->json();
            $card = $data['job_details'] ?? null;
            $stageID = $card['customfield_shorttext125'];

            return $stageID;
        } catch (\Exception $e) {
            Log::error("Error fetching Zoho card stage for card ID {$cardId}: " . $e->getMessage());
            return false;
        }
    }

}
