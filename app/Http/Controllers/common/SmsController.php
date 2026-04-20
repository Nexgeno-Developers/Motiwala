<?php

namespace App\Http\Controllers\Common;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;


class SmsController extends Controller
{
    private const SMS_GATEWAY_TIMEOUT_SECONDS = 20;
    private const SMS_GATEWAY_CONNECT_TIMEOUT_SECONDS = 10;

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
    // Get the current date and time
    $currentDateTime = Carbon::now()->format('Y-m-d H');
    echo $currentDateTime;
    echo "<pre>";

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
        ->chunk(5, function ($users) use ($currentDateTime) {
            foreach ($users as $user) {

                // 2 hours before the current time
                $after2Hr = Carbon::now()->subHours(2)->format('Y-m-d H');
                // echo $after2Hr;
                // echo "<pre>";
                // echo Carbon::parse($user->updated_at)->format('Y-m-d H');
                // echo "<pre>";
                // echo $user->id;
                // echo "<pre>";

                if ($after2Hr == Carbon::parse($user->updated_at)->addHours(2)->format('Y-m-d H')) {
                    echo "2 hours after: " . $user->email . ' ' . $user->id;
                    echo "<pre>";


                    $this->email_registration_not_completed($user->fullname, $user->email);
                    $this->wati_incomplete_registration($user->phone, $user->fullname);
                }

                // 1 day before the current time
                $after1Day = Carbon::now()->subDay(1)->format('Y-m-d H');
                if ($after1Day == Carbon::parse($user->updated_at)->format('Y-m-d H')) {
                    echo "After 1 day reminder: " . $user->email . ' ' . $user->id;
                    echo "<pre>";

                    $this->email_registration_not_completed($user->fullname, $user->email);
                    $this->wati_incomplete_registration($user->phone, $user->fullname);
                }


                for ($i = 2; $i <= 6; $i++) {
                    $afterXDay = Carbon::now()->subDays($i)->format('Y-m-d H');
                    if ($afterXDay == Carbon::parse($user->updated_at)->format('Y-m-d H')) {
                        echo "After {$i} day(s) reminder: " . $user->email . ' ' . $user->id;
                        echo "<pre>";
                
                        $this->email_registration_not_completed($user->fullname, $user->email);
                        $this->wati_incomplete_registration($user->phone, $user->fullname);
                    }
                }


            }
        });
}


