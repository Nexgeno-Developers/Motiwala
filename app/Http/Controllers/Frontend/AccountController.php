<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;


use App\Models\User;
use Illuminate\Support\Facades\Mail;

use Carbon\Carbon;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Common\AadharController;

use App\Http\Controllers\Common\EsignAadharController;
use App\Http\Controllers\Common\SmsController;

use Dompdf\Dompdf;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Crypt;



use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Support\PaymentLog;
use App\Jobs\SendPaymentNotifications;

class AccountController extends Controller
{
    private function firstMessage($message): string
    {
        if (is_array($message)) {
            $first = reset($message);
            return is_string($first) ? $first : 'Please check the entered details and try again.';
        }

        return is_string($message) && $message !== '' ? $message : 'Please try again.';
    }

    private function paymentTypeLabel(?string $paymentType): string
    {
        return match ($paymentType) {
            'payu' => 'PayU',
            'cashpay' => 'Cash Pay',
            'upipay' => 'UPI',
            'checkpay' => 'Check Pay',
            default => 'NA',
        };
    }

    private function renderPaymentFailure(string $errorMessage, array $data = [], int $tempUserId = 0)
    {
        $data = array_merge([
            'status' => 'unknown',
            'txnid' => '',
        ], $data);

        if ($tempUserId > 0) {
            Session::put('step', 12);
            Session::put('temp_user_id', $tempUserId);
        }

        return view('frontend.payumoney.fail', [
            'errorMessage' => $errorMessage,
            'data' => $data,
            'temp_user_id' => $tempUserId,
        ]);
    }

    private function getPayuSuccessRedirectUrl(string $flow, string $txnid): string
    {
        if ($flow === 'installment') {
            return route('payumoney.success.installment', [
                'txnid' => $txnid,
                'status' => 'success',
            ]);
        }

        return route('payumoney.success', [
            'txnid' => $txnid,
            'status' => 'success',
        ]);
    }

    private function recoverPayuSuccessByTxnid(string $txnid): bool
    {
        $alreadyPaid = DB::table('transactions')
            ->where('payment_id', $txnid)
            ->where('payment_status', 'paid')
            ->exists();

        if ($alreadyPaid) {
            return true;
        }

        try {
            $verifyResponse = $this->verifyPayuPayment($txnid);
        } catch (\Throwable $e) {
            PaymentLog::exception('payu.recovery.verify_payment_failed', $e, [
                'payment_id' => $txnid,
            ]);

            return false;
        }

        $details = $this->extractPayuTransactionDetails($verifyResponse, $txnid);
        if (!$details) {
            return false;
        }

        $status = strtolower((string) ($details['status'] ?? ''));
        $unmappedStatus = strtolower((string) ($details['unmappedstatus'] ?? ''));
        $isSuccess = $status === 'success' || $unmappedStatus === 'captured';

        if (!$isSuccess) {
            PaymentLog::info('payu.recovery.not_successful', [
                'payment_id' => $txnid,
                'status' => $status,
                'unmappedstatus' => $unmappedStatus,
            ]);

            return false;
        }

        $udf1 = (string) ($details['udf1'] ?? '');
        $udf2 = (string) ($details['udf2'] ?? '');
        if ($udf2 === '') {
            $udf2 = 'treasure';
        }

        $webhookPayload = array_merge([
            'merchantTransactionId' => $txnid,
            'udf1' => $udf1,
            'udf2' => $udf2,
        ], $details);

        $webhookRequest = Request::create('/webhook_pum_success', 'POST', $webhookPayload);

        try {
            $result = $this->webhook_pum_success($webhookRequest);
        } catch (\Throwable $e) {
            PaymentLog::exception('payu.recovery.webhook_replay_failed', $e, [
                'payment_id' => $txnid,
            ]);

            return false;
        }

        $recovered = $result === 'success' || DB::table('transactions')
            ->where('payment_id', $txnid)
            ->where('payment_status', 'paid')
            ->exists();

        PaymentLog::info('payu.recovery.completed', [
            'payment_id' => $txnid,
            'recovered' => $recovered,
            'webhook_result' => $result,
        ]);

        return $recovered;
    }

    public function pollPayuPaymentStatus(Request $request)
    {
        $validated = $request->validate([
            'txnid' => 'required|string|max:100',
            'flow' => 'required|in:registration,installment',
        ]);

        $txnid = (string) $validated['txnid'];
        $flow = (string) $validated['flow'];

        $transaction = DB::table('transactions')
            ->where('payment_id', $txnid)
            ->where('payment_status', 'paid')
            ->first(['id']);

        if ($transaction) {
            return response()->json([
                'status' => 'success',
                'redirect_url' => $this->getPayuSuccessRedirectUrl($flow, $txnid),
            ]);
        }

        $tempTransaction = DB::table('temp_transactions')
            ->where('payment_id', $txnid)
            ->first(['id', 'payment_status']);

        if (!$tempTransaction) {
            $recovered = $this->recoverPayuSuccessByTxnid($txnid);

            if ($recovered) {
                return response()->json([
                    'status' => 'success',
                    'redirect_url' => $this->getPayuSuccessRedirectUrl($flow, $txnid),
                ]);
            }

            return response()->json([
                'status' => 'pending',
                'recovery_checked' => true,
            ]);
        }

        // if (($tempTransaction->payment_status ?? '') === 'paid') {
        //     return response()->json([
        //         'status' => 'success',
        //         'redirect_url' => $this->getPayuSuccessRedirectUrl($flow, $txnid),
        //     ]);
        // }

        return response()->json([
            'status' => 'pending',
            'recovery_checked' => false,
        ]);
    }



    /*------------------------------ Login Logout Function -------------------------------------------------*/

    public function customer_login(Request $request)
    {

        // Validating the request data
        $validator = Validator::make($request->all(), [
            'phone' => 'required|regex:/^\d{10}$/',
            'password' => 'required',
        ]);

        // Checking if validation fails
        if ($validator->fails()) {
            $errors = $validator->errors()->all();

            return response()->json([
                'status' => 'error',
                'message' => $errors
            ], 200);
        }



        $authenticated = Auth::guard('web')->attempt($request->only(['phone', 'password']));
        if ($authenticated) {
            // session()->forget(['step', 'otp_timestamp', 'phone', 'temp_user_id', 'otp', 'aadhar_no', 'payment']);


            // $user = DB::table('users')->where('phone', $request->input('phone'))->first();

            $user = DB::table('users')
                ->join('userdetails', 'userdetails.user_id', '=', 'users.id')
                ->where('users.phone', $request->input('phone'))
                ->select('users.*', 'userdetails.esign')
                ->first();

            if ($user) {
                if (is_null($user->status)) {
                    // Session::flush();

                    // if($user->step == 8){
                        
                    //     $step = !is_null($user->esign) ? 12 : 8;

                    // } else {
                    //     $step = $user->step + 1;
                    // }
            
                    // Session::put('temp_user_id', $user->id);
                    // Session::put('step', $step);
            
                    return response()->json([
                        'status' => 'incomplete',
                        'message' => 'Unable to log in. Please complete the registration process first.'
                    ], 200);
                }
            }
    
            Session::forget(['step', 'otp_timestamp', 'phone', 'temp_user_id', 'otp', 'aadhar_no', 'payment']);
            $request->session()->regenerate();
            Session::put('user_id', auth()->user()->id);

            return response()->json([
                'status' => 'success',
                'message' => 'Successfully logged in'
            ], 200);
        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid credentials'
            ], 200);
        }
    }

    public function customer_logout()
    {
        Auth::guard('web')->logout();
        Session()->flush();
        return redirect()->route('index');
    }

/*------------------------------ Login Logout Function -------------------------------------------------*/


