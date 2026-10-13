<?php

namespace App\Http\Controllers\Common;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;


class SmsController extends Controller
{
    private const SMS_GATEWAY_TIMEOUT_SECONDS = 20;
    private const SMS_GATEWAY_CONNECT_TIMEOUT_SECONDS = 10;

    private function cronLogger(string $cronName)
    {
        $directory = storage_path('logs');

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        return Log::build([
            'driver' => 'single',
            'path' => $directory . '/' . $cronName . '-' . Carbon::now()->format('Y-m-d') . '.log',
        ]);
    }

    private function logCronEvent(string $cronName, string $level, string $message, array $context = []): void
    {
        $context['logged_at'] = Carbon::now()->toDateTimeString();
        $this->cronLogger($cronName)->log($level, $message, $context);
    }

    private function appendCronError(array &$errors, string $cronName, string $message, array $context = []): void
    {
        $errors[] = $message;
        $this->logCronEvent($cronName, 'error', $message, $context);
    }

    public function smsgatewayhub_registration_otp($phone, $otp)
    {
        $msg = rawurlencode("Your verification code is $otp. This code is valid for 2 minutes. Please do not share this code with anyone. Motiwala Jewels");
        $phone = '91'.$phone;
        $this->sms_trigger_smsgatewayhub2($phone, $msg);
    }

    public function smsgatewayhub_reset_pwd_otp($phone, $otp) //reset password
    {
        $msg = rawurlencode("To reset your password for User ID: $phone, please use the code $otp. This code is valid for 2 minutes. Do not share this code with anyone. Motiwala Jewels");
        $phone = '91'.$phone;
        $this->sms_trigger_smsgatewayhub2($phone, $msg);
    }  
    
    public function smsgatewayhub_registration_successful($phone) //customer card active
    {
        $msg = rawurlencode("Congratulations! You have successfully registered. Your login credentials are: User ID: $phone. Password: $phone. Thank you for joining us. Motiwala Jewels Gold & Diamonds Pvt Ltd.");
        $phone = '91'.$phone;
        $this->sms_trigger_smsgatewayhub2($phone, $msg);
    } 
    
    public function smsgatewayhub_installment_payment_successful($phone, $installment, $amount) //customer card inactive
    {
        $msg = rawurlencode("Your $installment installment of $amount has been successfully completed. Thank you for choosing Motiwala Jewels");
        $phone = '91'.$phone;
        $this->sms_trigger_smsgatewayhub2($phone, $msg);
    }

    /**
     * SMS when plan is closed. Short and crisp.
     */
    public function smsgatewayhub_plan_closed($phone, $planName, $receivedAtClosing)
    {
        $msg = rawurlencode("Plan \"$planName\" closed successfully. Received: $receivedAtClosing. Thank you - Motiwala Jewels");
        $phone = '91' . $phone;
        $this->sms_trigger_smsgatewayhub2($phone, $msg);
    }
    
    
    public function sms_trigger_smsgatewayhub2($phone, $msg)
    {
        $api_key = env('SMSGHUB_API_KEY');
        $sender_id = env('SMSGHUB_SENDER2');

        if (empty($api_key) || empty($sender_id)) {
            Log::error('SMSGatewayHub env missing', [
                'SMSGHUB_API_KEY' => (bool) $api_key,
                'SMSGHUB_SENDER2' => (bool) $sender_id,
            ]);
            return false;
        }

        $url = 'https://www.smsgatewayhub.com/api/mt/SendSMS?APIKey='.$api_key.'&senderid='.$sender_id.'&channel=2&DCS=0&flashsms=0&number='.$phone.'&text='.$msg.'&route=1';
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch,CURLOPT_POST,1);
        curl_setopt($ch,CURLOPT_POSTFIELDS,"");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER,2);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, self::SMS_GATEWAY_CONNECT_TIMEOUT_SECONDS);
        curl_setopt($ch, CURLOPT_TIMEOUT, self::SMS_GATEWAY_TIMEOUT_SECONDS);
        $response = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || $errno) {
            Log::warning('SMSGatewayHub transport error', [
                'phone' => $phone,
                'errno' => $errno,
                'error' => $error,
            ]);
            return false;
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            Log::warning('SMSGatewayHub HTTP error', [
                'phone' => $phone,
                'httpCode' => $httpCode,
                'response' => $response,
            ]);
            return false;
        }
        return $response;
    }