//---------------------------------------------- deu msg config -------------------------------------------------//


    public function due_msg(){

        $currentDate = Carbon::now()->format('Y-m-d');
        echo $currentDate;
        echo "<pre>";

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
            ->chunk(5, function ($info) use ($currentDate) {
                foreach ($info as $row) {
                    $dueStart = Carbon::parse($row->due_start);
                    $dueEnd = Carbon::parse($row->due_end);


                    // 15 days before due date start
                    $before15Days = $dueStart->copy()->subDays(15)->format('Y-m-d');
                    if ($currentDate == $before15Days) {
                        echo "15 days reminder: " . $row->email . ' ' . $row->id;
                        echo "<pre>";
                        $days = 15;
                        $this->email_before_Days($row->email, $row->installment_no, $row->plan_name, $row->fullname, $dueStart, $days, $row->installment_amount);

                        $this->wati_due_reminder($row->phone, $row->fullname, $row->installment_no, $row->plan_name, $row->installment_amount, $dueStart);
                    }

                    // 7 days before due date start
                    $before7Days = $dueStart->copy()->subDays(7)->format('Y-m-d');
                    if ($currentDate == $before7Days) {
                        echo "7 days reminder: " . $row->email . ' ' . $row->id;
                        echo "<pre>";
                        $days = 7;
                        $this->email_before_Days($row->email, $row->installment_no, $row->plan_name, $row->fullname, $dueStart, $days, $row->installment_amount);

                        $this->wati_due_reminder($row->phone, $row->fullname, $row->installment_no, $row->plan_name, $row->installment_amount, $dueStart);
                    }

                    // 3 days before due date start
                    $before3Days = $dueStart->copy()->subDays(3)->format('Y-m-d');
                    if ($currentDate == $before3Days) {
                        echo "3 days reminder: " . $row->email . ' ' . $row->id;
                        echo "<pre>";
                        $days = 3;
                        $this->email_before_Days($row->email, $row->installment_no, $row->plan_name, $row->fullname, $dueStart, $days, $row->installment_amount);

                        $this->wati_due_reminder($row->phone, $row->fullname, $row->installment_no, $row->plan_name, $row->installment_amount, $dueStart);
                    }

                    // Between due date start and end
                    if (Carbon::parse($currentDate)->between($dueStart, $dueEnd)) {
                        echo "Due between start and end: " . $row->email . ' ' . $row->id;
                        echo "<pre>";
                        $days = 'same_day';
                        $due_date_end = $dueEnd;
                        $this->email_before_Days($row->email, $row->installment_no, $row->plan_name, $row->fullname, $dueStart, $days, $row->installment_amount, $due_date_end);

                        $this->wati_due_reminder($row->phone, $row->fullname, $row->installment_no, $row->plan_name, $row->installment_amount, $due_date_end);
                    }

                    // 1 day after due date end
                    $afterDueEnd = $dueEnd->copy()->addDay()->format('Y-m-d');
                    if ($currentDate == $afterDueEnd) {
                        echo "1 day after due end: " . $row->email . ' ' . $row->id;
                        echo "<pre>";
                        $days = 'passed';
                        $due_date_end = $dueEnd;

                        $this->email_before_Days($row->email, $row->installment_no, $row->plan_name, $row->fullname, $dueStart, $days, $row->installment_amount, $due_date_end);

                        $this->wati_over_due($row->phone, $row->fullname, $row->installment_no, $row->plan_name, $row->installment_amount, $due_date_end);
                    }
                }
            });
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
        $today = Carbon::now();
        $oneMonthAgo = Carbon::now()->subDays(30);
        
        $processedCount = 0;
        $emailSent = 0;
        $smsSent = 0;
        $watiSent = 0;
        $errors = [];
        
        // Only query plans closed within the last month (from today to 30 days ago)
        // This ensures we only process recent closed plans, not all historical data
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
            ->where('redemptions.status', 0) // Closed plans only
            ->whereNotNull('redemptions.closing_date')
            ->whereBetween('redemptions.closing_date', [$oneMonthAgo->format('Y-m-d'), $today->format('Y-m-d')])
            ->where(function ($query) {
                // Must have at least email or phone
                $query->whereNotNull('users.email')
                      ->orWhereNotNull('users.phone');
            })
            ->orderBy('redemptions.id')
            ->chunk(50, function ($redemptions) use ($today, &$processedCount, &$emailSent, &$smsSent, &$watiSent, &$errors) {
                foreach ($redemptions as $redemption) {
                    try {
                        $closingDate = Carbon::parse($redemption->closing_date);
                        $daysSinceClosing = $closingDate->diffInDays($today);
                        
                        // Only send notifications on exact 15th or 30th day
                        // Since cron runs daily, this ensures each notification is sent only once
                        if ($daysSinceClosing != 15 && $daysSinceClosing != 30) {
                            var_dump("Skipping redemption ID {$redemption->id} - closed {$daysSinceClosing} days ago");
                            continue;
                        }
                        
                        $processedCount++;
                        $promotionType = $daysSinceClosing == 15 ? '15days' : '30days';
                        $planName = $redemption->plan_name ?? 'Your Plan';
                        $customerName = $redemption->fullname ?? 'Customer';

                        // Send email if available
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

                        // Send SMS and WATI if phone available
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

                    } catch (\Exception $e) {
                        // Log error but continue processing other records
                        $errors[] = "Error processing redemption ID {$redemption->id}: " . $e->getMessage();
                        continue;
                    }
                }
            });
        
        // Return summary for manual testing
        $result = [
            'status' => 'completed',
            'date' => $today->format('Y-m-d H:i:s'),
            'processed' => $processedCount,
            'email_sent' => $emailSent,
            'sms_sent' => $smsSent,
            'wati_sent' => $watiSent,
            'errors' => $errors
        ];
        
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
        $today = Carbon::now();
        $todayMonth = $today->format('m');
        $todayDay = $today->format('d');
        
        $processedCount = 0;
        $emailSent = 0;
        $smsSent = 0;
        $watiSent = 0;
        $errors = [];
        
        // Process birthdays
        $this->processBirthdayNotifications($today, $todayMonth, $todayDay, $processedCount, $emailSent, $smsSent, $watiSent, $errors);
        
        // Process marriage anniversaries
        $this->processAnniversaryNotifications($today, $todayMonth, $todayDay, $processedCount, $emailSent, $smsSent, $watiSent, $errors);
        
        // Return summary for manual testing
        $result = [
            'status' => 'completed',
            'date' => $today->format('Y-m-d H:i:s'),
            'processed' => $processedCount,
            'email_sent' => $emailSent,
            'sms_sent' => $smsSent,
            'wati_sent' => $watiSent,
            'errors' => $errors
        ];
        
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
                // Match month and day
                $query->whereRaw("MONTH(userdetails.dob) = ?", [$todayMonth])
                      ->whereRaw("DAY(userdetails.dob) = ?", [$todayDay]);
                
                // Handle leap year birthdays (Feb 29) - if today is Feb 28 and not a leap year,
                // also send to people born on Feb 29
                if ($todayMonth == '02' && $todayDay == '28' && !$today->isLeapYear()) {
                    $query->orWhere(function ($q) {
                        $q->whereRaw("MONTH(userdetails.dob) = 02")
                          ->whereRaw("DAY(userdetails.dob) = 29");
                    });
                }
            })
            ->where(function ($query) {
                // Must have at least email or phone
                $query->whereNotNull('users.email')
                      ->orWhereNotNull('users.phone');
            })
            ->where('users.role_id', 0) // Only customers, not admins
            ->orderBy('users.id')
            ->chunk(50, function ($users) use ($today, &$processedCount, &$emailSent, &$smsSent, &$watiSent, &$errors) {
                foreach ($users as $user) {
                    try {
                        $dob = Carbon::parse($user->dob);
                        $age = $dob->diffInYears($today);
                        $customerName = $user->fullname ?? 'Customer';
                        
                        $processedCount++;

                        // Send email if available
                        if (!empty($user->email)) {
                            $this->email_birthday_promotion(
                                $user->email,
                                $customerName,
                                'birthday',
                                $age
                            );
                            $emailSent++;
                        }

                        // Send SMS and WATI if phone available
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

                    } catch (\Exception $e) {
                        $errors[] = "Error processing birthday for user ID {$user->id}: " . $e->getMessage();
                        continue;
                    }
                }
            });
    }

    /**
     * Process marriage anniversary notifications.
     */
    protected function processAnniversaryNotifications($today, $todayMonth, $todayDay, &$processedCount, &$emailSent, &$smsSent, &$watiSent, &$errors)
    {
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
                // Must have at least email or phone
                $query->whereNotNull('users.email')
                      ->orWhereNotNull('users.phone');
            })
            ->where('users.role_id', 0) // Only customers, not admins
            ->orderBy('users.id')
            ->chunk(50, function ($users) use ($today, &$processedCount, &$emailSent, &$smsSent, &$watiSent, &$errors) {
                foreach ($users as $user) {
                    try {
                        $marriageDate = Carbon::parse($user->marriage_date);
                        $yearsMarried = $marriageDate->diffInYears($today);
                        $customerName = $user->fullname ?? 'Customer';
                        
                        $processedCount++;

                        // Send email if available
                        if (!empty($user->email)) {
                            $this->email_birthday_promotion(
                                $user->email,
                                $customerName,
                                'anniversary',
                                $yearsMarried
                            );
                            $emailSent++;
                        }

                        // Send SMS and WATI if phone available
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

                    } catch (\Exception $e) {
                        $errors[] = "Error processing anniversary for user ID {$user->id}: " . $e->getMessage();
                        continue;
                    }
                }
            });
    }
    
    

}