/*------------------------------ other inner Function -------------------------------------------------*/


    public function link_account()
    {
        return view('frontend.pages.admin.link_account.index');
    }

    public function cancel_ach_si()
    {
        return view('frontend.pages.admin.cancel_ach_si.index');
    }

    public function get_si_account_nos()
    {
        return view('frontend.pages.admin.get_si_account_nos.index');
    }

    public function my_accounts()
    {
        return view('frontend.pages.admin.my_accounts.index');
    }

    public function new_plan_purchase()
    {
        return view('frontend.pages.admin.new_plan_purchase.index');
    }

    /**
     * Auto-login user and redirect to new plan purchase page.
     * Used when user with existing plan wants to purchase a new plan.
     */
    public function auto_login_redirect(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid request'
            ], 200);
        }

        $user = User::find($request->user_id);
        
        if (!$user) {
            return response()->json([
                'status' => 'error',
                'message' => 'User not found'
            ], 200);
        }

        // Auto-login the user
        Auth::guard('web')->login($user);
        Session::put('user_id', $user->id);
        
        // Clear any enrollment session data
        session()->forget(['step', 'otp_timestamp', 'phone', 'temp_user_id', 'otp', 'aadhar_no']);

        return response()->json([
            'status' => 'success',
            'message' => 'Login successful',
            'redirect_url' => route('account.new.plan.page')
        ], 200);
    }

    public function pay_installments(){

        $info = DB::table('redemptions')
        ->select('redemptions.id','redemptions.plan_id','redemptions.created_at','redemptions.maturity_date_start','redemptions.status','plans.name as plan_name')
        ->leftJoin('plans', 'redemptions.plan_id', '=', 'plans.id')
        ->where('redemptions.user_id', Session::get('user_id'))
        ->orderBy('redemptions.id', 'desc')
        ->get();

        return view('frontend.pages.admin.pay_installments_list.index', compact('info'));
    }

    public function pay_installment($id)
    {

        $info = DB::table('users')
            ->select([
                'redemptions.id',
                'redemptions.installment_amount as initial_installment_amount',
                'users.created_at',
                'redemptions.plan_id',
                'users.installment_amount',
                'plans.name',
                'plans.installment_period',
                'redemptions.maturity_date_start',
                'redemptions.maturity_date_end',
                'redemptions.plan_id as close_planid',

                'redemptions.status',
                'redemptions.closing_remark',
                'redemptions.closing_date',
                'redemptions.created_at as redemptions_created_at',
                'redemptions.id as redemptions_id',
            ])
            ->join('redemptions', 'users.id', '=', 'redemptions.user_id')
            ->join('plans', 'redemptions.plan_id', '=', 'plans.id')
            // ->where('redemptions.status', 1)
            ->where('users.id', Session::get('user_id'))
            ->where('redemptions.id', $id)
            // ->orderBy('redemptions.id', 'desc')
            ->get()->first();

        $transactions = DB::table('transactions')->where('user_id', Session::get('user_id'))->get();

        $redemption_items = DB::table('redemption_items')->where('redemption_id', $info->id)->get();

        return view('frontend.pages.admin.pay_installment.index', compact('info', 'transactions', 'redemption_items'));
    }

    public function pay_installment_receipt($id)
    {
        $userId = Session::get('user_id') ?? auth()->id();

        abort_if(! $userId, 403);

        $receipt = DB::table('redemption_items as ri')
            ->join('redemptions as r', 'ri.redemption_id', '=', 'r.id')
            ->join('plans as p', 'r.plan_id', '=', 'p.id')
            ->join('users as u', 'r.user_id', '=', 'u.id')
            ->leftJoin('transactions as t', 'ri.transaction_id', '=', 't.id')
            ->where('ri.id', $id)
            ->where('r.user_id', $userId)
            ->where('ri.status', 'paid')
            ->select([
                'ri.id',
                'ri.installment_no',
                'ri.installment_amount',
                'ri.receivable_amount',
                'ri.receivable_gold',
                'ri.receipt_date',
                'ri.due_date_start',
                'ri.due_date_end',
                'ri.remarks',
                'ri.status as installment_status',
                'r.id as redemption_id',
                'r.plan_id',
                'r.status as redemption_status',
                'r.created_at as enrollment_date',
                'r.maturity_date_start',
                'p.name as plan_name',
                'p.installment_period',
                'u.fullname',
                'u.email',
                'u.phone',
                't.payment_id',
                't.payment_amount',
                't.payment_type',
                't.payment_status',
                't.created_at as transaction_created_at',
            ])
            ->first();

        abort_if(! $receipt, 404);

        $logoBase64 = null;
        $logoPath = public_path('assets/frontend/images/logo.png');
        if (file_exists($logoPath)) {
            $logoExtension = pathinfo($logoPath, PATHINFO_EXTENSION);
            $logoBase64 = 'data:image/' . $logoExtension . ';base64,' . base64_encode(file_get_contents($logoPath));
        }

        $html = View::make('frontend.pages.admin.pay_installment.receipt_pdf', [
            'receipt' => $receipt,
            'receiptNumber' => 'REC-' . str_pad((string) $receipt->id, 6, '0', STR_PAD_LEFT),
            'accountNumber' => account_no($receipt->redemption_id, date('d-m-Y', strtotime($receipt->enrollment_date))),
            'paymentTypeLabel' => $this->paymentTypeLabel($receipt->payment_type),
            'companyName' => env('COMPANY_NAME', 'Motiwala Jewels Gold and Diamonds Pvt Ltd'),
            // 'companyEmail' => get_settings('email') ?? '',
            // 'companyPhone' => get_settings('mobile') ?? '',
            // 'companyAddress' => get_settings('mumbai_address') ?? '',
            'logoBase64' => $logoBase64,
        ])->render();

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="installment-receipt-' . ($receipt->payment_id ?: $receipt->id) . '.pdf"',
        ]);
    }

    public function installments(Request $request)
    {
        $redemption_items_id = $request->input('id');

        $redemption_items = DB::table('redemption_items')->where('id', $redemption_items_id)->first();

        if (! $redemption_items) {
            PaymentLog::warning('payu.installment.init.item_not_found', ['redemption_items_id' => $redemption_items_id]);

            return response()->json([
                'status' => false,
                'notification' => 'Invalid installment selection',
            ]);
        }

        if ($redemption_items->status == 'pending') {
            $redemption = DB::table('redemptions')->where('id', $redemption_items->redemption_id)->where('status', 1)->first();

            if (! $redemption) {
                PaymentLog::warning('payu.installment.init.redemption_not_found', [
                    'redemption_items_id' => $redemption_items_id,
                    'redemption_id' => $redemption_items->redemption_id,
                ]);

                return response()->json([
                    'status' => false,
                    'notification' => 'Something went wrong',
                ]);
            }

            $user = DB::table('users')->where('id', $redemption->user_id)->first(['first_name', 'last_name', 'fullname', 'fullname', 'email', 'phone']);

            $ip = ip_info();
            $ip_data = json_decode($ip, true); 

            //insert in order
            $txnid = substr(hash('sha256', mt_rand() . microtime()), 0, 20);
            $orderId = DB::table('temp_transactions')->insertGetId([
                'name'             => $user->fullname,
                'email'            => $user->email,
                'phone'            => $user->phone,
                'grand_total'      => $redemption_items->installment_amount,
                'payment_method'   => 'payu',
                'payment_status'   => 'created',
                'payment_id'       => $txnid,
                'ip_data'          => $ip,
                'location'         => $ip_data['city'] ?? 'Unknown',
                'created_at'       => date('Y-m-d H:i:s'),
                'updated_at'       => date('Y-m-d H:i:s')
            ]);

            if ($orderId) {
                PaymentLog::info('payu.installment.init.temp_order_created', [
                    'order_id' => $orderId,
                    'txnid' => $txnid,
                    'redemption_items_id' => $redemption_items_id,
                ]);

                $rsp_msg['response'] = 'success';
                $rsp_msg['message']  = "Please Proceed";
                $rsp_msg['orderId']  = $orderId;

                return $rsp_msg;

                return response()->json([
                    'status' => true,
                    'orderId' => $orderId,
                    'notification' => 'Please Proceed For ' . $redemption_items->installment_no . ' Installment'
                ]);
            } else {

                $rsp_msg['response'] = 'error';
                $rsp_msg['message']  = "Something Went Wrong!, Please try again";

                return $rsp_msg;
            }
        } else {

            return response()->json([
                'status' => false,
                'notification' => 'Somthing went wrong'
            ]);
        }
    }

    public function edit_user_profile()
    {

        $user = DB::table('users')->where('id', Session::get('user_id'))
            ->get(['plan_id', 'installment_amount', 'first_name', 'last_name', 'fullname', 'email', 'phone'])->first();

        $user_detail = DB::table('userdetails')->where('user_id', Session::get('user_id'))
            ->get(['nominee_name', 'nominee_phone', 'nominee_dob', 'nominee_address', 'nominee_relation', 'flat_no', 'street', 'locality', 'state', 'city', 'pincode', 'address', 'dob', 'marital_status', 'spouse_name', 'spouse_dob', 'marriage_date'])->first();

        return view('frontend.pages.admin.manage_user_profile.index', compact('user', 'user_detail'));
    }

    public function account_update_profile(Request $request)
    {

        $validator = Validator::make($request->all(), [
            // 'flat_no' => 'required|min:1',
            // 'street' => 'required|string|regex:/^[A-Za-z\s,.\'\/&]+$/|min:3',
            // 'locality' => 'required|string|regex:/^[A-Za-z\s,.\'\/&]+$/|min:3',
            // 'state' => 'required|string|regex:/^[A-Za-z\s,.\'\/&]+$/|min:3',
            // 'city' => 'required|string|regex:/^[A-Za-z\s,.\'\/&]+$/|min:3',
            // 'pincode' => 'required|regex:/^[\d\s-]+$/|min:3',
            'address' => ['required', 'string', 'regex:/^[A-Za-z0-9\s,.\/\'&]+$/i', 'min:3', 'max:350'],
            'dob' => ['required', 'date', function ($attribute, $value, $fail) {
                $dob = Carbon::parse($value);
                $age = $dob->diffInYears(Carbon::now());

                if ($age < 18) {
                    $fail('You must be at least 18 years old.');
                }
            }],
            'nominee_dob' => ['required', 'date', function ($attribute, $value, $fail) {
                $dob = Carbon::parse($value);
                $age = $dob->diffInYears(Carbon::now());

                if ($age < 18) {
                    $fail('Nominee must be at least 18 years old.');
                }
            }],
            'nominee_name' => ['nullable', 'string', 'regex:/^[A-Za-z\s,.\'\/&]+$/', 'min:3'],
            'nominee_phone' => 'nullable|regex:/^\d{10}$/',
            'nominee_address' => ['nullable', 'string', 'regex:/^[A-Za-z0-9\s,.\/\'&]+$/i', 'min:3'],
            'nominee_relation' => ['nullable', 'string', 'regex:/^[A-Za-z\s,.\'\/&]+$/', 'min:3'],

            'spouse_name' => ['nullable', 'string', 'regex:/^[A-Za-z\s,.\/\'&]+$/i', 'min:3'],
            'marital_status' => 'required',
        ]);

        if ($validator->fails()) {
            $rsp_msg['response'] = 'error';
            $rsp_msg['message']  = $validator->errors()->all();

            return $rsp_msg;
        }


        DB::table('users')->where('id', $request->input('id'))->update([
            'email' => $request->input('email'),
        ]);

        DB::table('userdetails')->where('user_id', $request->input('id'))->update([
            // 'flat_no' => $request->input('flat_no'),
            // 'street' => $request->input('street'),
            // 'locality' => $request->input('locality'),
            // 'state' => $request->input('state'),
            // 'city' => $request->input('city'),
            // 'pincode' => $request->input('pincode'),
            'address' => $request->input('address'),
            'dob' => $request->input('dob'),

            'nominee_name' => $request->input('nominee_name'),
            'nominee_phone' => $request->input('nominee_phone'),
            'nominee_dob' => $request->input('nominee_dob'),
            'nominee_address' => $request->input('nominee_address'),
            'nominee_relation' => $request->input('nominee_relation'),

            'marital_status' => $request->input('marital_status'),

            'spouse_name' => $request->input('spouse_name'),
            'spouse_dob' => $request->input('spouse_dob'),
            'marriage_date' => $request->input('marriage_date'),
        ]);

        $rsp_msg['response'] = 'success';
        $rsp_msg['message']  = "Profile Detail Update successfully.";

        return $rsp_msg;
    }

    public function reset_password()
    {
        $user = DB::table('users')->where('id', Session::get('user_id'))->get(['phone', 'id'])->first();

        return view('frontend.pages.admin.manage_user_profile.reset_password', compact('user'));
    }

    public function reset_password_update(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'old_password' => 'required',
            'password' => 'required|min:8|same:password_conform',
            'password_conform' => 'required|min:8',
        ]);

        if ($validator->fails()) {
            $rsp_msg['response'] = 'error';
            $rsp_msg['message']  = $validator->errors()->all();

            return $rsp_msg;
        }


        $old_password = DB::table('users')->where('id', $request->input('id'))->value('password');

        $rq_old_password = $request->input('old_password');



        if (password_verify($rq_old_password, $old_password)) {

            DB::table('users')->where('id', $request->input('id'))->update([
                'password' => bcrypt($request->input('password')),
            ]);

            $rsp_msg['response'] = 'success';
            $rsp_msg['message']  = "Password Update successfully.";
        } else {
            $rsp_msg['response'] = 'error';
            $rsp_msg['message']  = "Old Password Dosent Match";
        }

        return $rsp_msg;
    }




/*------------------------------ other inner Function -------------------------------------------------*/


/*------------------------------ Forgot password Function --------------------------------------------*/

    public function forgot_password($param, Request $request)
    {


        if ($param == "verify-number-send-otp") {

            $validator = Validator::make($request->all(), [
                'phone' => 'required|regex:/^\d{10}$/',
            ]);

            if ($validator->fails()) {
                $errors = $validator->errors()->all();

                return response()->json([
                    'status' => 'error',
                    'message' => $errors
                ], 200);
            }

            $user = DB::table('users')->where('phone', $request->phone)
                    ->where(function ($query) {
                        $query->where('status', '1')
                            ->orWhereNotNull('password');
                    })
                    ->select('id')
                    ->first();

            if ($user) {

                Session()->flush();

                $otp = mt_rand(100000, 999999);
                $timestamp = Carbon::now();
                Session::put('otp', $otp);
                Session::put('otp_timestamp', $timestamp);
                Session::put('user_forget_id', $user->id);

                $phone = $request->phone;

                $sms = (new SmsController)->smsgatewayhub_reset_pwd_otp($phone, $otp);

                return response()->json([
                    'status' => 'success',
                    'message' => 'OTP has been Share on this No : ' . $request->phone . ''
                ], 200);
            } else {

                return response()->json([
                    'status' => 'error',
                    'message' => 'User Not exist Please Provide Valid Number',
                ], 200);
            }
        } elseif ($param == "verify-forgot-otp") {

            $validator = Validator::make($request->all(), [
                'otp' => 'required|digits:6',
            ]);

            if ($validator->fails()) {
                $errors = $validator->errors()->all();

                return response()->json([
                    'status' => 'error',
                    'message' => $errors
                ], 200);
            }

            $otp = Session::get('otp');
            $timestamp = Session::get('otp_timestamp');

            // Check if OTP expired (2 minutes)
            if (Carbon::parse($timestamp)->diffInMinutes(Carbon::now()) > 2) {

                return response()->json([
                    'status' => 'error',
                    'message' => 'OTP has expired. Please request a new one',
                ], 200);
            }

            if ($request->otp == $otp) {

                return response()->json([
                    'status' => 'success',
                    'message' => 'OTP has been Verify successfully'
                ], 200);
            } else {

                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid OTP',
                ], 200);
            }
        } elseif ($param == "reset-password") {


            $validator = Validator::make($request->all(), [
                'password' => 'required|min:8|same:password_conform',
                'password_conform' => 'required|min:8',
            ]);

            if ($validator->fails()) {
                $errors = $validator->errors()->all();

                return response()->json([
                    'status' => 'error',
                    'message' => $errors
                ], 200);
            }

            $user = DB::table('users')->where('id', Session::get('user_forget_id'))
                    ->where(function ($query) {
                        $query->where('status', '1')
                            ->orWhereNotNull('password');
                    })
                    ->get(['id'])->first();

            if ($user) {
                DB::table('users')->where('id', Session::get('user_forget_id'))->update([
                    'password' => bcrypt($request->input('password')),
                ]);

                return response()->json([
                    'status' => 'success',
                    'message' => 'New Password Update Successfully',
                ], 200);
            } else {

                return response()->json([
                    'status' => 'error',
                    'message' => 'Something Went Wrong'
                ], 200);
            }
        } else {

            return response()->json([
                'status' => 'error',
                'message' => 'Something Went Wrong or Invalid parameter: ' . $param . ''
            ], 200);
        }


        return response()->json([
            'status' => 'success',
            'message' => 'Successfully forgot Password'
        ], 200);
    }