//----------------------------------------------------------- Email ----------------------------------------------------------//

    public function email_registration_successful($phone, $email=""){

        $recipient = $email;
        $subject = 'Congratulations! You have successfully registered at Motiwala Jewels';

        // $body = "Congratulations! You have successfully registered. Your login credentials are: User ID: $phone. Password: $phone. Thank you for joining us. Motiwala Jewels";

        $body = view('frontend.emails.registration_success', [
            'phone' => $phone,
            'email' => $email
        ])->render();

        sendEmail($recipient, $subject, $body);
    }

    public function email_installment_payment_successful($email ,$installment, $amount, $plan_name=""){

        $recipient = $email;
        $subject = "Your $installment installment of $amount has been successfully completed";

        // $body = "Your plan '$plan_name' of $installment installment of $amount has been successfully completed. Thank you for choosing Motiwala Jewels";

        $body = view('frontend.emails.installment_success', [
            'installment' => $installment,
            'amount' => $amount,
            'plan_name' => $plan_name
        ])->render();

        sendEmail($recipient, $subject, $body);
    }

    public function email_registration_not_completed($name="", $email){

        $recipient = $email;
        $subject = 'Complete Your Registration to Access All Features at Motiwala Jewels';

        // $body = '<p>Dear '.$name.',</p>

        //     <p>We noticed that your registration is still incomplete. To fully access all the features and benefits, please take a moment to complete the registration process.</p>

        //     <p>If you need any assistance or have any questions, feel free to contact us.</p>

        //     <p>Thank you for choosing us!</p>

        //     <p>Best regards,<br>
        //     Motiwala</p>
        //     <p>Mob: +91 9920077780</p>';

        $body = view('frontend.emails.registration_incomplete', [
            'name' => $name
        ])->render();

        sendEmail($recipient, $subject, $body);
    }

    /**
     * Sends the daily reminder to review the 22 kt gold rate shown on the website.
     * This endpoint is intended to be called by the server cron at 12:00 AM.
     */
    public function gold_rate_update_reminder()
    {
        $cronName = 'gold-rate-update-reminder';
        $now = Carbon::now(config('app.timezone', 'Asia/Kolkata'));
        $today = $now->toDateString();
        $lockKey = "cron:{$cronName}:{$today}";

        // Prevent a failed web-cron retry from producing duplicate reminders today.
        if (!Cache::add($lockKey, true, $now->copy()->endOfDay())) {
            $this->logCronEvent($cronName, 'info', 'Gold-rate reminder skipped because it was already sent today.', ['date' => $today]);

            return response()->json(['success' => true, 'status' => 'already_sent', 'date' => $today]);
        }

        $goldRate = DB::table('business_settings')
            ->where('type', 'gold_rate_in_1gram_per_day')
            ->value('value');

        if ($goldRate === null || $goldRate === '' || !is_numeric($goldRate)) {
            Cache::forget($lockKey);
            $this->logCronEvent($cronName, 'error', 'Gold-rate reminder could not be sent: the configured rate is missing or invalid.');

            return response()->json([
                'success' => false,
                'message' => 'The gold_rate_in_1gram_per_day setting is missing or invalid.',
            ], 422);
        }

        $superAdminEmails = DB::table('users')
            ->where('role_id', 1)
            ->where('status', 1)
            ->whereNotNull('email')
            ->where('email', '<>', '')
            ->pluck('email')
            ->map(fn ($email) => strtolower(trim($email)))
            ->all();

        $configuredRecipients = array_filter(array_map(
            fn ($email) => strtolower(trim($email)),
            explode(',', (string) env('GOLD_RATE_REMINDER_EMAILS', ''))
        ));

        $recipients = array_values(array_unique(array_filter(
            array_merge($superAdminEmails, $configuredRecipients),
            fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL)
        )));

        if (empty($recipients)) {
            Cache::forget($lockKey);
            $this->logCronEvent($cronName, 'error', 'Gold-rate reminder could not be sent: no valid recipients were found.');

            return response()->json(['success' => false, 'message' => 'No valid super-admin email address was found.'], 500);
        }

        $formattedRate = number_format((float) $goldRate, 0, '.', ',');
        $body = view('frontend.emails.gold_rate_update_reminder', [
            'goldRate' => $formattedRate,
            'updatedForDate' => $now->format('d M Y'),
            'settingsUrl' => url('/backend/setting/set-receivable-gold-rate'),
        ])->render();

        $subject = "Action required: update today's 22 kt gold rate (₹{$formattedRate})";
        $sent = 0;
        $failed = 0;

        foreach ($recipients as $recipient) {
            try {
                if (sendEmail($recipient, $subject, $body)) {
                    $sent++;
                } else {
                    $failed++;
                }
            } catch (\Throwable $exception) {
                $failed++;
                Log::error('Gold-rate reminder email failed.', [
                    'recipient' => $recipient,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        if ($sent === 0) {
            Cache::forget($lockKey);
            $this->logCronEvent($cronName, 'error', 'Gold-rate reminder was not delivered to any recipient.', [
                'recipient_count' => count($recipients),
            ]);

            return response()->json(['success' => false, 'message' => 'The reminder could not be delivered. It can be retried.'], 500);
        }

        $this->logCronEvent($cronName, $failed ? 'warning' : 'info', 'Gold-rate update reminder processed.', [
            'rate' => $formattedRate,
            'sent' => $sent,
            'failed' => $failed,
        ]);

        return response()->json([
            'success' => $failed === 0,
            'status' => $failed ? 'partially_sent' : 'sent',
            'rate' => $formattedRate,
            'sent' => $sent,
            'failed' => $failed,
        ]);
    }


// ------------------------------------------------ WATI MSG ----------------------------------------------------//

    public function wati_due_reminder($phone=null, $name=null, $installment_no=null, $plan_name=null, $amount=null, $due_date=null){
        $phone = $phone;
        $template_name = 'hv_reminder_01';
        $dynmice = [
            [
                'name' => 'name',
                'value' => $name
            ],
            [
                'name' => 'installment',
                'value' => $installment_no
            ],
            [
                'name' => 'plan_name',
                'value' => $plan_name
            ],
            [
                'name' => 'amount',
                'value' => 'Rs '.$amount
            ],
            [
                'name' => 'date',
                'value' => date('d M Y', strtotime($due_date))
            ]
        ];

        $result = send_Whatsapp_Notification($phone,$template_name,$dynmice);
    }


    public function wati_over_due($phone=null, $name=null, $installment_no=null, $plan_name=null, $amount=null, $due_date=null){
        $phone = $phone;
        $template_name = 'hv_overdue_01';
        $dynmice = [
            [
                'name' => 'name',
                'value' => $name
            ],
            [
                'name' => 'installment',
                'value' => $installment_no
            ],
            [
                'name' => 'amount',
                'value' => 'Rs '.$amount
            ],
            [
                'name' => 'date',
                'value' => date('d M Y', strtotime($due_date))
            ]
        ];

        $result = send_Whatsapp_Notification($phone,$template_name,$dynmice);
    }


    public function wati_payment_success($phone=null, $name=null, $installment_no=null, $plan_name=null, $amount=null){
        $phone = $phone;
        $template_name = 'hv_payment_success_02';
        $dynmice = [
            [
                'name' => 'name',
                'value' => $name
            ],
            [
                'name' => 'installment',
                'value' => $installment_no
            ],
            [
                'name' => 'plan_name',
                'value' => $plan_name
            ],
            [
                'name' => 'amount',
                'value' => 'Rs '.$amount
            ]
        ];

        $result = send_Whatsapp_Notification($phone,$template_name,$dynmice);
    }

    public function wati_registration_success($phone=null){
        $phone = $phone;
        $template_name = 'hv_successful_registration_2';
        // $dynmice = [
        //     [
        //         'name' => 'attribute_1',
        //         'value' => $phone
        //     ],
        //     [
        //         'name' => 'attribute_2',
        //         'value' => $phone
        //     ]
        // ];
        $dynmice = [];

        $result = send_Whatsapp_Notification($phone,$template_name,$dynmice);
    }

    public function wati_incomplete_registration($phone=null, $name=""){
        $phone = $phone;
        $template_name = 'hv_incomplete_registration_01';
        $dynmice = [
            [
                'name' => 'name',
                'value' => $name
            ]
        ];

        $result = send_Whatsapp_Notification($phone,$template_name,$dynmice);

        var_dump($result);
    }

    /**
     * WhatsApp (WATI) when plan is closed. Short and crisp.
     * WATI template: hv_plan_closed_01 with params: name, plan_name, received, date
     */
    public function wati_plan_closed($phone = null, $name = null, $planName = null, $receivedAtClosing = null, $closingDate = null)
    {
        $template_name = 'hv_plan_closed_01';
        $dynmice = [
            ['name' => 'name', 'value' => $name ?? 'Customer'],
            ['name' => 'plan_name', 'value' => $planName ?? ''],
            ['name' => 'received', 'value' => $receivedAtClosing ?? ''],
            ['name' => 'date', 'value' => $closingDate ?? date('d M Y')],
        ];
        return send_Whatsapp_Notification($phone, $template_name, $dynmice);
    }

//----------------------------------------- incompleted registration config --------------------------------------//


public function incomplete_registration_msg()
{
    $cronName = 'incomplete_registration_msg';
    $currentDateTime = Carbon::now()->format('Y-m-d H');
    $processedCount = 0;
    $matchedCount = 0;
    $emailSent = 0;
    $watiSent = 0;
    $errors = [];

    echo $currentDateTime;
    echo "<pre>";

    $this->logCronEvent($cronName, 'info', 'Cron execution started', [
        'current_hour' => $currentDateTime,
    ]);

    try {
        DB::table('users')
            ->select([
                'id',
                'fullname',
                'email',
                'phone',
                'updated_at'
            ])
            ->whereNull('status')
            ->whereNotNull('email')
            ->whereNotNull('phone')
            ->where('role_id', 0)
            ->orderBy('id', 'desc')
            ->chunk(5, function ($users) use ($cronName, &$processedCount, &$matchedCount, &$emailSent, &$watiSent, &$errors) {
                foreach ($users as $user) {
                    $processedCount++;

                    try {
                        $userUpdatedAt = Carbon::parse($user->updated_at);
                        $after2Hr = Carbon::now()->subHours(2)->format('Y-m-d H');

                        if ($after2Hr == $userUpdatedAt->copy()->addHours(2)->format('Y-m-d H')) {
                            $matchedCount++;
                            echo "2 hours after: " . $user->email . ' ' . $user->id;
                            echo "<pre>";

                            $this->email_registration_not_completed($user->fullname, $user->email);
                            $emailSent++;

                            $this->wati_incomplete_registration($user->phone, $user->fullname);
                            $watiSent++;

                            $this->logCronEvent($cronName, 'info', 'Reminder sent for incomplete registration after 2 hours', [
                                'user_id' => $user->id,
                                'email' => $user->email,
                                'phone' => $user->phone,
                                'updated_at' => $userUpdatedAt->toDateTimeString(),
                                'trigger' => '2_hours',
                            ]);
                        }

                        $after1Day = Carbon::now()->subDay()->format('Y-m-d H');
                        if ($after1Day == $userUpdatedAt->format('Y-m-d H')) {
                            $matchedCount++;
                            echo "After 1 day reminder: " . $user->email . ' ' . $user->id;
                            echo "<pre>";

                            $this->email_registration_not_completed($user->fullname, $user->email);
                            $emailSent++;

                            $this->wati_incomplete_registration($user->phone, $user->fullname);
                            $watiSent++;

                            $this->logCronEvent($cronName, 'info', 'Reminder sent for incomplete registration after 1 day', [
                                'user_id' => $user->id,
                                'email' => $user->email,
                                'phone' => $user->phone,
                                'updated_at' => $userUpdatedAt->toDateTimeString(),
                                'trigger' => '1_day',
                            ]);
                        }

                        for ($i = 2; $i <= 6; $i++) {
                            $afterXDay = Carbon::now()->subDays($i)->format('Y-m-d H');
                            if ($afterXDay == $userUpdatedAt->format('Y-m-d H')) {
                                $matchedCount++;
                                echo "After {$i} day(s) reminder: " . $user->email . ' ' . $user->id;
                                echo "<pre>";

                                $this->email_registration_not_completed($user->fullname, $user->email);
                                $emailSent++;

                                $this->wati_incomplete_registration($user->phone, $user->fullname);
                                $watiSent++;

                                $this->logCronEvent($cronName, 'info', "Reminder sent for incomplete registration after {$i} days", [
                                    'user_id' => $user->id,
                                    'email' => $user->email,
                                    'phone' => $user->phone,
                                    'updated_at' => $userUpdatedAt->toDateTimeString(),
                                    'trigger' => $i . '_days',
                                ]);
                            }
                        }
                    } catch (\Throwable $exception) {
                        $this->appendCronError($errors, $cronName, "Failed processing incomplete registration for user ID {$user->id}: {$exception->getMessage()}", [
                            'user_id' => $user->id,
                            'email' => $user->email,
                            'phone' => $user->phone,
                        ]);
                    }
                }
            });
    } catch (\Throwable $exception) {
        $this->appendCronError($errors, $cronName, 'Cron execution failed before completion: ' . $exception->getMessage(), [
            'trace' => $exception->getTraceAsString(),
        ]);
    }

    $summary = [
        'status' => count($errors) > 0 ? 'completed_with_errors' : 'completed',
        'date' => Carbon::now()->format('Y-m-d H:i:s'),
        'processed' => $processedCount,
        'matched' => $matchedCount,
        'email_sent' => $emailSent,
        'wati_sent' => $watiSent,
        'errors' => $errors,
    ];

    $this->logCronEvent($cronName, count($errors) > 0 ? 'warning' : 'info', 'Cron execution finished', $summary);

}


//---------------------------------------------- deu msg config -------------------------------------------------//


    public function due_msg(){
        $cronName = 'due_msg';

        $currentDate = Carbon::now()->format('Y-m-d');
        $processedCount = 0;
        $matchedCount = 0;
        $emailSent = 0;
        $watiSent = 0;
        $errors = [];
        echo $currentDate;
        echo "<pre>";

        $this->logCronEvent($cronName, 'info', 'Cron execution started', [
            'current_date' => $currentDate,
        ]);

        try {
            DB::table('redemption_items')
                ->select([
                    'redemption_items.id',
                    'redemption_items.due_date_start as due_start',
                    'redemption_items.due_date_end as due_end',
                    'redemption_items.status as due_status',
                    'redemption_items.redemption_id as redem_id',
                    'redemption_items.installment_amount as installment_amount',
                    'redemption_items.installment_no as installment_no',
                    'redemptions.user_id as user_id',
                    'redemptions.status as status',
                    'redemptions.plan_id as plan_id',
                    'users.fullname',
                    'users.email',
                    'users.phone',
                    'plans.name as plan_name'
                ])
                ->join('redemptions', 'redemption_items.redemption_id', '=', 'redemptions.id')
                ->join('users', 'redemptions.user_id', '=', 'users.id')
                ->join('plans', 'redemptions.plan_id', '=', 'plans.id')
                ->where('redemption_items.status', 'pending')
                ->where('redemptions.status', '!=', 0)
                ->orderBy('redemption_items.id')
                ->chunk(5, function ($info) use ($cronName, $currentDate, &$processedCount, &$matchedCount, &$emailSent, &$watiSent, &$errors) {
                    foreach ($info as $row) {
                        $processedCount++;

                        try {
                            $dueStart = Carbon::parse($row->due_start);
                            $dueEnd = Carbon::parse($row->due_end);

                            $before15Days = $dueStart->copy()->subDays(15)->format('Y-m-d');
                            if ($currentDate == $before15Days) {
                                $matchedCount++;
                                echo "15 days reminder: " . $row->email . ' ' . $row->id;
                                echo "<pre>";
                                $days = 15;

                                $this->email_before_Days($row->email, $row->installment_no, $row->plan_name, $row->fullname, $dueStart, $days, $row->installment_amount);
                                
                                $emailSent++;

                                $this->wati_due_reminder($row->phone, $row->fullname, $row->installment_no, $row->plan_name, $row->installment_amount, $dueStart);

                                $watiSent++;

                                $this->logCronEvent($cronName, 'info', '15 days due reminder sent', [
                                    'redemption_item_id' => $row->id,
                                    'redemption_id' => $row->redem_id,
                                    'user_id' => $row->user_id,
                                    'email' => $row->email,
                                    'phone' => $row->phone,
                                    'installment_no' => $row->installment_no,
                                    'due_start' => $dueStart->toDateString(),
                                    'due_end' => $dueEnd->toDateString(),
                                ]);
                            }

                            $before7Days = $dueStart->copy()->subDays(7)->format('Y-m-d');
                            if ($currentDate == $before7Days) {
                                $matchedCount++;
                                echo "7 days reminder: " . $row->email . ' ' . $row->id;
                                echo "<pre>";
                                $days = 7;

                                $this->email_before_Days($row->email, $row->installment_no, $row->plan_name, $row->fullname, $dueStart, $days, $row->installment_amount);

                                $emailSent++;

                                $this->wati_due_reminder($row->phone, $row->fullname, $row->installment_no, $row->plan_name, $row->installment_amount, $dueStart);

                                $watiSent++;

                                $this->logCronEvent($cronName, 'info', '7 days due reminder sent', [
                                    'redemption_item_id' => $row->id,
                                    'redemption_id' => $row->redem_id,
                                    'user_id' => $row->user_id,
                                    'email' => $row->email,
                                    'phone' => $row->phone,
                                    'installment_no' => $row->installment_no,
                                    'due_start' => $dueStart->toDateString(),
                                    'due_end' => $dueEnd->toDateString(),
                                ]);
                            }

                            $before3Days = $dueStart->copy()->subDays(3)->format('Y-m-d');
                            if ($currentDate == $before3Days) {
                                $matchedCount++;
                                echo "3 days reminder: " . $row->email . ' ' . $row->id;
                                echo "<pre>";
                                $days = 3;

                                $this->email_before_Days($row->email, $row->installment_no, $row->plan_name, $row->fullname, $dueStart, $days, $row->installment_amount);

                                $emailSent++;

                                $this->wati_due_reminder($row->phone, $row->fullname, $row->installment_no, $row->plan_name, $row->installment_amount, $dueStart);

                                $watiSent++;

                                $this->logCronEvent($cronName, 'info', '3 days due reminder sent', [
                                    'redemption_item_id' => $row->id,
                                    'redemption_id' => $row->redem_id,
                                    'user_id' => $row->user_id,
                                    'email' => $row->email,
                                    'phone' => $row->phone,
                                    'installment_no' => $row->installment_no,
                                    'due_start' => $dueStart->toDateString(),
                                    'due_end' => $dueEnd->toDateString(),
                                ]);
                            }

                            if (Carbon::parse($currentDate)->between($dueStart, $dueEnd)) {
                                $matchedCount++;
                                echo "Due between start and end: " . $row->email . ' ' . $row->id;
                                echo "<pre>";
                                $days = 'same_day';
                                $due_date_end = $dueEnd;

                                $this->email_before_Days($row->email, $row->installment_no, $row->plan_name, $row->fullname, $dueStart, $days, $row->installment_amount, $due_date_end);

                                $emailSent++;

                                $this->wati_due_reminder($row->phone, $row->fullname, $row->installment_no, $row->plan_name, $row->installment_amount, $due_date_end);

                                $watiSent++;

                                $this->logCronEvent($cronName, 'info', 'Same day due reminder sent', [
                                    'redemption_item_id' => $row->id,
                                    'redemption_id' => $row->redem_id,
                                    'user_id' => $row->user_id,
                                    'email' => $row->email,
                                    'phone' => $row->phone,
                                    'installment_no' => $row->installment_no,
                                    'due_start' => $dueStart->toDateString(),
                                    'due_end' => $dueEnd->toDateString(),
                                ]);
                            }

                            $afterDueEnd = $dueEnd->copy()->addDay()->format('Y-m-d');
                            if ($currentDate == $afterDueEnd) {
                                $matchedCount++;
                                echo "1 day after due end: " . $row->email . ' ' . $row->id;
                                echo "<pre>";
                                $days = 'passed';
                                $due_date_end = $dueEnd;

                                $this->email_before_Days($row->email, $row->installment_no, $row->plan_name, $row->fullname, $dueStart, $days, $row->installment_amount, $due_date_end);

                                $emailSent++;

                                $this->wati_over_due($row->phone, $row->fullname, $row->installment_no, $row->plan_name, $row->installment_amount, $due_date_end);

                                $watiSent++;

                                $this->logCronEvent($cronName, 'info', 'Overdue reminder sent after due end', [
                                    'redemption_item_id' => $row->id,
                                    'redemption_id' => $row->redem_id,
                                    'user_id' => $row->user_id,
                                    'email' => $row->email,
                                    'phone' => $row->phone,
                                    'installment_no' => $row->installment_no,
                                    'due_start' => $dueStart->toDateString(),
                                    'due_end' => $dueEnd->toDateString(),
                                ]);
                            }
                        } catch (\Throwable $exception) {
                            $this->appendCronError($errors, $cronName, "Failed processing due reminder for redemption item ID {$row->id}: {$exception->getMessage()}", [
                                'redemption_item_id' => $row->id,
                                'redemption_id' => $row->redem_id,
                                'user_id' => $row->user_id,
                                'email' => $row->email,
                                'phone' => $row->phone,
                            ]);
                        }
                    }
                });
        } catch (\Throwable $exception) {
            $this->appendCronError($errors, $cronName, 'Cron execution failed before completion: ' . $exception->getMessage(), [
                'trace' => $exception->getTraceAsString(),
            ]);
        }

        $summary = [
            'status' => count($errors) > 0 ? 'completed_with_errors' : 'completed',
            'date' => Carbon::now()->format('Y-m-d H:i:s'),
            'processed' => $processedCount,
            'matched' => $matchedCount,
            'email_sent' => $emailSent,
            'wati_sent' => $watiSent,
            'errors' => $errors,
        ];

        $this->logCronEvent($cronName, count($errors) > 0 ? 'warning' : 'info', 'Cron execution finished', $summary);

    }


    public function email_before_Days($email, $installment, $plan, $name, $due_date, $days="", $amount, $due_date_end=""){

        if ($installment == 1) {
            $installment .= 'st';
        } elseif ($installment == 2) {
            $installment .= 'nd';
        } elseif ($installment == 3) {
            $installment .= 'rd';
        } else {
            $installment .= 'th';
        }

        $recipient = $email;
        $subject = "Reminder: Upcoming Payment for Installment Plan $plan";

        if($days != 'same_day' && $days !="" && $due_date_end == ""){
            $due_date = date('Y-m-d', strtotime($due_date));
            // $body = '
            //     <p>Dear '.$name.',</p>
            //     <p>We hope this message finds you well.</p>
            //     <p>This is a friendly reminder that your payment for Installment Plan <strong>'.$plan.'</strong>, Installment No. <strong>'.$installment.'</strong>, is due on <strong>'.$due_date.'</strong>. To help you stay on track, we wanted to remind you '.$days.' days in advance.</p>
            //     <p>Please ensure that your payment is completed on time to avoid any late fees or service interruptions.</p>
            //     <p><strong>Payment Details:</strong></p>
            //     <ul>
            //         <li><strong>Plan Name:</strong> '.$plan.'</li>
            //         <li><strong>Installment No.:</strong> '.$installment.'</li>
            //         <li><strong>Due Date:</strong> '.$due_date.'</li>
            //         <li><strong>Amount:</strong> '.$amount.'</li>
            //     </ul>
            //     <p>If you have any questions or need assistance, please feel free to contact our support team.</p>
            //     <p>Thank you for your prompt attention to this matter.</p>
            //     <p>Best regards,<br>
            //     '.env('COMPANY_NAME').'<br>
            //     Mob: '.env('COMPANY_NUMBER').'</p>
            // ';

            $body = view('frontend.emails.installment_reminder', [
                'email' => $email,
                'installment' => $installment,
                'plan' => $plan,
                'name' => $name,
                'due_date' => $due_date,
                'due_date_end' => $due_date_end,
                'days' => $days,
                'amount' => $amount,
            ])->render();


        } elseif($days == 'same_day' && $due_date_end != "" ){
            $due_date_end = date('Y-m-d', strtotime($due_date_end));
            $due_date = date('Y-m-d', strtotime($due_date));
            // $body = '
            //     <p>Dear '.$name.',</p>
            //     <p>We hope this message finds you well.</p>

            //     <p>This is a friendly reminder that your payment for Installment Plan <strong>'.$plan.'</strong>, Installment No. <strong>'.$installment.'</strong>, is currently due and must be completed by <strong>'.$due_date_end.'</strong>.</p>

            //     <p>Please make your payment as soon as possible to avoid any late fees or interruptions.</p>
            //     <p><strong>Payment Details:</strong></p>
            //     <ul>
            //         <li><strong>Plan Name:</strong> '.$plan.'</li>
            //         <li><strong>Installment No.:</strong> '.$installment.'</li>
            //         <li><strong>Due Date:</strong> '.$due_date.'</li>
            //         <li><strong>Amount:</strong> '.$amount.'</li>
            //     </ul>
            //     <p>If you have any questions or need assistance, please feel free to contact our support team.</p>
            //     <p>Thank you for your prompt attention to this matter.</p>
            //     <p>Best regards,<br>
            //     '.env('COMPANY_NAME').'<br>
            //     Mob: '.env('COMPANY_NUMBER').'</p>
            // ';

            $body = view('frontend.emails.installment_reminder', [
                'email' => $email,
                'installment' => $installment,
                'plan' => $plan,
                'name' => $name,
                'due_date' => $due_date,
                'due_date_end' => $due_date_end,
                'days' => $days,
                'amount' => $amount,
            ])->render();


        } elseif ($days == 'passed' && $due_date_end != ""){
            $due_date_end = date('Y-m-d', strtotime($due_date_end));
            $due_date = date('Y-m-d', strtotime($due_date));
            // $body = '
            //     <p>Dear '.$name.',</p>
            //     <p>We hope this message finds you well.</p>

            //     <p>This is a gentle reminder that your payment for Installment Plan <strong>'.$plan.'</strong>, Installment No. <strong>'.$installment.'</strong>, was due on <strong>'.$due_date_end.'</strong> and is now overdue.</p>

            //     <p>We kindly request that you make the payment as soon as possible to avoid any further penalties or interruptions to your service.</p>

            //     <p>Please make your payment as soon as possible to avoid any late fees or interruptions.</p>
            //     <p><strong>Payment Details:</strong></p>
            //     <ul>
            //         <li><strong>Plan Name:</strong> '.$plan.'</li>
            //         <li><strong>Installment No.:</strong> '.$installment.'</li>
            //         <li><strong>Due Date:</strong> '.$due_date.'</li>
            //         <li><strong>Amount:</strong> '.$amount.'</li>
            //     </ul>
            //     <p>If you have any questions or need assistance, please feel free to contact our support team.</p>
            //     <p>Thank you for your prompt attention to this matter.</p>
            //     <p>Best regards,<br>
            //     '.env('COMPANY_NAME').'<br>
            //     Mob: '.env('COMPANY_NUMBER').'</p>
            // ';

            $body = view('frontend.emails.installment_reminder', [
                'email' => $email,
                'installment' => $installment,
                'plan' => $plan,
                'name' => $name,
                'due_date' => $due_date,
                'due_date_end' => $due_date_end,
                'days' => $days,
                'amount' => $amount,
            ])->render();
        }


        sendEmail($recipient, $subject, $body);
    }

    /**
     * Send closing plan confirmation email with user details, closing details, and installment table.
     *
     * @param string $email Customer email
     * @param string $customerName Customer full name
     * @param string $planName Plan name
     * @param string $closingDate Closing date (Y-m-d)
     * @param string $reasonForClosing Reason/remark for closing
     * @param string $receivedAtClosing Received gold/amount text (e.g. "Gold 2.5 gm at Amount 15000" or "15000")
     * @param string $goldOrProfitColumnLabel Table column label: "Profit Amount" (plan_id 1) or "Reserved Gold (22K)" (plan_id 2)
     * @param array $installmentRows Table rows: [['sr_no','receipt_date','due_date','installment_no','installment_amount','gold_or_profit','payment_type'], ...]
     */
    public function email_close_plan_successful(
        $email,
        $customerName,
        $planName,
        $closingDate,
        $reasonForClosing,
        $receivedAtClosing,
        $goldOrProfitColumnLabel,
        array $installmentRows
    ) {
        $recipient = $email;
        $subject = "We'd Love to Welcome You Back - Re-enroll Today";

        $body = view('frontend.emails.close_plan_success', [
            'customerName'           => $customerName,
            'planName'              => $planName,
            'closingDate'           => $closingDate,
            'reasonForClosing'      => $reasonForClosing,
            'receivedAtClosing'     => $receivedAtClosing,
            'goldOrProfitColumnLabel' => $goldOrProfitColumnLabel,
            'installmentRows'       => $installmentRows,
        ])->render();

        sendEmail($recipient, $subject, $body);
    }

    /**
     * Promotional email after plan closing - encourages new plan purchase.
     */
    public function email_promote_new_plan($email, $customerName, $planName, $daysSinceClosing, $promotionType = '15days')
    {
        $recipient = $email;
        $subject = "We'd Love to Welcome You Back - Re-enroll Today";

        $body = view('frontend.emails.promote_new_plan', [
            'customerName' => $customerName,
            'planName' => $planName,
            'daysSinceClosing' => $daysSinceClosing,
            'promotionType' => $promotionType,
        ])->render();

        sendEmail($recipient, $subject, $body);
    }

    /**
     * SMS promotional message after plan closing.
     */
    public function smsgatewayhub_promote_new_plan($phone, $customerName, $planName, $promotionType = '15days')
    {
        $message = $promotionType === '15days'
            ? "Hi $customerName! It's been 15 days since your plan \"$planName\" closed. Start a new plan today and continue your savings journey! Visit treasure.motiwalajewels.in - Motiwala Jewels"
            : "Hi $customerName! It's been a month since your plan \"$planName\" closed. Don't miss out! Start a new plan now with exclusive benefits. Visit treasure.motiwalajewels.in - Motiwala Jewels";
        
        $msg = rawurlencode($message);
        $phone = '91' . $phone;
        //$this->sms_trigger_smsgatewayhub2($phone, $msg);
    }

    /**
     * WATI promotional message after plan closing.
     * Template: hv_promote_new_plan_15d (for 15 days) or hv_promote_new_plan_30d (for 30 days)
     */
    public function wati_promote_new_plan($phone = null, $name = null, $planName = null, $promotionType = '15days')
    {
        $template_name = $promotionType === '15days' ? 'hv_promote_new_plan_15d' : 'hv_promote_new_plan_30d';
        $dynmice = [
            ['name' => 'name', 'value' => $name ?? 'Customer'],
            ['name' => 'plan_name', 'value' => $planName ?? ''],
        ];
        //return send_Whatsapp_Notification($phone, $template_name, $dynmice);
        return true; // Commented out actual sending for testing purposes
    }

    /**
     * Cron function: Send promotional notifications (email, SMS, WATI) 
     * to customers 15 days and 30 days after plan closing.
     * 
     * Run this daily via cron job.
     * Only queries plans closed within the last month (today to 30 days ago).
     * Calculates dynamically which notification to send (15-day or 30-day).
     * Optimized with chunking to prevent memory/CPU overload.
     * 
     * Access via: /cron_closed_plan_promotional_notifications
     */
    public function closed_plan_promotional_notifications()
    {
        $cronName = 'closed_plan_promotional_notifications';
        $today = Carbon::now();
        $oneMonthAgo = Carbon::now()->subDays(30);
        
        $processedCount = 0;
        $emailSent = 0;
        $smsSent = 0;
        $watiSent = 0;
        $errors = [];

        $this->logCronEvent($cronName, 'info', 'Cron execution started', [
            'today' => $today->toDateString(),
            'window_start' => $oneMonthAgo->toDateString(),
            'window_end' => $today->toDateString(),
        ]);
        
        try {
            DB::table('redemptions')
                ->select([
                    'redemptions.id',
                    'redemptions.user_id',
                    'redemptions.plan_id',
                    'redemptions.closing_date',
                    'users.fullname',
                    'users.email',
                    'users.phone',
                    'plans.name as plan_name'
                ])
                ->join('users', 'redemptions.user_id', '=', 'users.id')
                ->leftJoin('plans', 'redemptions.plan_id', '=', 'plans.id')
                ->where('redemptions.status', 0)
                ->whereNotNull('redemptions.closing_date')
                ->whereBetween('redemptions.closing_date', [$oneMonthAgo->format('Y-m-d'), $today->format('Y-m-d')])
                ->where(function ($query) {
                    $query->whereNotNull('users.email')
                          ->orWhereNotNull('users.phone');
                })
                ->orderBy('redemptions.id')
                ->chunk(50, function ($redemptions) use ($cronName, $today, &$processedCount, &$emailSent, &$smsSent, &$watiSent, &$errors) {
                    foreach ($redemptions as $redemption) {
                        try {
                            $closingDate = Carbon::parse($redemption->closing_date);
                            $daysSinceClosing = $closingDate->diffInDays($today);
                            
                            if ($daysSinceClosing != 15 && $daysSinceClosing != 30) {
                                $this->logCronEvent($cronName, 'info', 'Skipping closed plan promotion because trigger day does not match', [
                                    'redemption_id' => $redemption->id,
                                    'user_id' => $redemption->user_id,
                                    'closing_date' => $closingDate->toDateString(),
                                    'days_since_closing' => $daysSinceClosing,
                                ]);
                                continue;
                            }
                            
                            $processedCount++;
                            $promotionType = $daysSinceClosing == 15 ? '15days' : '30days';
                            $planName = $redemption->plan_name ?? 'Your Plan';
                            $customerName = $redemption->fullname ?? 'Customer';

                            if (!empty($redemption->email)) {
                                $this->email_promote_new_plan(
                                    $redemption->email,
                                    $customerName,
                                    $planName,
                                    $daysSinceClosing,
                                    $promotionType
                                );
                                $emailSent++;
                            }

                            if (!empty($redemption->phone)) {
                                // $this->smsgatewayhub_promote_new_plan(
                                //     $redemption->phone,
                                //     $customerName,
                                //     $planName,
                                //     $promotionType
                                // );
                                // $smsSent++;
                                
                                // $this->wati_promote_new_plan(
                                //     $redemption->phone,
                                //     $customerName,
                                //     $planName,
                                //     $promotionType
                                // );
                                // $watiSent++;
                            }

                            $this->logCronEvent($cronName, 'info', 'Closed plan promotional notification processed', [
                                'redemption_id' => $redemption->id,
                                'user_id' => $redemption->user_id,
                                'plan_id' => $redemption->plan_id,
                                'email' => $redemption->email,
                                'phone' => $redemption->phone,
                                'closing_date' => $closingDate->toDateString(),
                                'days_since_closing' => $daysSinceClosing,
                                'promotion_type' => $promotionType,
                                'email_sent' => !empty($redemption->email),
                                'sms_sent' => false,
                                'wati_sent' => false,
                            ]);

                        } catch (\Throwable $exception) {
                            $this->appendCronError($errors, $cronName, "Error processing redemption ID {$redemption->id}: {$exception->getMessage()}", [
                                'redemption_id' => $redemption->id,
                                'user_id' => $redemption->user_id,
                                'plan_id' => $redemption->plan_id,
                                'email' => $redemption->email,
                                'phone' => $redemption->phone,
                            ]);
                        }
                    }
                });
        } catch (\Throwable $exception) {
            $this->appendCronError($errors, $cronName, 'Cron execution failed before completion: ' . $exception->getMessage(), [
                'trace' => $exception->getTraceAsString(),
            ]);
        }
        
        // Return summary for manual testing
        $result = [
            'status' => count($errors) > 0 ? 'completed_with_errors' : 'completed',
            'date' => $today->format('Y-m-d H:i:s'),
            'processed' => $processedCount,
            'email_sent' => $emailSent,
            'sms_sent' => $smsSent,
            'wati_sent' => $watiSent,
            'errors' => $errors
        ];

        $this->logCronEvent($cronName, count($errors) > 0 ? 'warning' : 'info', 'Cron execution finished', $result);
        
        // If accessed via web route, return JSON response
        if (request()->wantsJson() || request()->is('cron_*')) {
            return response()->json($result);
        }
        
        // Otherwise return formatted output
        return "Promotional Notifications Cron Job Completed\n" .
               "Date: {$result['date']}\n" .
               "Processed: {$result['processed']}\n" .
               "Email Sent: {$result['email_sent']}\n" .
               "SMS Sent: {$result['sms_sent']}\n" .
               "WATI Sent: {$result['wati_sent']}\n" .
               (count($errors) > 0 ? "Errors: " . count($errors) . "\n" : "No errors\n");
    }

    /**
     * Birthday/Anniversary promotional email - wishes happy birthday/anniversary and encourages new plan purchase.
     * @param string $email Customer email
     * @param string $customerName Customer name
     * @param string $type 'birthday' or 'anniversary'
     * @param int|null $age Customer age (for birthday) or years married (for anniversary)
     */
    public function email_birthday_promotion($email, $customerName, $type = 'birthday', $age = null)
    {
        $recipient = $email;
        $subject = $type === 'birthday' 
            ? 'Happy Birthday! 🎉 Special Gift Just for You'
            : 'Happy Anniversary 🎉 Special Gift Just for You';

        $body = view('frontend.emails.birthday_promotion', [
            'customerName' => $customerName,
            'type' => $type,
            'age' => $age,
        ])->render();

        sendEmail($recipient, $subject, $body);
    }

    /**
     * SMS birthday/anniversary promotional message.
     */
    public function smsgatewayhub_birthday_promotion($phone, $customerName, $type = 'birthday')
    {
        if ($type === 'birthday') {
            $message = "🎉 Happy Birthday $customerName! 🎂 🎉 Wishing you a year filled with happiness, success, and beautiful new beginnings. To make your day even more special, we're inviting you to re-enroll in our scheme and enjoy exclusive birthday benefits created just for valued members like you. Celebrate your new year with fresh opportunities and exciting rewards. 🎁 Celebrate Your Day, Secure Your Future! Reconnect today and make this birthday truly rewarding. - Motiwala Jewels";
        } else {
            $message = "🎉 Happy Anniversary $customerName! 🎉 Wishing you a year filled with happiness, success, and beautiful new beginnings. To make your day even more special, we're inviting you to re-enroll in our scheme and enjoy exclusive anniversary benefits created just for valued members like you. Celebrate your new year with fresh opportunities and exciting rewards. 🎁 Celebrate Your Day, Secure Your Future! Reconnect today and make this anniversary truly rewarding. - Motiwala Jewels";
        }
        $msg = rawurlencode($message);
        $phone = '91' . $phone;
        $this->sms_trigger_smsgatewayhub2($phone, $msg);
    }

    /**
     * WATI birthday/anniversary promotional message.
     * Template: hv_birthday_promotion (for birthday) or hv_anniversary_promotion (for anniversary)
     */
    public function wati_birthday_promotion($phone = null, $name = null, $type = 'birthday')
    {
        $template_name = $type === 'birthday' ? 'hv_birthday_promotion' : 'hv_anniversary_promotion';
        $dynmice = [
            ['name' => 'name', 'value' => $name ?? 'Customer'],
        ];
        return send_Whatsapp_Notification($phone, $template_name, $dynmice);
    }

    /**
     * Cron function: Send birthday/anniversary wishes and promotional notifications (email, SMS, WATI)
     * to customers on their birthday or marriage anniversary.
     * 
     * Run this daily via cron job.
     * Queries users with birthdays or marriage anniversaries matching today's date (month and day).
     * Handles leap year birthdays (Feb 29) gracefully.
     * Optimized with chunking to prevent memory/CPU overload.
     * 
     * Access via: /cron_birthday_notifications
     */
    public function birthday_notifications()
    {
        $cronName = 'birthday_notifications';
        $today = Carbon::now();
        $todayMonth = $today->format('m');
        $todayDay = $today->format('d');
        
        $processedCount = 0;
        $emailSent = 0;
        $smsSent = 0;
        $watiSent = 0;
        $errors = [];

        $this->logCronEvent($cronName, 'info', 'Cron execution started', [
            'today' => $today->toDateString(),
            'today_month' => $todayMonth,
            'today_day' => $todayDay,
        ]);
        
        try {
            $this->processBirthdayNotifications($today, $todayMonth, $todayDay, $processedCount, $emailSent, $smsSent, $watiSent, $errors);
            $this->processAnniversaryNotifications($today, $todayMonth, $todayDay, $processedCount, $emailSent, $smsSent, $watiSent, $errors);
        } catch (\Throwable $exception) {
            $this->appendCronError($errors, $cronName, 'Cron execution failed before completion: ' . $exception->getMessage(), [
                'trace' => $exception->getTraceAsString(),
            ]);
        }
        
        // Return summary for manual testing
        $result = [
            'status' => count($errors) > 0 ? 'completed_with_errors' : 'completed',
            'date' => $today->format('Y-m-d H:i:s'),
            'processed' => $processedCount,
            'email_sent' => $emailSent,
            'sms_sent' => $smsSent,
            'wati_sent' => $watiSent,
            'errors' => $errors
        ];

        $this->logCronEvent($cronName, count($errors) > 0 ? 'warning' : 'info', 'Cron execution finished', $result);
        
        // If accessed via web route, return JSON response
        if (request()->wantsJson() || request()->is('cron_*')) {
            return response()->json($result);
        }
        
        // Otherwise return formatted output
        return "Birthday/Anniversary Notifications Cron Job Completed\n" .
               "Date: {$result['date']}\n" .
               "Processed: {$result['processed']}\n" .
               "Email Sent: {$result['email_sent']}\n" .
               "SMS Sent: {$result['sms_sent']}\n" .
               "WATI Sent: {$result['wati_sent']}\n" .
               (count($errors) > 0 ? "Errors: " . count($errors) . "\n" : "No errors\n");
    }

    /**
     * Process birthday notifications.
     */
    protected function processBirthdayNotifications($today, $todayMonth, $todayDay, &$processedCount, &$emailSent, &$smsSent, &$watiSent, &$errors)
    {
        $cronName = 'birthday_notifications';

        DB::table('users')
            ->select([
                'users.id',
                'users.fullname',
                'users.email',
                'users.phone',
                'userdetails.dob'
            ])
            ->join('userdetails', 'users.id', '=', 'userdetails.user_id')
            ->whereNotNull('userdetails.dob')
            ->where(function ($query) use ($todayMonth, $todayDay, $today) {
                $query->whereRaw("MONTH(userdetails.dob) = ?", [$todayMonth])
                      ->whereRaw("DAY(userdetails.dob) = ?", [$todayDay]);
                
                if ($todayMonth == '02' && $todayDay == '28' && !$today->isLeapYear()) {
                    $query->orWhere(function ($q) {
                        $q->whereRaw("MONTH(userdetails.dob) = 02")
                          ->whereRaw("DAY(userdetails.dob) = 29");
                    });
                }
            })
            ->where(function ($query) {
                $query->whereNotNull('users.email')
                      ->orWhereNotNull('users.phone');
            })
            ->where('users.role_id', 0)
            ->orderBy('users.id')
            ->chunk(50, function ($users) use ($cronName, $today, &$processedCount, &$emailSent, &$smsSent, &$watiSent, &$errors) {
                foreach ($users as $user) {
                    try {
                        $dob = Carbon::parse($user->dob);
                        $age = $dob->diffInYears($today);
                        $customerName = $user->fullname ?? 'Customer';
                        
                        $processedCount++;

                        if (!empty($user->email)) {
                            $this->email_birthday_promotion(
                                $user->email,
                                $customerName,
                                'birthday',
                                $age
                            );
                            $emailSent++;
                        }

                        if (!empty($user->phone)) {
                            // $this->smsgatewayhub_birthday_promotion(
                            //     $user->phone,
                            //     $customerName,
                            //     'birthday'
                            // );
                            // $smsSent++;
                            
                            // $this->wati_birthday_promotion(
                            //     $user->phone,
                            //     $customerName,
                            //     'birthday'
                            // );
                            // $watiSent++;
                        }

                        $this->logCronEvent($cronName, 'info', 'Birthday notification processed', [
                            'user_id' => $user->id,
                            'email' => $user->email,
                            'phone' => $user->phone,
                            'dob' => $dob->toDateString(),
                            'age' => $age,
                            'email_sent' => !empty($user->email),
                            'sms_sent' => false,
                            'wati_sent' => false,
                            'notification_type' => 'birthday',
                        ]);

                    } catch (\Throwable $exception) {
                        $this->appendCronError($errors, $cronName, "Error processing birthday for user ID {$user->id}: {$exception->getMessage()}", [
                            'user_id' => $user->id,
                            'email' => $user->email,
                            'phone' => $user->phone,
                        ]);
                    }
                }
            });
    }

    /**
     * Process marriage anniversary notifications.
     */
    protected function processAnniversaryNotifications($today, $todayMonth, $todayDay, &$processedCount, &$emailSent, &$smsSent, &$watiSent, &$errors)
    {
        $cronName = 'birthday_notifications';

        DB::table('users')
            ->select([
                'users.id',
                'users.fullname',
                'users.email',
                'users.phone',
                'userdetails.marriage_date'
            ])
            ->join('userdetails', 'users.id', '=', 'userdetails.user_id')
            ->whereNotNull('userdetails.marriage_date')
            ->whereRaw("MONTH(userdetails.marriage_date) = ?", [$todayMonth])
            ->whereRaw("DAY(userdetails.marriage_date) = ?", [$todayDay])
            ->where(function ($query) {
                $query->whereNotNull('users.email')
                      ->orWhereNotNull('users.phone');
            })
            ->where('users.role_id', 0)
            ->orderBy('users.id')
            ->chunk(50, function ($users) use ($cronName, $today, &$processedCount, &$emailSent, &$smsSent, &$watiSent, &$errors) {
                foreach ($users as $user) {
                    try {
                        $marriageDate = Carbon::parse($user->marriage_date);
                        $yearsMarried = $marriageDate->diffInYears($today);
                        $customerName = $user->fullname ?? 'Customer';
                        
                        $processedCount++;

                        if (!empty($user->email)) {
                            $this->email_birthday_promotion(
                                $user->email,
                                $customerName,
                                'anniversary',
                                $yearsMarried
                            );
                            $emailSent++;
                        }

                        if (!empty($user->phone)) {
                            // $this->smsgatewayhub_birthday_promotion(
                            //     $user->phone,
                            //     $customerName,
                            //     'anniversary'
                            // );
                            // $smsSent++;
                            
                            // $this->wati_birthday_promotion(
                            //     $user->phone,
                            //     $customerName,
                            //     'anniversary'
                            // );
                            // $watiSent++;
                        }

                        $this->logCronEvent($cronName, 'info', 'Anniversary notification processed', [
                            'user_id' => $user->id,
                            'email' => $user->email,
                            'phone' => $user->phone,
                            'marriage_date' => $marriageDate->toDateString(),
                            'years_married' => $yearsMarried,
                            'email_sent' => !empty($user->email),
                            'sms_sent' => false,
                            'wati_sent' => false,
                            'notification_type' => 'anniversary',
                        ]);

                    } catch (\Throwable $exception) {
                        $this->appendCronError($errors, $cronName, "Error processing anniversary for user ID {$user->id}: {$exception->getMessage()}", [
                            'user_id' => $user->id,
                            'email' => $user->email,
                            'phone' => $user->phone,
                        ]);
                    }
                }
            });
    }
    
    

}