/*------------------------------ Forgot password Function -------------------------------------------*/



 /*--=================================  Registration user ==================================================---*/

    public function online_enrollment(Request $request)
    {
        $registrationStaff = null;
        $showStaffSelector = false;
        $staffMembers = collect();

        if ($request->boolean('staff_registration')) {
            Session::put('registration_staff_selector', true);
        } elseif (!Session::has('step') || Session::get('step') == 1) {
            Session::forget(['registration_staff_id', 'registration_staff_selector']);
        }

        if ($request->filled('staff')) {
            try {
                $staffId = (int) Crypt::decryptString($request->query('staff'));
            } catch (\Throwable $exception) {
                $staffId = 0;
            }

            $registrationStaff = User::query()
                ->where('id', $staffId)
                ->where('role_id', 3)
                ->where('status', 1)
                ->first(['id', 'fullname']);

            if ($registrationStaff) {
                Session::put('registration_staff_id', $registrationStaff->id);
            } else {
                Session::forget('registration_staff_id');
            }
        } elseif (Session::has('registration_staff_id')) {
            $registrationStaff = User::query()
                ->where('id', Session::get('registration_staff_id'))
                ->where('role_id', 3)
                ->where('status', 1)
                ->first(['id', 'fullname']);
        }

        if (Session::get('registration_staff_selector')) {
            $showStaffSelector = true;
            $staffMembers = User::query()
                ->where('role_id', 3)
                ->where('status', 1)
                ->orderBy('fullname')
                ->get(['id', 'fullname']);
        }

        return view('frontend.pages.online_enrollment.index', compact('registrationStaff', 'showStaffSelector', 'staffMembers'));
    }

    public function reset_online_enrollment(Request $request)
    {
        try {
            $tempUserId = (int) Session::get('temp_user_id');

            $resetSession = function () use ($request) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            };

            if ($tempUserId <= 0) {
                $resetSession();

                return response()->json([
                    'status' => 'success',
                    'message' => 'Registration has been reset.',
                    'url' => route('account.new.enrollment.page'),
                ], 200);
            }

            $user = DB::table('users')->where('id', $tempUserId)->first(['id', 'status']);
            if (!$user) {
                $resetSession();

                return response()->json([
                    'status' => 'success',
                    'message' => 'Registration has been reset.',
                    'url' => route('account.new.enrollment.page'),
                ], 200);
            }

            $hasPlans = DB::table('redemptions')->where('user_id', $tempUserId)->exists();
            if ($hasPlans) {
                $resetSession();

                return response()->json([
                    'status' => 'error',
                    'message' => 'This account already has plan data. Please contact support if you want to reset it.',
                    'url' => route('account.new.enrollment.page'),
                ], 200);
            }

            if (!is_null($user->status)) {
                $resetSession();

                return response()->json([
                    'status' => 'success',
                    'message' => 'Registration session cleared.',
                    'url' => route('account.new.enrollment.page'),
                ], 200);
            }

            DB::transaction(function () use ($tempUserId) {
                $redemptionIds = DB::table('redemptions')->where('user_id', $tempUserId)->pluck('id');
                if ($redemptionIds->isNotEmpty()) {
                    DB::table('redemption_items')->whereIn('redemption_id', $redemptionIds->all())->delete();
                    DB::table('redemptions')->whereIn('id', $redemptionIds->all())->delete();
                }

                DB::table('transactions')->where('user_id', $tempUserId)->delete();
                DB::table('temp_transactions')->where('temp_user_id', $tempUserId)->delete();
                DB::table('userdetails')->where('user_id', $tempUserId)->delete();
                DB::table('users')->where('id', $tempUserId)->delete();
            });

            $resetSession();

            return response()->json([
                'status' => 'success',
                'message' => 'Registration has been reset. Please start again.',
                'url' => route('account.new.enrollment.page'),
            ], 200);
        } catch (\Throwable $e) {
            Log::error('reset_online_enrollment failed', [
                'ip' => $request->ip(),
                'temp_user_id' => Session::get('temp_user_id'),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Unable to reset right now. Please try again.',
            ], 200);
        }
    }

    public function create_account($param, Request $request)
    {
        try {

        if ($param == "phone-verification") {

            $rsp_msg = $this->phone_verification($request);
        } elseif ($param == "verify-otp") {

            $rsp_msg = $this->verify_otp($request);
        } elseif ($param == "resend-otp") {

            $rsp_msg = $this->resendOtp($request);
        } elseif ($param == "customer-info") {

            $rsp_msg = $this->create_customer_detail($request);
        } elseif ($param == "plan-info") {

            $rsp_msg = $this->update_plan_detail($request);
        } elseif ($param == "ekyc-varification") {

            $rsp_msg = $this->accept_ekyc_term($request);
        } elseif ($param == "aadhar-verify-request-otp") {

            $rsp_msg = $this->aadhar_verify_request_otp($request);

        } elseif ($param == "resend-aadhar-otp") {

            $rsp_msg = $this->resendAadharOtp($request);

        } elseif ($param == "aadhar-otp-verify") {
            $rsp_msg = $this->aadhar_otp_verify($request);

            if ($rsp_msg['response'] === 'success') {
                session()->flash('toastr', [
                    'type' => 'success',
                    'message' => $rsp_msg['message'],
                    'title' => 'Success'
                ]);
                return redirect()->route('account.new.enrollment.page');
            } else {
                session()->flash('toastr', [
                    'type' => 'error',
                    'message' => $rsp_msg['message'],
                    'title' => 'Error'
                ]);
                return redirect()->route('account.new.enrollment.page');
            }
            // $rsp_msg = $this->aadhar_otp_verify($request);
            // if ($rsp_msg == true) {
            //     return redirect()->route('account.new.enrollment.page');
            // }else{
            //     return redirect()->route('account.new.enrollment.page');
            // }
        } elseif ($param == "esign-varification") {

            $rsp_msg = $this->accept_esign_term($request);
        } elseif ($param == "esign-aadhar-verify-request-otp") {

            $rsp_msg = $this->esign_aadhar_verify_request_otp($request);
        } elseif ($param == "esign-verify") {

            $rsp_msg = $this->esign_verify($request);

            if (!empty($rsp_msg['response']) && $rsp_msg['response'] === 'success') {

                $userId = Session::get('temp_user_id') ?? auth()->user()->id;

                $userdetails = DB::table('userdetails')->where('user_id', $userId)
                ->value('esign');
    
                if(is_null($userdetails)){

                    Session::put('step', 8);
                    session()->flash('toastr', [
                        'type' => 'success',
                        'message' => $rsp_msg['message'] ?? 'eSign completed successfully.',
                        'title' => 'Success'
                    ]);

                    if(Session::has('temp_user_id')){
                        return redirect()->route('account.new.enrollment.page');
                    } else {
                        return redirect()->route('account.new.plan.page');
                    }
                    
                }

                Session::put('step', 12);
                session()->flash('toastr', [
                    'type' => 'success',
                    'message' => $rsp_msg['message'] ?? 'eSign completed successfully.',
                    'title' => 'Success'
                ]);

            } else {
                Session::put('step', 8);
                session()->flash('toastr', [
                    'type' => 'error',
                    'message' => $rsp_msg['message'] ?? 'eSign service is temporarily unavailable. Please try again after some time.',
                    'title' => 'Error'
                ]);
            }

            // return redirect()->route('account.new.enrollment.page');

            if(Session::has('temp_user_id')){
                return redirect()->route('account.new.enrollment.page');
            } else {
                return redirect()->route('account.new.plan.page');
            }

        } elseif ($param == "payment-gateway") {

            $rsp_msg = $this->payment_gateway($request);
        } else {
            $rsp_msg['response'] = 'error';
            $rsp_msg['message'] = "Invalid parameter: $param";
        }


        return response()->json(array('response_message' => $rsp_msg));
        } catch (\Throwable $e) {
            Log::error('create_account failed', [
                'param' => $param,
                'ip' => $request->ip(),
                'temp_user_id' => Session::get('temp_user_id'),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'response_message' => [
                    'response' => 'error',
                    'stage' => $param,
                    'message' => 'Service is temporarily unavailable. Please try again after some time.',
                ]
            ], 200);
        }
    }



    /*-------------------------------- function ---------------------------------------------*/


    public function phone_verification($request)
    {

        $validator = Validator::make($request->all(), [
            'accept_term' => 'required',
            'phone' => 'required|regex:/^\d{10}$/',
        ]);

        if ($validator->fails()) {
            $rsp_msg['response'] = 'error';
            $rsp_msg['message']  = $validator->errors()->all();

            return $rsp_msg;
        }

        if (Session::get('registration_staff_selector') && !$request->filled('staff_id')) {
            return [
                'response' => 'error',
                'message' => 'Please select the staff member assisting this registration.',
            ];
        }

        if ($request->filled('staff_id')) {
            $registrationStaff = User::query()
                ->where('id', $request->integer('staff_id'))
                ->where('role_id', 3)
                ->where('status', 1)
                ->first(['id']);

            if (!$registrationStaff) {
                return [
                    'response' => 'error',
                    'message' => 'The selected staff member is no longer available. Please select another staff member.',
                ];
            }

            Session::put('registration_staff_id', $registrationStaff->id);
        }

        // Check if user exists with active plan
        $user = DB::table('users')
            ->join('redemptions', 'users.id', '=', 'redemptions.user_id')
            ->where('users.phone', $request->phone)
            ->where('redemptions.status', '1')
            ->select('users.id')
            ->first();

        if ($user) {
            $rsp_msg['response'] = 'existing_active_plan';
            $rsp_msg['message']  = "This No : $request->phone Already registered and have an active plan so please login to purchase a new plan";
            $rsp_msg['show_login'] = true; // Flag to trigger login popup

            return $rsp_msg;
        }


        $otp = mt_rand(100000, 999999);
        $timestamp = Carbon::now();
        Session::put('otp', $otp);
        Session::put('otp_timestamp', $timestamp);
        Session::put('phone', $request->phone);

        //sms integration
        $sms = (new SmsController)->smsgatewayhub_registration_otp($request->phone, $otp);

        Session::put('step', 2);

        $rsp_msg['response'] = 'success';
        $rsp_msg['message']  = "OTP has been Share on this No : $request->phone ";

        return $rsp_msg;
    }


    public function verify_otp($request)
    {

        $validator = Validator::make($request->all(), [
            'otp' => 'required|digits:6',
        ]);

        if ($validator->fails()) {
            $rsp_msg['response'] = 'error';
            $rsp_msg['message']  = $validator->errors()->all();

            return $rsp_msg;
        }

        $otp = Session::get('otp');
        $timestamp = Session::get('otp_timestamp');

        // Check if OTP expired (2 minutes)
        if (Carbon::parse($timestamp)->diffInMinutes(Carbon::now()) > 2) {
            $rsp_msg['response'] = 'error';
            $rsp_msg['message']  = "OTP has expired. Please request a new one";

            return $rsp_msg;
        }

        if ($request->otp == $otp) {

            $phone = Session::get('phone');

            // $user_data = DB::table('users')->where('phone', $phone)->first();

            $user_data = DB::table('users')
                ->join('userdetails', 'userdetails.user_id', '=', 'users.id')
                ->where('users.phone', $phone)
                ->select('users.*', 'userdetails.esign')
                ->first();

            if ($user_data) {
                if (is_null($user_data->status) && !is_null($user_data->step)) {
                    Session::flush();

                    if($user_data->step == 8){

                        $step = !is_null($user_data->esign) ? 12 : 8;
                        
                    } else {
                        $step = $user_data->step + 1;
                    }
            
                    Session::put('temp_user_id', $user_data->id);
                    Session::put('step', $step);

                    $rsp_msg['response'] = 'success';
                    $rsp_msg['message']  = "OTP has been Verified";

                    return $rsp_msg;
                }
            }

            // Check if user has existing plans (active or closed)
            $user = DB::table('users')->where('phone', $phone)->first(['id', 'fullname', 'email', 'password']);
            
            if ($user) {
                // Check for existing plans (active or closed)
                $existingPlans = DB::table('redemptions')
                    ->join('plans', 'redemptions.plan_id', '=', 'plans.id')
                    ->where('redemptions.user_id', $user->id)
                    ->select(
                        'redemptions.id',
                        'redemptions.status as plan_status',
                        'redemptions.created_at as plan_start_date',
                        'redemptions.closing_date',
                        'redemptions.closing_amount',
                        'plans.name as plan_name',
                        'plans.installment_period'
                    )
                    ->orderBy('redemptions.id', 'desc')
                    ->get();

                if ($existingPlans->isNotEmpty()) {
                    // User has existing plans - return plan details for popup
                    $planDetails = [];
                    foreach ($existingPlans as $plan) {
                        $planDetails[] = [
                            'plan_name' => $plan->plan_name,
                            'status' => $plan->plan_status == 1 ? 'Active' : 'Successfully Closed',
                            'status_code' => $plan->plan_status,
                            'start_date' => date('d M Y', strtotime($plan->plan_start_date)),
                            'closing_date' => $plan->closing_date ? date('d M Y', strtotime($plan->closing_date)) : null,
                            'closing_amount' => $plan->closing_amount,
                            'installment_period' => $plan->installment_period,
                        ];
                    }

                    $rsp_msg['response'] = 'existing_plan';
                    $rsp_msg['message'] = 'You already have a plan registered with us.';
                    $rsp_msg['user_id'] = $user->id;
                    $rsp_msg['plans'] = $planDetails;
                    $rsp_msg['redirect_url'] = route('account.new.plan.page');

                    return $rsp_msg;
                }
            }

            if (empty($user)) {
                $userId = DB::table('users')->insertGetId([
                    'accept_term' => 1,
                    'phone' => $phone,
                    'role_id' => 0,
                    'created_by_staff_id' => Session::get('registration_staff_id'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('userdetails')->insert([
                    'user_id' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                Session::put('temp_user_id', $userId);
            } else {
                Session::put('temp_user_id', $user->id);
            }

            Session::put('step', 3);

            $rsp_msg['response'] = 'success';
            $rsp_msg['message']  = "OTP has been Verified";
        } else {
            $rsp_msg['response'] = 'error';
            $rsp_msg['message']  = "Invalid OTP";
        }


        return $rsp_msg;
    }


    public function resendOtp($request)
    {
        $otp = mt_rand(100000, 999999);
        Session::put('otp', $otp);

        $timestamp = Carbon::now();
        Session::put('otp_timestamp', $timestamp);

        $phone = Session::get('phone');

        //sms integration  
        $sms = (new SmsController)->smsgatewayhub_registration_otp($phone, $otp);

        $rsp_msg['response'] = 'success';
        $rsp_msg['message']  = "OTP has been Resend no this No : $phone ";

        return $rsp_msg;
    }

    public function aadhar_verify_request_otp($request)
    {
        $validator = Validator::make($request->all(), [
            'aadhar' => ['required', 'digits:12'],
        ], [
            'aadhar.required' => 'Please enter your Aadhaar number.',
            'aadhar.digits' => 'Please enter a valid 12-digit Aadhaar number.',
        ]);

        if ($validator->fails()) {
            $rsp_msg['response'] = 'error';
            $rsp_msg['message']  = $validator->errors()->first();
            $rsp_msg['errors']  = $validator->errors();

            return $rsp_msg;
        }

        $user_detail = DB::table('userdetails')->where('aadhar_number', $request->aadhar)->get(['user_id'])->first();

        if ($user_detail) {

            // $user = DB::table('users')->where('id', $user_detail->user_id)->where('status', '1')->get(['id'])->first();

            $user = DB::table('users')
                ->join('redemptions', 'users.id', '=', 'redemptions.user_id')
                ->where('users.id', $user_detail->user_id)
                // ->where('users.status', '1')
                ->where('redemptions.status', '1')
                ->select('users.id')
                ->first();
            

            if ($user) {
                $rsp_msg['response'] = 'error';
                $rsp_msg['message']  = 'This Aadhaar number is already registered.';

                return $rsp_msg;
            }
        }

        try {
            $initResp = (new AadharController)->initializeAadhaar($request);
            if ($initResp instanceof \Illuminate\Http\JsonResponse) {
                $initResp = $initResp->getData(true);
            }

            if (!empty($initResp['response']) && $initResp['response'] === 'success') {
                $url = $initResp['data']['url'] ?? null;
                if (empty($url)) {
                    return [
                        'response' => 'error',
                        'stage' => 'aadhaar_initialize',
                        'message' => 'Aadhaar verification service is temporarily unavailable. Please try again after some time.',
                    ];
                }

                session(['customer_aadhar_clientId' => $initResp['data']['client_id'] ?? null]);
                session(['aadhar_no' => $request->aadhar]);

                return [
                    'response' => 'success',
                    'stage' => 'aadhaar_initialize',
                    'message'  => 'Redirecting you to DigiLocker for Aadhaar verification.',
                    'url' => $url,
                ];
            }

            return [
                'response' => 'error',
                'stage' => $initResp['stage'] ?? 'aadhaar_initialize',
                'message'  => $initResp['message'] ?? 'Aadhaar verification service is temporarily unavailable. Please try again after some time.',
            ];
        } catch (\Throwable $e) {
            Log::error('aadhar_verify_request_otp failed', [
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
            ]);

            return [
                'response' => 'error',
                'stage' => 'aadhaar_initialize',
                'message' => 'Aadhaar verification service is temporarily unavailable. Please try again after some time.',
            ];
        }
    }
    public function resendAadharOtp($request)
    {
        $aadhar = Session::get('aadhar_no');
        try {
            $initResp = (new AadharController)->initializeAadhaarForResend($aadhar);
            if ($initResp instanceof \Illuminate\Http\JsonResponse) {
                $initResp = $initResp->getData(true);
            }

            if (!empty($initResp['response']) && $initResp['response'] === 'success') {
                return [
                    'response' => 'success',
                    'stage' => 'aadhaar_initialize',
                    'message'  => 'Please complete Aadhaar verification at DigiLocker.',
                    'url' => $initResp['data']['url'] ?? null,
                ];
            }

            return [
                'response' => 'error',
                'stage' => $initResp['stage'] ?? 'aadhaar_initialize',
                'message' => $initResp['message'] ?? 'Aadhaar verification service is temporarily unavailable. Please try again after some time.',
            ];
        } catch (\Throwable $e) {
            Log::error('resendAadharOtp failed', [
                'error' => $e->getMessage(),
            ]);

            return [
                'response' => 'error',
                'stage' => 'aadhaar_initialize',
                'message' => 'Aadhaar verification service is temporarily unavailable. Please try again after some time.',
            ];
        }

        // if (!empty($requestOtp->success) && $requestOtp->success === true) {
        //     session(['customer_aadhar_clientId' => $requestOtp->data->client_id ?? null]);
        //     session(['aadhar_no' => $aadhar]);
        //     Session::put('step', 4);

        //     return [
        //         'response' => 'success',
        //         'message'  => "Please complete Aadhaar verification at DigiLocker",
        //         'redirect_url' => $requestOtp->data->redirect_url ?? null
        //     ];
        // } else {
        //     if (isset($requestOtp->status_code) && $requestOtp->status_code == 429) {
        //         return [
        //             'response' => 'error',
        //             'message'  => "Wait 60 seconds before retrying for the same Aadhaar Number."
        //         ];
        //     } else {
        //         return [
        //             'response' => 'error',
        //             'message'  => $requestOtp->message ?? "Failed to initialize DigiLocker verification."
        //         ];
        //     }
        // }
    }

    /*public function aadhar_verify_request_otp($request)
    {

        $validator = Validator::make($request->all(), [
            //'aadhar' => 'required|digits:12|same:aadhar_conform',
            'aadhar' => 'required|digits:12',
            // 'aadhar_conform' => 'required|digits:12',
        ]);

        if ($validator->fails()) {
            $rsp_msg['response'] = 'error';
            $rsp_msg['message']  = $validator->errors()->all();

            return $rsp_msg;
        }

        $user_detail = DB::table('userdetails')->where('aadhar_number', $request->aadhar)->get(['user_id'])->first();

        if ($user_detail) {

            // $user = DB::table('users')->where('id', $user_detail->user_id)->where('status', '1')->get(['id'])->first();

            $user = DB::table('users')
                ->join('redemptions', 'users.id', '=', 'redemptions.user_id')
                ->where('users.id', $user_detail->user_id)
                // ->where('users.status', '1')
                ->where('redemptions.status', '1')
                ->select('users.id')
                ->first();
            

            if ($user) {
                $rsp_msg['response'] = 'error';
                $rsp_msg['message']  = "this No : $request->aadhar Already registered";

                return $rsp_msg;
            }
        }



        $requestOtp = (new AadharController)->requestOtpAadhar($request->aadhar);
        $requestOtp = json_decode($requestOtp);

        if ($requestOtp->success) {
            //do success stuff

            $rsp_msg['response'] = 'success';
            $rsp_msg['message']  = "OTP sent to linked Mobile number with " . $request->aadhar . " Aadhar number.";

            //set session of aadhar client ID
            session(['customer_aadhar_clientId' => $requestOtp->data->client_id]);

            session(['aadhar_no' => $request->aadhar]);

            Session::put('step', 4);
        } else {
            //do failure stuff
            if ($requestOtp->status_code == 429) {

                $rsp_msg['response'] = 'error';
                $rsp_msg['message']  = "Wait 60 seconds to generate OTP for same Aadhaar Number.";
            } else {

                $rsp_msg['response'] = 'error';
                $rsp_msg['message']  = "Invalid Aadhar number / No mobile number is linked with " . $request->aadhar . " Aadhar number!";
            }
        }

        return $rsp_msg;
    }*/


    /*public function resendAadharOtp($request)
    {

        $aadhar = Session::get('aadhar_no');

        $requestOtp = (new AadharController)->requestOtpAadhar($aadhar);
        $requestOtp = json_decode($requestOtp);

        if ($requestOtp->success) {
            //do success stuff

            $rsp_msg['response'] = 'success';
            $rsp_msg['message']  = "OTP Resend to linked Mobile number with " . $aadhar . " Aadhar number.";

            //set session of aadhar client ID
            session(['customer_aadhar_clientId' => $requestOtp->data->client_id]);

            session(['aadhar_no' => $aadhar]);

            Session::put('step', 4);
        } else {
            //do failure stuff
            if ($requestOtp->status_code == 429) {

                $rsp_msg['response'] = 'error';
                $rsp_msg['message']  = "Wait 60 seconds to generate OTP for same Aadhaar Number.";
            } else {

                $rsp_msg['response'] = 'error';
                $rsp_msg['message']  = "Invalid Aadhar number / No mobile number is linked with " . $request->aadhar . " Aadhar number!";
            }
        }

        return $rsp_msg;
    }*/

    public function aadhar_otp_verify(Request $request)
    {
        try {
            $clientId = $request->get('client_id');

            Log::debug('Aadhaar Verify - Incoming Request', [
                'client_id' => $clientId
            ]);

            if (!$clientId) {
                return [
                    'response' => 'error',
                    'stage' => 'aadhaar_download',
                    'message' => 'Aadhaar verification could not be completed. Please try again after some time.',
                ];
            }

            if (!Session::has('temp_user_id') || empty(Session::get('temp_user_id'))) {
                return [
                    'response' => 'error',
                    'stage' => 'aadhaar_download',
                    'message' => 'Your session has expired. Please start the verification again.',
                ];
            }

            $verifyRaw = (new AadharController)->aadhaarCallback($clientId);

            Log::debug('Aadhaar Verify - Raw API Response', [
                'raw_json' => $verifyRaw
            ]);

            $verify = json_decode($verifyRaw);
            if ($verify === null) {
                return [
                    'response' => 'error',
                    'stage' => 'aadhaar_download',
                    'message' => 'Aadhaar verification service is taking longer than usual. Please try again after some time.',
                ];
            }

            Log::debug('Aadhaar Verify - Parsed Response', [
                'parsed' => $verify
            ]);

            if (!empty($verify->success) && $verify->success === true) {
                $xmlData = $verify->data->aadhaar_xml_data ?? null;
                if (!$xmlData) {
                    return [
                        'response' => 'error',
                        'stage' => 'aadhaar_download',
                        'message' => 'We could not fetch your Aadhaar details right now. Please try again after some time.',
                    ];
                }

                Log::debug('Aadhaar Verify - Extracted Aadhaar Data', [
                    'masked_aadhaar' => $xmlData->masked_aadhaar ?? null,
                    'full_name' => $xmlData->full_name ?? null,
                    'dob' => $xmlData->dob ?? null,
                ]);

                DB::table('userdetails')
                    ->where('user_id', Session::get('temp_user_id'))
                    ->update([
                        'ekyc' => json_encode($verify),
                        'aadhar_number' => Session::get('aadhar_no'),
                    ]);

                $customer_detail = [
                    'profileImage' => $xmlData->profile_image ?? null,
                    'name' => $xmlData->full_name ?? null,
                    'address' => $xmlData->address ?? null,
                    'zip' => $xmlData->zip ?? null,
                    'dob' => $xmlData->dob ?? null,
                    'care_of' => $xmlData->care_of ?? null,
                    'mobile' => $xmlData->mobile_hash ?? null,
                ];
                Session::put('customer_detail', $customer_detail);
                Session::put('step', 5);

                return [
                    'response' => 'success',
                    'stage' => 'aadhaar_download',
                    'message' => 'Aadhaar verified successfully!',
                ];
            }

            $errorMsg = $verify->message ?? 'Aadhaar verification failed. Please try again after some time.';
            return [
                'response' => 'error',
                'stage' => $verify->stage ?? 'aadhaar_download',
                'message' => $errorMsg,
            ];
        } catch (\Throwable $e) {
            Log::error('aadhar_otp_verify failed', [
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
            ]);

            return [
                'response' => 'error',
                'stage' => 'aadhaar_download',
                'message' => 'Aadhaar verification service is taking longer than usual. Please try again after some time.',
            ];
        }
    }




    /*public function aadhar_otp_verify($request)
    {
        $validator = Validator::make($request->all(), [
            'otp' => 'required|digits:6',
        ]);

        if ($validator->fails()) {
            $rsp_msg['response'] = 'error';
            $rsp_msg['message']  = $validator->errors()->all();

            return $rsp_msg;
        }

        $verify = (new AadharController)->validateOtpAadhar($request->otp, session('customer_aadhar_clientId'));
        $verify = json_decode($verify);


        if ($verify->success) {

            //update query here
            DB::table('userdetails')->where('user_id', Session::get('temp_user_id'))->update([
                'ekyc' => json_encode($verify),
                'aadhar_number' => Session::get('aadhar_no'),
            ]);

            // $ulp_id = DB::table('users')->where('id', Session::get('temp_user_id'))->value('ulp_id');

            // if(empty($ulp_id)){

            //     $random = Session::get('temp_user_id');
            //     $DateTime = time();

            //     $ulp_id = $random . '' . $DateTime;

            //     // Ensure the length of $ulp_id is exactly 12 digits
            //     if (strlen($ulp_id) < 12) {
            //         $padding_length = 12 - strlen($ulp_id);
            //         $ulp_id = str_pad($ulp_id, 12, '0', STR_PAD_LEFT); // Pad with leading zeros if necessary
            //     } elseif (strlen($ulp_id) > 12) {
            //         $ulp_id = substr($ulp_id, 0, 12); // Trim if longer than 12 digits
            //     }

            //     DB::table('users')->where('id', Session::get('temp_user_id'))->update([
            //         'ulp_id' => $ulp_id,
            //     ]);

            // }


            $profileImage = $verify->data->profile_image;
            $fullName = $verify->data->full_name;
            $address = $verify->data->address;
            $zip = $verify->data->zip;
            $dob = $verify->data->dob;
            $care_of = $verify->data->care_of;
            $mobile = $verify->data->mobile_hash;

            $customer_detail = [
                'profileImage' => $profileImage,
                'name' => $fullName,
                'address' => $address,
                'zip' => $zip,
                'dob' => $dob,
                'care_of' => $care_of,
                'mobile' => $mobile,
            ];

            Session::put('customer_detail', $customer_detail);

            Session::put('step', 5);

            $rsp_msg['response'] = 'success';
            $rsp_msg['message']  = "Aadhar Number verified successfully!";
        } else {

            $rsp_msg['response'] = 'error';
            $rsp_msg['message']  = "OTP verification failed!";
        }

        return $rsp_msg;
    }*/




    public function create_customer_detail($request)
    {

        $validator = Validator::make($request->all(), [
            'fullname' => 'required|string|regex:/^[A-Za-z\s,.\'\/&]+$/|min:3',
            'email' => 'required|email',
            'address' => ['required', 'string', 'regex:/^[A-Za-z0-9\s,.\'\/&()\-]+$/i', 'min:3', 'max:350'],
            'pan_number' => 'nullable|string|regex:/^[A-Za-z0-9\s,.\'\/&]+$/|min:10|max:10',

            'nominee_name' => ['required', 'string', 'regex:/^[A-Za-z\s,.\'\/&]+$/', 'min:3', 'max:250'],
            'nominee_phone' => 'nullable|regex:/^\d{10}$/',
            'nominee_address' => ['nullable', 'string', 'regex:/^[A-Za-z0-9\s,.\/\'&]+$/i', 'min:3', 'max:250'],
            'nominee_relation' => ['required', 'string', 'regex:/^[A-Za-z\s,.\'\/&]+$/', 'min:3', 'max:350'],
            'referer_name' => ['nullable', 'string', 'max:100', 'regex:/^[\pL\pM\pN\s.,\'\/&()\-]+$/u'],

            'dob' => ['required', 'date', function ($attribute, $value, $fail) {
                $dob = Carbon::parse($value);
                if ($dob->diffInYears(Carbon::now()) < 18) {
                    $fail('You must be at least 18 years old.');
                }
            }],
        ], [
            'referer_name.regex' => 'Please enter a valid referer name.',
        ]);

        if ($validator->fails()) {
            $rsp_msg['response'] = 'error';
            $rsp_msg['message'] = $validator->errors()->first();
            $rsp_msg['errors'] = $validator->errors();
            return $rsp_msg;
        }

        $email = strtolower((string) $request->input('email'));
        $emailInUse = DB::table('users')
            ->join('redemptions', 'users.id', '=', 'redemptions.user_id')
            ->where('users.email', $email)
            ->where('redemptions.status', '1')
            ->exists();

        if ($emailInUse) {
            $rsp_msg['response'] = 'error';
            $rsp_msg['message']  = 'Email already exists.';

            return $rsp_msg;
        }

        $tempUserId = (int) Session::get('temp_user_id');
        if ($tempUserId <= 0) {
            $rsp_msg['response'] = 'error';
            $rsp_msg['message']  = "Session expired. Please start again.";
            return $rsp_msg;
        }

        $nomineeAddress = $request->boolean('residence_address_check')
            ? $request->input('residence_nominee_address')
            : $request->input('nominee_address');


        $userRow = DB::table('users')->where('id', $tempUserId)->first(['id', 'phone', 'status']);
        if (!$userRow) {
            return [
                'response' => 'error',
                'message' => 'User not found. Please try again.',
            ];
        }

        $phone = (string) ($userRow->phone ?? '');
        if ($phone === '') {
            $rsp_msg['response'] = 'error';
            $rsp_msg['message']  = "Mobile number missing. Please start again.";
            return $rsp_msg;
        }

        try {
            DB::transaction(function () use ($request, $tempUserId, $phone, $email, $nomineeAddress) {
                DB::table('users')->where('id', $tempUserId)->update([
                    'fullname' => $request->input('fullname'),
                    'email' => $email,
                    'referer_name' => trim((string) $request->input('referer_name')) ?: null,
                    'password' => bcrypt($phone),
                    'step' => 6,
                    'updated_at' => now(),
                ]);

                DB::table('userdetails')->where('user_id', $tempUserId)->update([
                    'dob' => $request->input('dob'),
                    'pan_number' => strtoupper((string) $request->input('pan_number')),
                    'address' => $request->input('address'),

                    'nominee_name' => $request->input('nominee_name'),
                    'nominee_phone' => $request->input('nominee_phone'),
                    'nominee_dob' => $request->input('nominee_dob'),
                    'nominee_address' => $nomineeAddress,
                    'nominee_relation' => $request->input('nominee_relation'),
                    'updated_at' => now(),
                ]);
            });
        } catch (\Illuminate\Database\QueryException $e) {
            $sqlState = (string) ($e->errorInfo[0] ?? '');
            $errorCode = (string) ($e->errorInfo[1] ?? '');
            if ($sqlState === '23000' && $errorCode === '1062') {
                return [
                    'response' => 'error',
                    'message' => 'This email is already registered. Please use a different email or login.',
                ];
            }
            throw $e;
        }
        
        Session::put('step', 7);

        return [
            'response' => 'success',
            'message' => 'Customer details saved successfully. Please proceed.',
        ];
    }

    public function update_plan_detail($request)
    {

        $validator = Validator::make($request->all(), [
            'plan_id' => 'required',
            'installment_amount' => 'required|numeric',
            // 'nominee_name' => ['nullable', 'string','regex:/^[A-Za-z\s,.\'\/&]+$/', 'min:3', 'max:250'],
            // 'nominee_phone' => 'nullable|regex:/^\d{10}$/',
            // 'nominee_address' => ['nullable', 'string', 'regex:/^[A-Za-z0-9\s,.\/\'&]+$/i', 'min:3', 'max:250'],
            // 'nominee_relation' => ['nullable', 'string', 'regex:/^[A-Za-z\s,.\'\/&]+$/', 'min:3', 'max:250'],
        ]);

        if ($validator->fails()) {
            $rsp_msg['response'] = 'error';
            $rsp_msg['message']  = $validator->errors()->all();

            return $rsp_msg;
        }

        $userId = Session::get('temp_user_id') ?? auth()->user()->id;

        $exist_plan = DB::table('users')
            ->join('redemptions', 'users.id', '=', 'redemptions.user_id')
            ->where('users.id', $userId)
            ->where('redemptions.plan_id',$request->input('plan_id'))
            ->where('redemptions.status', '1')
            ->select('users.id')
            ->first();

        if ($exist_plan) {
            $rsp_msg['response'] = 'error';
            $rsp_msg['message']  = 'Plan Already Active';

            return $rsp_msg;
        }


        $plan_amount = DB::table('plans')->where('id', $request->input('plan_id'))->value('minimum_installment_amount');

        if ($plan_amount > $request->input('installment_amount')) {
            $rsp_msg['response'] = 'error';
            $rsp_msg['message'] = "Minimum Installment Amount: $plan_amount";

            return $rsp_msg;
        }

        if ($request->input('installment_amount') % 1000 !== 0) {
            $rsp_msg['response'] = 'error';
            $rsp_msg['message'] = "Only Multiple of this Amount: 1000 will Accepted";

            return $rsp_msg;
        }





        // if($request->has('residence_address_check')){
        //     $address = $request->input('residence_nominee_address');
        // } else {
        //     $address = $request->input('nominee_address');
        // }

        // if (Session::has('temp_user_id') && !empty(Session::get('temp_user_id'))) {

        if (!empty($userId)) {

            DB::table('users')->where('id', $userId)->update([
                'plan_id' => $request->input('plan_id'),
                'installment_amount' => $request->input('installment_amount'),
                'step' => 7,
            ]);

            // DB::table('userdetails')->where('user_id',Session::get('temp_user_id'))->update([
            //     'nominee_name' => $request->input('nominee_name'),
            //     'nominee_phone' => $request->input('nominee_phone'),
            //     'nominee_dob' => $request->input('nominee_dob'),
            //     'nominee_address' => $address,
            //     'nominee_relation' => $request->input('nominee_relation'),
            // ]);

            Session::put('step', 8);

            $rsp_msg['response'] = 'success';
            $rsp_msg['message']  = "Plan Detail Added successfully. Please Proceed";
        } else {

            $rsp_msg['response'] = 'error';
            $rsp_msg['message']  = "Something Went Wrong";
        }

        return $rsp_msg;
    }


    // public function accept_ekyc_term($request){

    //     $validator = Validator::make($request->all(), [
    //         'accept_term' => 'required',
    //     ]);

    //     if ($validator->fails()) {
    //         $rsp_msg['response'] = 'error';
    //         $rsp_msg['message']  = $validator->errors()->all();

    //         return $rsp_msg; 
    //     }

    //     Session::put('step', 8);

    //     $rsp_msg['response'] = 'success';
    //     $rsp_msg['message']  = "Please Proceed for ekyc";

    //     return $rsp_msg; 

    // }






    // /*------------- Esign ------------------------------*/

    // public function accept_esign_term($request){

    //     $validator = Validator::make($request->all(), [
    //         'accept_term' => 'required',
    //     ]);

    //     if ($validator->fails()) {
    //         $rsp_msg['response'] = 'error';
    //         $rsp_msg['message']  = $validator->errors()->all();

    //         return $rsp_msg; 
    //     }

    //     $user = DB::table('users')->where('id', Session::get('temp_user_id'))
    //             ->get(['first_name','last_name', 'email', 'phone'])
    //             ->first();


    //     $name =   $user->first_name.' '.$user->last_name;

    //     $esign = (new EsignAadharController)->esign_nsdl($name, $user->email, $user->phone);
    //     //$esign = json_decode($esign);

    //     if (!$esign) {
    //         // Handle the error case
    //         $rsp_msg['response'] = 'error';
    //         $rsp_msg['message'] = 'Failed to Verify, please try Again'; 

    //         return $rsp_msg;
    //     }

    //     if ($esign == "error Generating link") {
    //         // Handle the error case
    //         $rsp_msg['response'] = 'error';
    //         $rsp_msg['message'] = 'Failed to Generating Verify link, Please Try Again';

    //         return $rsp_msg;
    //     }

    //     if ($esign == "error Generating upload link") {
    //         // Handle the error case
    //         $rsp_msg['response'] = 'error';
    //         $rsp_msg['message'] = 'Failed to Generating Upload Term PDF link, Please Try Again';

    //         return $rsp_msg;
    //     }

    //     if ($esign == "error uploading pdf") {
    //         // Handle the error case
    //         $rsp_msg['response'] = 'error';
    //         $rsp_msg['message'] = 'Failed to Upload PDF, Please Try Again';

    //         return $rsp_msg;
    //     }

    //     Session::put('client_id', $esign->data->client_id);

    //     $rsp_msg['response'] = 'success';
    //     $rsp_msg['message']  = "Verified link generated successfully. Please proceed to E-sign";
    //     $rsp_msg['url']  = $esign->data->url;

    //     // Session::put('step', 9);

    //     // $rsp_msg['response'] = 'success';
    //     // $rsp_msg['message']  = "Please Proceed for esign";

    //     return $rsp_msg; 

    // }


    public function esign_aadhar_verify_request_otp($request)
    {
        try {

        $validator = Validator::make($request->all(), [
            // 'name' => 'required|min:3',
            // 'email' => 'required|email',
            // 'phone' => 'required|regex:/^\d{10}$/',
            'accept_term' => 'required',
        ]);

        if ($validator->fails()) {
            $rsp_msg['response'] = 'error';
            $rsp_msg['message']  = $validator->errors()->first();
            $rsp_msg['errors']  = $validator->errors();

            return $rsp_msg;
        }

        $userId = Session::get('temp_user_id') ?? auth()->user()->id;
        if (empty($userId)) {
            return [
                'response' => 'error',
                'stage' => 'esign_initialize',
                'message' => 'Your session has expired. Please start the registration again.',
            ];
        }

        $user = DB::table('users')->where('id', $userId)
            ->get(['first_name', 'last_name', 'fullname', 'email', 'phone', 'plan_id'])
            ->first();
        if (!$user) {
            return [
                'response' => 'error',
                'stage' => 'esign_initialize',
                'message' => 'Unable to continue right now. Please try again after some time.',
            ];
        }

        // $name =   $user->first_name.' '.$user->last_name;
        $name =   $user->fullname;

        $esign = (new EsignAadharController)->esign_nsdl($name, $user->email, $user->phone, $user->plan_id);

        // $esign = (new EsignAadharController)->esign_nsdl($request->name, $request->email, $request->phone);
        //$esign = json_decode($esign);

        if (!is_object($esign)) {
            $code = is_string($esign) ? $esign : 'ESIGN_UNKNOWN_ERROR';
            $message = 'eSign service is temporarily unavailable. Please try again after some time.';

            if ($code === 'ESIGN_TIMEOUT') {
                $message = 'eSign service is taking longer than usual. Please try again after some time.';
            } elseif ($code === 'ESIGN_NETWORK_ERROR') {
                $message = 'Unable to connect to eSign service. Please try again after some time.';
            } elseif ($code === 'ESIGN_PDF_GENERATION_FAILED') {
                $message = 'We could not prepare the eSign document right now. Please try again after some time.';
            } elseif ($code === 'ESIGN_UPLOAD_LINK_FAILED') {
                $message = 'eSign service is temporarily unavailable. Please try again after some time.';
            } elseif ($code === 'ESIGN_UPLOAD_FAILED') {
                $message = 'eSign service is temporarily unavailable. Please try again after some time.';
            } elseif ($code === 'ESIGN_SIGNED_PDF_DOWNLOAD_FAILED') {
                $message = 'eSign completed, but we could not download the signed document. Please try again after some time.';
            } elseif (in_array($code, ['ESIGN_INVALID_JSON', 'ESIGN_INVALID_RESPONSE', 'ESIGN_INIT_FAILED', 'ESIGN_CLIENT_ID_MISSING', 'ESIGN_TOKEN_MISSING'], true)) {
                $message = 'eSign service is temporarily unavailable. Please try again after some time.';
            }

            return [
                'response' => 'error',
                'stage' => 'esign_initialize',
                'message' => $message,
            ];
        }

        $clientId = $esign->data->client_id ?? null;
        $url = $esign->data->url ?? null;
        if (empty($clientId) || empty($url)) {
            return [
                'response' => 'error',
                'stage' => 'esign_initialize',
                'message' => 'eSign service is temporarily unavailable. Please try again after some time.',
            ];
        }

        Session::put('client_id', $clientId);

        $rsp_msg['response'] = 'success';
        $rsp_msg['stage'] = 'esign_initialize';
        $rsp_msg['message']  = "Redirecting you to eSign verification.";
        $rsp_msg['url']  = $url;


        return $rsp_msg;
        } catch (\Throwable $e) {
            Log::error('esign_aadhar_verify_request_otp failed', [
                'ip' => $request->ip(),
                'temp_user_id' => Session::get('temp_user_id'),
                'error' => $e->getMessage(),
            ]);

            return [
                'response' => 'error',
                'stage' => 'esign_initialize',
                'message' => 'eSign service is temporarily unavailable. Please try again after some time.',
            ];
        }
    }


    public function esign_verify(Request $request)
    {
        try {
            $client_id = Session::get('client_id');
            if (empty($client_id)) {
                return [
                    'response' => 'error',
                    'stage' => 'esign_status',
                    'message' => 'eSign session expired. Please start eSign again.',
                ];
            }

            $statusRaw = (new EsignAadharController)->esign_check_status($client_id);
            if ($statusRaw === false || empty($statusRaw)) {
                return [
                    'response' => 'error',
                    'stage' => 'esign_status',
                    'message' => 'eSign service is taking longer than usual. Please try again after some time.',
                ];
            }

            $status = json_decode($statusRaw);
            if ($status === null) {
                return [
                    'response' => 'error',
                    'stage' => 'esign_status',
                    'message' => 'eSign service is temporarily unavailable. Please try again after some time.',
                ];
            }

            if (!empty($status->success) && $status->success === true) {
                $download = (new EsignAadharController)->download_esign($client_id);
                if ($download !== "true") {
                    return [
                        'response' => 'error',
                        'stage' => 'esign_download',
                        'message' => 'eSign completed, but we could not download the signed document. Please try again after some time.',
                    ];
                }

                return [
                    'response' => 'success',
                    'stage' => 'esign_download',
                    'message' => 'eSign completed successfully.',
                ];
            }

            return [
                'response' => 'error',
                'stage' => 'esign_status',
                'message' => $status->message ?? 'eSign is not completed yet. Please try again after some time.',
            ];
        } catch (\Throwable $e) {
            Log::error('esign_verify failed', [
                'ip' => $request->ip(),
                'error' => $e->getMessage(),
            ]);

            return [
                'response' => 'error',
                'stage' => 'esign_status',
                'message' => 'eSign service is temporarily unavailable. Please try again after some time.',
            ];
        }
    }


    public function payment_gateway($request)
    {

        $userId = Session::get('temp_user_id') ?? auth()->user()->id;

        $user = DB::table('users')->where('id', $userId)->first(['first_name', 'last_name', 'fullname', 'email', 'phone', 'installment_amount']);

        $ip = ip_info();
        $ip_data = json_decode($ip, true); 

        //insert in order
        $txnid = substr(hash('sha256', mt_rand() . microtime()), 0, 20);
        $orderId = DB::table('temp_transactions')->insertGetId([
            // 'name'             => $user->first_name . ' ' . $user->last_name,
            'name'             => $user->fullname,
            'email'            => $user->email,
            'phone'            => $user->phone,
            'grand_total'      => $user->installment_amount,
            'payment_method'   => 'payu',
            'payment_status'   => 'created',
            'payment_id'       => $txnid,
            'ip_data'          => $ip,
            'location'         => $ip_data['city'] ?? '-',
            'created_at'       => date('Y-m-d H:i:s'),
            'updated_at'       => date('Y-m-d H:i:s')
        ]);

        if ($orderId) {
            PaymentLog::info('payu.registration.init.temp_order_created', [
                'order_id' => $orderId,
                'txnid' => $txnid,
                'user_id' => $userId,
            ]);

            $rsp_msg['response'] = 'success';
            $rsp_msg['message']  = "Please Proceed";
            $rsp_msg['orderId']  = $orderId;

            return $rsp_msg;

            //return redirect()->route('create.payumoney', ['orderId' => $orderId]);

        } else {

            $rsp_msg['response'] = 'error';
            $rsp_msg['message']  = "Something Went Wrong!, Please try again";

            return $rsp_msg;
        }


        /* 
        $user_id = Session::get('temp_user_id');
        $random = mt_rand(100000, 999999);
    
        $account_number = $user_id . '' . $random;

        // Ensure the length of $ulp_id is exactly 12 digits
        if (strlen($account_number) < 12) {
            $padding_length = 12 - strlen($account_number);
            $account_number = str_pad($account_number, 12, '0', STR_PAD_LEFT); // Pad with leading zeros if necessary
        } elseif (strlen($account_number) > 12) {
            $account_number = substr($account_number, 0, 12); // Trim if longer than 12 digits
        }

        DB::table('users')->where('id', Session::get('temp_user_id'))->update([
            'account_number' => $account_number,
            'password' => bcrypt(Session::get('phone')),
            'status' => 1,
        ]);


        session()->forget(['otp_timestamp', 'phone', 'otp', 'aadhar_no']);

        Session::put('step', 13);
        Session::put('payment', 1);

        $rsp_msg['response'] = 'success';
        $rsp_msg['message']  = "Account created successfully!";

        return $rsp_msg;

        */
    }
    /*--=================================  Registration user ==================================================---*/

    /* ------------------------------- Payment gateway -----------------------------------------------------------*/

    const TEST_URL = 'https://test.payu.in';
    //const TEST_URL = 'https://sandboxsecure.payu.in';
    const PRODUCTION_URL = 'https://secure.payu.in';

    public function create_payumoney(Request $request, $order_id)
    {
        PaymentLog::info('payu.registration.create_form.start', [
            'order_id' => $order_id,
        ]);

        if (! $order_id) {
            PaymentLog::warning('payu.registration.create_form.missing_order_id');

            return redirect()->route('account.new.enrollment.page')->with('error', 'Invalid payment order.');
        }

        $order = DB::table('temp_transactions')->where('id', $order_id)->where('payment_status', 'created')->first();
        if ($order) {
                $data = $request->all();
                $MERCHANT_KEY = env('PAYU_MERCHANT_KEY');
                $SALT = env('PAYU_SALT_KEY');

                $PAYU_BASE_URL = env('PAYU_TEST_MODE') ? self::TEST_URL : self::PRODUCTION_URL;
                $action = '';

                $posted = array();
                if (!empty($data)) {
                    foreach ($data as $key => $value) {
                        $posted[$key] = $value;
                    }
                }

                $formError = 0;

                $txnid = $order->payment_id;

                $hash = '';
                // Hash Sequence
                $hashSequence = "key|txnid|amount|productinfo|firstname|email|udf1|udf2|udf3|udf4|udf5|udf6|udf7|udf8|udf9|udf10";
                if (empty($posted['hash']) && sizeof($posted) > 0) {
                    if (
                        empty($posted['key'])
                        || empty($posted['txnid'])
                        || empty($posted['amount'])
                        || empty($posted['firstname'])
                        || empty($posted['email'])
                        || empty($posted['phone'])
                        || empty($posted['productinfo'])
                        || empty($posted['surl'])
                        || empty($posted['furl'])
                        || empty($posted['service_provider'])
                    ) {
                        $formError = 1;
                    } else {
                        $hashVarsSeq = explode('|', $hashSequence);
                        $hash_string = '';
                        foreach ($hashVarsSeq as $hash_var) {
                            $hash_string .= isset($posted[$hash_var]) ? $posted[$hash_var] : '';
                            $hash_string .= '|';
                        }

                        $hash_string .= $SALT;


                        $hash = strtolower(hash('sha512', $hash_string));
                        $action = $PAYU_BASE_URL . '/_payment';
                    }
                } elseif (!empty($posted['hash'])) {
                    $hash = $posted['hash'];
                    $action = $PAYU_BASE_URL . '/_payment';
                }

                $userId = Session::get('temp_user_id') ?? auth()->user()->id;

                $updateOrder = DB::table('temp_transactions')->where('id', $order->id)->update([
                    'pum_hash' => $hash,
                    'temp_user_id' => $userId
                ]);

                PaymentLog::info('payu.registration.create_form.ready', [
                    'order_id' => $order_id,
                    'txnid' => $txnid ?? null,
                    'form_error' => $formError,
                ]);

                return view('frontend.payumoney.pay', compact('hash', 'action', 'MERCHANT_KEY', 'formError', 'txnid', 'posted', 'SALT', 'order'));
        }

        PaymentLog::warning('payu.registration.create_form.order_not_found', ['order_id' => $order_id]);

        return redirect()->route('account.new.enrollment.page')->with('error', 'Order expired or already paid. Please start again.');
    }


    public function payment_success(Request $request)
    {
        $input = $request->all();
        $redirectRoute = route('account.new.enrollment.page');

        PaymentLog::info('payu.registration.callback.received', [
            'ip' => $request->ip(),
            'keys' => array_keys($input),
            'payload' => PaymentLog::sanitizeGatewayPayload($input),
        ]);

        if (empty($input)) {
            PaymentLog::warning('payu.registration.callback.empty_body');

            return $this->renderPaymentFailure(
                'We did not receive complete payment details. Please try again after some time.',
                [],
                0
            );
        }

        $txnid = $input['txnid'] ?? null;
        if (! $txnid) {
            PaymentLog::warning('payu.registration.callback.missing_txnid');

            return $this->renderPaymentFailure(
                'We did not receive the transaction ID from the payment gateway. Please try again after some time.',
                $input,
                0
            );
        }

        $already = DB::table('transactions')->where('payment_id', $txnid)->where('payment_status', 'paid')->first(['id', 'user_id']);
        if ($already) {
            PaymentLog::info('payu.registration.callback.already_processed', ['txnid' => $txnid, 'transactions_id' => $already->id]);

            Session::put('user_id', $already->user_id);
            Session::put('temp_user_id', $already->user_id);
            Session::put('step', 13);
            Session::put('payment', 1);
            Session::put('transactions_id', $already->id);

            session()->flash('toastr', [
                'type' => 'success',
                'message' => 'Payment already received and processed.',
                'title' => 'Success',
            ]);
            return redirect()->to($redirectRoute);
        }

        $order = DB::table('temp_transactions')->where('payment_id', $txnid)->first();

        if (! $order) {
            PaymentLog::error('payu.registration.callback.order_not_found', ['txnid' => $txnid]);

            return $this->renderPaymentFailure(
                'We could not match this payment yet. If the amount was deducted, the system will sync it automatically within 10–15 minutes.',
                $input,
                0
            );
        }

        if (($order->payment_status ?? '') === 'paid') {
            PaymentLog::info('payu.registration.callback.idempotent_skip', ['txnid' => $txnid]);

            $existingTransactionId = DB::table('transactions')
                ->where('payment_id', $txnid)
                ->where('payment_status', 'paid')
                ->value('id');

            Session::put('step', 13);
            Session::put('payment', 1);
            Session::put('temp_user_id', (int) $order->temp_user_id);
            if ($existingTransactionId) {
                Session::put('transactions_id', (int) $existingTransactionId);
            }

            session()->flash('toastr', [
                'type' => 'success',
                'message' => 'Payment received. Your account will be updated shortly.',
                'title' => 'Success',
            ]);
            return redirect()->to($redirectRoute);
        }

        if (empty($order->temp_user_id)) {
            PaymentLog::error('payu.registration.callback.missing_temp_user_id', ['txnid' => $txnid]);

            return $this->renderPaymentFailure(
                'We received the payment response but could not link it to your account. If the amount was deducted, the system will sync it automatically within 10–15 minutes.',
                $input,
                0
            );
        }

        $phone_email = DB::table('users')->where('id', $order->temp_user_id)->select('phone', 'email', 'fullname')->first();

        if (! $phone_email) {
            PaymentLog::error('payu.registration.callback.user_not_found', [
                'txnid' => $txnid,
                'temp_user_id' => $order->temp_user_id,
            ]);

            return $this->renderPaymentFailure(
                'Payment received but user record not found. If the amount was deducted, the system will sync it automatically within 10–15 minutes.',
                $input,
                0
            );
        }

        $userId = (int) $order->temp_user_id;
        try {
            Session::put('step', 13);
            Session::put('payment', 1);
            Session::put('temp_user_id', $userId);

            DB::table('users')->where('id', $userId)->update([
                'status' => 1,
            ]);

            $amount = $order->grand_total;

            $transactions_id = DB::table('transactions')->insertGetId([
                'user_id' => $userId,
                'payment_id' => $txnid,
                'payment_amount' => $order->grand_total,
                'payment_response' => json_encode($input),
                'payment_type' => 'payu',
                'payment_status' => 'paid',
                'ip_data' => $order->ip_data,
                'location' => $order->location,
                'created_at' => now()->format('Y-m-d H:i:s'),
                'updated_at' => now()->format('Y-m-d H:i:s'),
            ]);

            session()->forget(['otp_timestamp', 'phone', 'otp', 'aadhar_no', 'customer_detail', 'client_id', 'customer_aadhar_clientId']);

            Session::put('transactions_id', $transactions_id);

            session()->flash('toastr', [
                'type' => 'success',
                'message' => 'Account Created Successfully',
                'title' => 'Success',
            ]);

            DB::table('temp_transactions')->where('payment_id', $txnid)->delete();

            $registrationPlan = $this->auto_add_transactions($userId, $amount, $transactions_id);

            PaymentLog::info('payu.registration.callback.persisted', [
                'txnid' => $txnid,
                'transactions_id' => $transactions_id,
                'user_id' => $userId,
            ]);
        } catch (\Throwable $e) {
            PaymentLog::exception('payu.registration.callback.persist_failed', $e, ['txnid' => $txnid]);

            return $this->renderPaymentFailure(
                'Payment may have been successful, but processing failed. If the amount was deducted, the system will sync it automatically within 10–15 minutes.',
                $input,
                $userId
            );
        }

        $installment = '1st';

        // Run notification API calls after response / via queue (non-blocking for user redirect).
        SendPaymentNotifications::dispatch(
            mode: 'registration',
            txnid: (string) $txnid,
            phone: (string) ($phone_email->phone ?? ''),
            email: $phone_email->email ?? null,
            fullname: $phone_email->fullname ?? null,
            planId: isset($registrationPlan['plan_id']) ? (int) $registrationPlan['plan_id'] : null,
            amount: (float) $amount,
            installmentLabel: (string) $installment,
        )->afterResponse();


        PaymentLog::info('payu.registration.callback.completed', ['txnid' => $txnid]);

        return redirect()->to($redirectRoute);
    }


    public function auto_add_transactions($temp_user_id, $amount, $transactions_id)
    {
        // Retrieve the user's plan ID from the session
        $user_plan_Details = DB::table('users')->where('id', $temp_user_id)->value('plan_id');

        // Retrieve the plan details
        $plan_details = DB::table('plans')->where('id', $user_plan_Details)->first(['minimum_installment_amount', 'installment_period', 'receivable_percentage_on_time']);

        // Calculate the number of installments
        $installments = (int) $plan_details->installment_period;

        $auto_installments = $installments;

        if($user_plan_Details == 1){
            $installments = $installments + 1;
        } 

        $maturity_date_start = date('Y-m-d H:i:s', strtotime("+$installments month"));
        $maturity_date_end = date('Y-m-d H:i:s', strtotime($maturity_date_start . ' +1 month'));


        // $amount = $plan_details->minimum_installment_amount;

        $esign = DB::table('userdetails')->where('user_id', $temp_user_id)->value('esign');

        $redemption_id = DB::table('redemptions')->insertGetId([
            'user_id' => $temp_user_id,
            'plan_id' => $user_plan_Details,
            'maturity_date_start' => $maturity_date_start,
            'maturity_date_end' => $maturity_date_end,

            'installment_amount' => $amount,

            // 'total_receivable_amount' => $amount + ($amount * 0.075),
            'status' => '1',
            'esign' => $esign,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        DB::table('userdetails')->where('user_id', $temp_user_id)->update(['esign' => null]);

        $percentage = $plan_details->receivable_percentage_on_time;
        $additionalAmount = ($amount * $percentage) / 100;
        $totalAmount = $amount + $additionalAmount;


        DB::table('redemption_items')->insert([
            'redemption_id' => $redemption_id,
            'transaction_id' => $transactions_id,
            'installment_no' => 1,
            'due_date_start' => date('Y-m-d H:i:s'),
            'due_date_end' => date('Y-m-d H:i:s'),
            'installment_amount' => $amount,
            'receivable_amount' => $totalAmount,
            'receivable_gold' => gold_amount($totalAmount),
            'status' => 'paid',
            'receipt_date' => date('Y-m-d H:i:s'),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ]);

        for ($i = 1; $i <= $auto_installments - 1; $i++) {
            $due_date_start = date('Y-m-d H:i:s', strtotime("+$i month"));
            $due_date_end = date('Y-m-d H:i:s', strtotime("$due_date_start +7 days"));

            // Determine status based on installment number
            $status = ($i == 1) ? 'pending' : 'unpaid';

            // Insert transaction record
            DB::table('redemption_items')->insert([
                'redemption_id' => $redemption_id,
                'installment_no' => $i + 1,
                'due_date_start' => $due_date_start,
                'due_date_end' => $due_date_end,
                'installment_amount' => $amount,
                'status' => $status,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }

        return [
            'redemption_id' => $redemption_id,
            'plan_id' => (int) $user_plan_Details,
        ];
    }

    //-------------- test controller -------------------------

    // public function testing()
    // {

    //     $name = 'Faisal Khan';
    //     $phone = '9004053525';
    //     $email = 'khanfaisal.makent@gmail.com';
    //     $installment = '1';
    //     $amount = 2000;
    //     $plan_name = 'Silver Plan';
    //     $due_date = date('d M Y', strtotime('+30 days'));
    //     $due_date_end = date('d M Y', strtotime($due_date . ' +7 days'));
    //     $days = 'passed';
    //     // $this->auto_add_transactions(2, 2000);
    //     $wati_registration_success = (new SmsController)->wati_registration_success($phone);
    // }

    //-------------- test controller -------------------------

    public function payment_cancel(Request $request)
    {
        $data = $request->all();
        $redirectRoute = route('account.new.enrollment.page');

        PaymentLog::info('payu.registration.cancel.received', [
            'ip' => $request->ip(),
            'keys' => array_keys($data),
        ]);

        if (empty($data)) {
            PaymentLog::warning('payu.registration.cancel.empty_body');

            return $this->renderPaymentFailure(
                'We did not receive complete payment details. Please try again after some time.',
                [],
                0
            );
        }

        $txnid = $data['txnid'] ?? null;
        if (! $txnid) {
            PaymentLog::warning('payu.registration.cancel.missing_txnid');

            return $this->renderPaymentFailure(
                'We did not receive the transaction ID from the payment gateway. Please try again after some time.',
                $data,
                0
            );
        }

        $already = DB::table('transactions')->where('payment_id', $txnid)->where('payment_status', 'paid')->exists();
        if ($already) {
            session()->flash('toastr', [
                'type' => 'success',
                'message' => 'Payment already received and processed.',
                'title' => 'Success',
            ]);
            return redirect()->to($redirectRoute);
        }

        $user_exist = DB::table('temp_transactions as tt')
            ->select('tt.temp_user_id', 'us.id')
            ->leftJoin('users as us', 'tt.temp_user_id', '=', 'us.id')
            ->where('tt.payment_id', $txnid)
            ->where('us.status', 1)
            ->first();

        if ($user_exist) {
            Auth::guard('web')->loginUsingId($user_exist->id);
            Session::put('user_id', $user_exist->id);
            Session::put('step', 12);
        }

        try {
            DB::table('temp_transactions')
                ->where('payment_id', $txnid)
                ->update([
                    'payment_status' => 'unpaid',
                    'payment_response' => json_encode($data),
                    'updated_at' => now()->format('Y-m-d H:i:s'),
                ]);
        } catch (\Throwable $e) {
            PaymentLog::exception('payu.registration.cancel.temp_update_failed', $e, ['txnid' => $txnid]);
        }

        $temp_user = DB::table('temp_transactions')->where('payment_id', $txnid)->first(['temp_user_id']);

        $errorMessage = $data['error_Message'] ?? $data['error_message'] ?? 'Payment cancelled or failed';

        $temp_user_id = $temp_user ? $temp_user->temp_user_id : 0;

        if (!$temp_user_id) {
            $errorMessage = $errorMessage.'. If the amount was deducted, the system will sync it automatically within 10–15 minutes.';
        }

        PaymentLog::info('payu.registration.cancel.completed', [
            'txnid' => $txnid,
            'temp_user_id' => $temp_user_id,
            'logged_in_installment_flow' => (bool) $user_exist,
        ]);

        if ($user_exist) {
            return view('frontend.payumoney.fail_installment', compact('errorMessage', 'data', 'temp_user_id'));
        }

        return $this->renderPaymentFailure($errorMessage, $data, (int) $temp_user_id);
    }



    public function webhook_pum_success(Request $request)
    {
        try {
        $postData = $request->all();

        PaymentLog::info('payu.webhook.success.received', [
            'ip' => $request->ip(),
            'keys' => array_keys($postData),
        ]);

        $fileContent = [
            'headers' => $request->headers->all(),
            'postData' => $postData,
        ];

        $filePath = time() . '-success.txt';
        try {
            Storage::disk('public')->put('webhook/' . $filePath, json_encode($fileContent));
        } catch (\Throwable $e) {
            PaymentLog::exception('payu.webhook.success.audit_file_failed', $e, ['filePath' => $filePath]);
        }

        $txnid = (string) ($postData['merchantTransactionId'] ?? '');
        $udf1 = (string) ($postData['udf1'] ?? '');
        $udf2 = (string) ($postData['udf2'] ?? '');

        if ($txnid === '') {
            PaymentLog::warning('payu.webhook.success.missing_merchant_txn_id', [
                'postDataKeys' => array_keys($postData),
            ]);

            return 'false';
        }

        $already = DB::table('transactions')->where('payment_id', $txnid)->where('payment_status', 'paid')->exists();
        if ($already) {
            PaymentLog::info('payu.webhook.success.already_processed', ['payment_id' => $txnid]);
            return 'success';
        }

        //--success------
        //order info
        $order = DB::table('temp_transactions')->where('payment_id', $txnid)->first();

        if (! $order) {
            PaymentLog::warning('payu.webhook.success.temp_order_not_found', [
                'payment_id' => $txnid,
            ]);

            return 'false';
        }

        //avoid update if payment is paid
        if (($order->payment_status ?? '') != 'paid' && $udf2 == 'treasure') {

            if ($udf1 != "installment") {

                // $phone = DB::table('users')->where('id', $order->temp_user_id)->value('phone');

                // $email = DB::table('users')->where('id', $order->temp_user_id)->value('email');

                $phone_email = DB::table('users')->where('id', $order->temp_user_id)->select('phone', 'email', 'fullname')->first();
                if (! $phone_email) {
                    PaymentLog::warning('payu.webhook.success.user_not_found', [
                        'payment_id' => $txnid,
                        'temp_user_id' => $order->temp_user_id,
                    ]);
                    return 'false';
                }


                // DB::table('users')->where('id', $order->temp_user_id)->update([
                //     // 'account_number' => $account_number,
                //     'password' => bcrypt($phone),
                //     'status' => 1,
                // ]);

                DB::table('users')->where('id', $order->temp_user_id)->update([
                    'status' => 1,
                ]);

                $amount = $order->grand_total;

                //update order
                $transactions_id = DB::table('transactions')->insertGetId([
                    'user_id' => $order->temp_user_id,
                    'payment_id' => $txnid,
                    'payment_amount' => $order->grand_total,
                    'payment_response' => json_encode($fileContent),
                    'payment_type' => 'payu',
                    'payment_status' => 'paid',
                    'ip_data'        => $order->ip_data,
                    'location'       => $order->location,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ]);

                // delete temp recored
                DB::table('temp_transactions')->where('payment_id', $txnid)->delete();

                // Cron/webhook callbacks won't have Session; always use DB value.
                $registrationPlan = $this->auto_add_transactions($order->temp_user_id, $amount, $transactions_id);

                //sms integration

                // $sms = (new SmsController)->smsgatewayhub_registration_successful($phone);

                // $email_templet1 = (new SmsController)->email_registration_successful($phone, $email);

                $installment = '1st';

                // Run notification API calls after response / via queue (fast webhook response).
                SendPaymentNotifications::dispatch(
                    mode: 'registration',
                    txnid: (string) $txnid,
                    phone: (string) ($phone_email->phone ?? ''),
                    email: $phone_email->email ?? null,
                    fullname: $phone_email->fullname ?? null,
                    planId: isset($registrationPlan['plan_id']) ? (int) $registrationPlan['plan_id'] : null,
                    amount: (float) $amount,
                    installmentLabel: (string) $installment,
                )->afterResponse();

                /*------------ success stuff --------------*/

                Storage::disk('public')->put('webhook/success/' . $txnid . '-success.txt', $txnid);
                return 'success';
            } else {

                $amount = $order->grand_total;

                //update order
                $transactions_id = DB::table('transactions')->insertGetId([
                    'user_id' => $order->temp_user_id,
                    'payment_id' => $txnid,
                    'payment_amount' => $order->grand_total,
                    'payment_response' => json_encode($fileContent),
                    'payment_type' => 'payu',
                    'payment_status' => 'paid',
                    'ip_data'        => $order->ip_data,
                    'location'       => $order->location,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ]);

                $redemption = DB::table('redemptions')
                    ->where('user_id', $order->temp_user_id)
                    ->where('status', 1)
                    ->first(['id', 'plan_id']);

                if ($redemption) {
                    // Fetch the redemption item
                    $redemption_items = DB::table('redemption_items')
                        ->where('redemption_id', $redemption->id)
                        ->where('status', 'pending')
                        ->first(['id', 'due_date_start', 'due_date_end', 'installment_no']);

                    if ($redemption_items) {
                        // $currentDate = Carbon::now()->format('Y-m-d');

                        // // Check if the current date lies between due_date_start and due_date_end
                        // if (Carbon::parse($currentDate)->between(Carbon::parse($redemption_items->due_date_start), Carbon::parse($redemption_items->due_date_end))) {

                        //     $plan_receivable_percentage = DB::table('plans')->where('id', $redemption->plan_id)->value('receivable_percentage_on_time');

                        //     $percentage = $plan_receivable_percentage;
                        //     $additionalAmount = ($amount * $percentage) / 100;
                        //     $totalAmount = $amount + $additionalAmount;

                        //     DB::table('redemption_items')->where('id', $redemption_items->id)->update([
                        //         'transaction_id' => $transactions_id,
                        //         'receivable_amount' => $totalAmount,
                        //         'status' => 'paid',
                        //         'receipt_date' => Carbon::now()->format('Y-m-d H:i:s'),
                        //     ]);
                        // } else {

                        //     DB::table('redemption_items')->where('id', $redemption_items->id)->update([
                        //         'transaction_id' => $transactions_id,
                        //         'receivable_amount' => $amount,
                        //         'status' => 'paid',
                        //         'remarks' => 'penalty for late payment of installment',
                        //         'receipt_date' => Carbon::now()->format('Y-m-d H:i:s'),
                        //     ]);
                        // }

                        // Get the current date
                        $currentDate = Carbon::now()->format('Y-m-d');

                        // Parse the due date start and end
                        $dueDateStart = Carbon::parse($redemption_items->due_date_start);
                        $dueDateEnd = Carbon::parse($redemption_items->due_date_end);

                        // Check if the current date is less than the due date start or between the due date start and end
                        if ($currentDate < $dueDateStart->format('Y-m-d') || Carbon::parse($currentDate)->between($dueDateStart, $dueDateEnd)) {
                            // Get the receivable percentage on time from the plans table
                            $planReceivablePercentage = DB::table('plans')->where('id', $redemption->plan_id)->value('receivable_percentage_on_time');
                            
                            // Calculate the additional amount
                            $additionalAmount = ($amount * $planReceivablePercentage) / 100;
                            $totalAmount = $amount + $additionalAmount;

                            // Update the redemption items table
                            DB::table('redemption_items')->where('id', $redemption_items->id)->update([
                                'transaction_id' => $transactions_id,
                                'receivable_amount' => $totalAmount,
                                'receivable_gold' => gold_amount($totalAmount),
                                'status' => 'paid',
                                'receipt_date' => Carbon::now()->format('Y-m-d H:i:s'),
                            ]);
                        } else {
                            // Update the redemption items table with penalty remarks
                            DB::table('redemption_items')->where('id', $redemption_items->id)->update([
                                'transaction_id' => $transactions_id,
                                'receivable_amount' => $amount,
                                'receivable_gold' => gold_amount($amount),
                                'status' => 'paid',
                                'remarks' => 'penalty for late payment of installment',
                                'receipt_date' => Carbon::now()->format('Y-m-d H:i:s'),
                            ]);
                        }

                        $installment = $redemption_items->installment_no;

                        $plan_period = DB::table('plans')->where('id', $redemption->plan_id)->value('installment_period');

                        $plan_period = (int) $plan_period;

                        if ($installment != $plan_period) {
                            // Update the next installment to pending
                            $next = $redemption_items->installment_no + 1;
                            DB::table('redemption_items')
                                ->where('redemption_id', $redemption->id)
                                ->where('installment_no', $next)
                                ->update(['status' => 'pending']);
                        }
                    } else {
                        return 'false';
                    }
                } else {
                    return 'false';
                }

                if ($installment == 1) {
                    $installment .= 'st';
                } elseif ($installment == 2) {
                    $installment .= 'nd';
                } elseif ($installment == 3) {
                    $installment .= 'rd';
                } else {
                    $installment .= 'th';
                }

                $phone_email = DB::table('users')->where('id', $order->temp_user_id)->select('phone', 'email', 'fullname')->first();
                if (! $phone_email) {
                    PaymentLog::warning('payu.webhook.success.installment_user_not_found', [
                        'payment_id' => $txnid,
                        'temp_user_id' => $order->temp_user_id,
                    ]);
                    return 'false';
                }

                // Installment-only notifications in background.
                SendPaymentNotifications::dispatch(
                    mode: 'installment',
                    txnid: (string) $txnid,
                    phone: (string) ($phone_email->phone ?? ''),
                    email: $phone_email->email ?? null,
                    fullname: $phone_email->fullname ?? null,
                    planId: isset($redemption->plan_id) ? (int) $redemption->plan_id : null,
                    amount: (float) $amount,
                    installmentLabel: (string) $installment,
                )->afterResponse();

                // delete temp recored
                DB::table('temp_transactions')->where('payment_id', $txnid)->delete();

                Storage::disk('public')->put('webhook/success/' . $txnid . '-success.txt', $txnid);

                //-------------------------------- Installment ------------------------------------

            }
        } else {
            return 'false';
        }
        } catch (\Throwable $e) {
            PaymentLog::exception('payu.webhook.success.unhandled', $e, [
                'ip' => $request->ip(),
                'keys' => array_keys($request->all()),
            ]);
            return 'false';
        }
    }




    public function cron_pum_success_by_cron(Request $request)
    {
        PaymentLog::info('payu.cron.run.start', [
            'ip' => $request->ip(),
        ]);

        $lock = null;
        try {
            $lock = Cache::lock('payu_cron_pum_success_by_cron_lock', 300);
            if (! $lock->get()) {
                PaymentLog::info('payu.cron.run.skipped_locked');

                return response()->json([
                    'status' => 'skipped',
                    'reason' => 'cron already running',
                ], 200);
            }

            $since = Carbon::now()->subHours(3);
            $maxRecords = (int) (env('PAYU_CRON_MAX_RECORDS', 200));

            $summary = [
                'checked' => 0,
                'verified_success' => 0,
                'processed_by_webhook' => 0,
                'success_files_written' => 0,
                'errors' => 0,
            ];

            DB::table('temp_transactions')
                ->where('payment_method', 'payu')
                ->where('payment_status', '!=', 'paid')
                ->where('created_at', '>=', $since->format('Y-m-d H:i:s'))
                ->orderBy('id')
                ->chunkById(50, function ($rows) use (&$summary, $maxRecords) {
                    foreach ($rows as $row) {
                        if ($summary['checked'] >= $maxRecords) {
                            return false; // stop chunking
                        }

                        $summary['checked']++;

                        $txnid = (string) ($row->payment_id ?? '');
                        if ($txnid === '') {
                            continue;
                        }

                        // Re-check quickly to avoid duplicates.
                        $current = DB::table('temp_transactions')
                            ->where('payment_id', $txnid)
                            ->first(['payment_status']);

                        if (!$current || ($current->payment_status ?? '') === 'paid') {
                            continue;
                        }

                        try {
                            $result = $this->recoverPayuSuccessByTxnid($txnid);
                        } catch (\Throwable $e) {
                            $summary['errors']++;
                            PaymentLog::exception('payu.cron.recovery_failed', $e, [
                                'payment_id' => $txnid,
                            ]);
                            continue;
                        }

                        if ($result) {
                            $summary['verified_success']++;
                            $summary['processed_by_webhook']++;
                            try {
                                Storage::disk('public')->put(
                                    'webhook/success/' . $txnid . '-success-by-cron.txt',
                                    $txnid
                                );
                                $summary['success_files_written']++;
                            } catch (\Throwable $e) {
                                $summary['errors']++;
                                PaymentLog::exception('payu.cron.success_file_write_failed', $e, [
                                    'payment_id' => $txnid,
                                ]);
                            }
                        }
                    }

                    return true;
                });

            PaymentLog::info('payu.cron.run.completed', ['summary' => $summary]);

            return response()->json([
                'status' => 'completed',
                'since' => $since->toDateTimeString(),
                'summary' => $summary,
            ]);
        } finally {
            if ($lock) {
                try {
                    $lock->release();
                } catch (\Throwable $e) {
                    // ignore
                }
            }
        }
    }

    private function verifyPayuPayment(string $paymentId): array
    {
        $merchantKey = (string) env('PAYU_MERCHANT_KEY');
        $saltKey = (string) env('PAYU_SALT_KEY');
        if ($merchantKey === '' || $saltKey === '') {
            throw new \RuntimeException('Missing PAYU_MERCHANT_KEY or PAYU_SALT_KEY in env');
        }

        $hashString = $merchantKey . '|verify_payment|' . $paymentId . '|' . $saltKey;
        $hash = strtolower(hash('sha512', $hashString));

        $url = 'https://info.payu.in/merchant/postservice?form=2';

        $response = Http::asForm()
            ->timeout(20)
            ->connectTimeout(5)
            ->retry(2, 1000)
            ->withHeaders([
                'Accept' => 'application/json',
            ])
            ->post($url, [
                'key' => $merchantKey,
                'command' => 'verify_payment',
                'var1' => $paymentId,
                'hash' => $hash,
            ]);

        if (!$response->successful()) {
            throw new \RuntimeException('PayU verify_payment HTTP failed: ' . $response->status());
        }

        $json = $response->json();
        if (!is_array($json)) {
            throw new \RuntimeException('PayU verify_payment invalid JSON response');
        }

        PaymentLog::info('payu.cron.verify_payment_response', [
            'payment_id' => $paymentId,
            'response' => $json,
        ]);

        return $json;
    }

    private function extractPayuTransactionDetails(array $verifyResponse, string $paymentId): ?array
    {
        $detailsMap = $verifyResponse['transaction_details'] ?? null;

        if (!is_array($detailsMap) || empty($detailsMap)) {
            PaymentLog::warning('payu.cron.missing_transaction_details', [
                'payment_id' => $paymentId,
            ]);
            return null;
        }

        if (isset($detailsMap[$paymentId]) && is_array($detailsMap[$paymentId])) {
            return $detailsMap[$paymentId];
        }

        $first = reset($detailsMap);
        return is_array($first) ? $first : null;
    }

    public function webhook_pum_fail(Request $request)
    {
        PaymentLog::info('payu.webhook.fail.received', [
            'ip' => $request->ip(),
            'keys' => array_keys($request->all()),
        ]);

        $fileContent = [
            'headers' => $request->headers->all(),
            'postData' => $request->all(),
        ];

        $filePath = time().'-fail.txt';
        try {
            Storage::disk('public')->put('webhook/fail/'.$filePath, json_encode($fileContent));
        } catch (\Throwable $e) {
            PaymentLog::exception('payu.webhook.fail.audit_file_failed', $e, ['filePath' => $filePath]);
        }
    }



    /* ----------------------------- testing controller -------------------------------------------- */

    // public function dummy_esign()
    // {

    //     $user = DB::table('users')->where('id', 20)
    //     ->get(['id','plan_id','installment_amount','first_name','last_name', 'fullname', 'email','phone'])->first();

    //     $user_detail = DB::table('userdetails')
    //     ->where('user_id', 20)
    //     ->get(['pan_number','flat_no','street','locality','state','city','pincode','address','nominee_name','nominee_phone','nominee_address','nominee_relation','aadhar_number'])
    //     ->first();

    //     $plan = DB::table('plans')->where('id', $user->plan_id)->get(['name','installment_period'])->first();

    //     // Get user details
    //     $data = [
    //         'user' => $user,
    //         'plan' => $plan,
    //         'user_detail' => $user_detail
    //     ];

    //     // Render the HTML view with user details
    //     $html = View::make('frontend.component.template', compact('data'))->render();

    //     // Create a new DOMPDF instance
    //     $dompdf = new Dompdf();

    //     // Load HTML content
    //     $dompdf->loadHtml($html);

    //     // (Optional) Set paper size and orientation
    //     $dompdf->setPaper('A4', 'portrait');

    //     // Render the HTML as PDF
    //     $dompdf->render();

    //     // Generate a unique filename
    //     $filename = 'generated_pdf_' . time() . '.pdf';

    //     $output = $dompdf->output();
    //     $path = Storage::disk('public')->put('generate_pdf/' . $filename, $output);

    //     return $dompdf->stream($path, ['Attachment' => false]);
    // }

    // public function dummy_esign2()
    // {

    //     $user = DB::table('users')->where('id', 20)
    //     ->get(['id','plan_id','installment_amount','first_name','last_name', 'fullname', 'email','phone'])->first();

    //     $user_detail = DB::table('userdetails')
    //     ->where('user_id', 20)
    //     ->get(['pan_number','flat_no','street','locality','state','city','pincode','address','nominee_name','nominee_phone','nominee_address','nominee_relation','aadhar_number'])
    //     ->first();

    //     $plan = DB::table('plans')->where('id', $user->plan_id)->get(['name','installment_period'])->first();

    //     // Get user details
    //     $data = [
    //         'user' => $user,
    //         'plan' => $plan,
    //         'user_detail' => $user_detail
    //     ];

    //     // Render the HTML view with user details
    //     $html = View::make('frontend.component.template_plan2', compact('data'))->render();

    //     // Create a new DOMPDF instance
    //     $dompdf = new Dompdf();

    //     // Load HTML content
    //     $dompdf->loadHtml($html);

    //     // (Optional) Set paper size and orientation
    //     $dompdf->setPaper('A4', 'portrait');

    //     // Render the HTML as PDF
    //     $dompdf->render();

    //     // Generate a unique filename
    //     $filename = 'generated_pdf_' . time() . '.pdf';

    //     $output = $dompdf->output();
    //     $path = Storage::disk('public')->put('generate_pdf/' . $filename, $output);

    //     return $dompdf->stream($path, ['Attachment' => false]);
    // }


    // public function testing(){
    //     $otp = '667788';
    //     $phone = '8433625599';
    //     $name = 'Faisal Khan';
    //     $installment = '1st';
    //     $amount = '16000 rs';

    //     $sms = (new SmsController)->wati_incomplete_registration($phone, $name);

    //     var_dump($sms);

        // $sms = (new SmsController)->smsgatewayhub_reset_pwd_otp($phone, $otp);
        // $sms = (new SmsController)->smsgatewayhub_registration_successful($phone, $otp);
        // $sms = (new SmsController)->smsgatewayhub_installment_payment_successful($phone, $installment, $amount);
        
    // }

    public function testing()
    {
        $phone = '9004053525';
        $name = 'Faisal Khan';

        $sms = (new SmsController())->wati_incomplete_registration($phone, $name);

        dd($sms);
    }



        // $fileContent = 'Manual Webhook Success';
        // $txnid = '6c663417db5f9719a3ed';
        // $udf1 = 'installment';


















}
