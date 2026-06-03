<?php

namespace App\Http\Controllers\Common;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Common\SmsController;
use App\Support\PaymentLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Throwable;

class PayumoneyController extends Controller
{
    const TEST_URL = 'https://test.payu.in';

    const PRODUCTION_URL = 'https://secure.payu.in';

    public function create_payumoney_installment(Request $request, $order_id)
    {
        PaymentLog::info('payu.installment.create_form.start', [
            'order_id' => $order_id,
            'user_id' => auth()->id(),
        ]);

        if (! $order_id) {
            PaymentLog::warning('payu.installment.create_form.missing_order_id');

            return redirect()->route('pay-installments')->with('error', 'Invalid payment order.');
        }

        $order = DB::table('temp_transactions')->where('id', $order_id)->where('payment_status', 'created')->first();
        if (! $order) {
            PaymentLog::warning('payu.installment.create_form.order_not_found', ['order_id' => $order_id]);

            return redirect()->route('pay-installments')->with('error', 'Order expired or already paid.');
        }

        $data = $request->all();
        $MERCHANT_KEY = env('PAYU_MERCHANT_KEY');
        $SALT = env('PAYU_SALT_KEY');

        $PAYU_BASE_URL = env('PAYU_TEST_MODE') ? self::TEST_URL : self::PRODUCTION_URL;
        $action = '';

        $posted = [];
        if (! empty($data)) {
            foreach ($data as $key => $value) {
                $posted[$key] = $value;
            }
        }

        $formError = 0;

        $txnid = $order->payment_id;

        $hash = '';
        $hashSequence = 'key|txnid|amount|productinfo|firstname|email|udf1|udf2|udf3|udf4|udf5|udf6|udf7|udf8|udf9|udf10';
        if (empty($posted['hash']) && count($posted) > 0) {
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
                PaymentLog::warning('payu.installment.create_form.validation_failed', [
                    'order_id' => $order_id,
                    'txnid' => $txnid,
                ]);
            } else {
                $hashVarsSeq = explode('|', $hashSequence);
                $hash_string = '';
                foreach ($hashVarsSeq as $hash_var) {
                    $hash_string .= isset($posted[$hash_var]) ? $posted[$hash_var] : '';
                    $hash_string .= '|';
                }

                $hash_string .= $SALT;

                $hash = strtolower(hash('sha512', $hash_string));
                $action = $PAYU_BASE_URL.'/_payment';
            }
        } elseif (! empty($posted['hash'])) {
            $hash = $posted['hash'];
            $action = $PAYU_BASE_URL.'/_payment';
        }

        DB::table('temp_transactions')->where('id', $order->id)->update([
            'pum_hash' => $hash,
            'temp_user_id' => auth()->user()->id,
        ]);

        PaymentLog::info('payu.installment.create_form.ready', [
            'order_id' => $order_id,
            'txnid' => $txnid,
            'form_error' => $formError,
        ]);

        return view('frontend.payumoney.pay_installment', compact('hash', 'action', 'MERCHANT_KEY', 'formError', 'txnid', 'posted', 'SALT', 'order'));
    }

    /**
     * PayU success URL for logged-in installment payments.
     *
     * Previous bug: when no active redemption or no pending installment row, code fell through
     * and used undefined $installment and $redemption->plan_id → HTTP 500 after successful bank debit.
     */
    public function payment_success_installment(Request $request)
    {
        $input = $request->all();
        $status = $input['status'] ?? 'success';

        PaymentLog::info('payu.installment.callback.received', [
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 200),
            'keys' => array_keys($input),
            'payload' => PaymentLog::sanitizeGatewayPayload($input),
        ]);

        if (empty($input)) {
            PaymentLog::warning('payu.installment.callback.empty_body');

            return $this->renderInstallmentFailure(
                'We did not receive complete payment details. Please try again after some time.',
                [],
                0
            );
        }

        $txnid = $input['txnid'] ?? null;
        if (! $txnid) {
            PaymentLog::warning('payu.installment.callback.missing_txnid');

            return $this->renderInstallmentFailure(
                'We did not receive the transaction ID from the payment gateway. Please try again after some time.',
                $input,
                0
            );
        }

        $already = DB::table('transactions')
            ->where('payment_id', $txnid)
            ->where('payment_status', 'paid')
            ->first(['user_id', 'payment_amount']);

        if ($already) {
            PaymentLog::info('payu.installment.callback.already_processed', ['txnid' => $txnid]);

            try {
                Auth::guard('web')->loginUsingId($already->user_id);
                Session::put('user_id', $already->user_id);
            } catch (Throwable $e) {
                PaymentLog::exception('payu.installment.callback.login_failed', $e, ['txnid' => $txnid]);
            }

            return $this->renderInstallmentSuccess(
                'Payment already received and processed.',
                ['status' => $status, 'txnid' => $txnid],
                (int) ($already->user_id ?? 0),
                (float) ($already->payment_amount ?? 0),
                null,
                'success'
            );
        }

        $order = DB::table('temp_transactions')->where('payment_id', $txnid)->first();
        if (! $order) {
            PaymentLog::error('payu.installment.callback.temp_order_not_found', ['txnid' => $txnid]);

            return $this->renderInstallmentFailure(
                'We could not match this payment to an order. Please contact support with transaction ID: '.$txnid,
                ['status' => $status, 'txnid' => $txnid] + $input,
                0
            );
        }

        if ($order->payment_status === 'paid') {
            PaymentLog::info('payu.installment.callback.idempotent_skip', ['txnid' => $txnid]);

            try {
                Auth::guard('web')->loginUsingId($order->temp_user_id);
                Session::put('user_id', $order->temp_user_id);
            } catch (Throwable $e) {
                PaymentLog::exception('payu.installment.callback.login_failed', $e, ['txnid' => $txnid]);
            }

            return $this->renderInstallmentSuccess(
                'Payment already received and processed.',
                ['status' => $status, 'txnid' => $txnid],
                (int) ($order->temp_user_id ?? 0),
                (float) ($order->grand_total ?? 0),
                null,
                'success'
            );
        }

        try {
            Auth::guard('web')->loginUsingId($order->temp_user_id);
            Session::put('user_id', $order->temp_user_id);
        } catch (Throwable $e) {
            PaymentLog::exception('payu.installment.callback.login_failed', $e, ['txnid' => $txnid]);
        }

        $amount = $order->grand_total;

        try {
            $transactions_id = DB::table('transactions')->insertGetId([
                'user_id' => $order->temp_user_id,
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

            PaymentLog::info('payu.installment.callback.transaction_inserted', [
                'txnid' => $txnid,
                'transactions_id' => $transactions_id,
                'user_id' => $order->temp_user_id,
            ]);
        } catch (Throwable $e) {
            PaymentLog::exception('payu.installment.callback.transaction_insert_failed', $e, ['txnid' => $txnid]);

            return $this->renderInstallmentFailure(
                'We received the payment, but could not record it in our system. Please contact support with transaction ID: '.$txnid,
                ['status' => $status, 'txnid' => $txnid] + $input,
                (int) ($order->temp_user_id ?? 0)
            );
        }

        $redemption = DB::table('redemptions')
            ->where('user_id', $order->temp_user_id)
            ->where('status', 1)
            ->first(['id', 'plan_id']);

        if (! $redemption) {
            PaymentLog::error('payu.installment.callback.no_active_redemption', [
                'txnid' => $txnid,
                'user_id' => $order->temp_user_id,
                'transactions_id' => $transactions_id,
            ]);
            return $this->renderInstallmentSuccess(
                'Payment received successfully, but we could not update your plan automatically. Our team will reconcile your account within 10–15 minutes.',
                ['status' => $status, 'txnid' => $txnid],
                (int) ($order->temp_user_id ?? 0),
                (float) $amount,
                null,
                'warning'
            );
        }

        $redemption_items = DB::table('redemption_items')
            ->where('redemption_id', $redemption->id)
            ->where('status', 'pending')
            ->first(['id', 'due_date_start', 'due_date_end', 'installment_no']);

        if (! $redemption_items) {
            PaymentLog::error('payu.installment.callback.no_pending_installment', [
                'txnid' => $txnid,
                'redemption_id' => $redemption->id,
                'transactions_id' => $transactions_id,
            ]);
            return $this->renderInstallmentSuccess(
                'Payment received successfully, but we could not find a pending installment to update. Our team will reconcile your account within 10–15 minutes.',
                ['status' => $status, 'txnid' => $txnid],
                (int) ($order->temp_user_id ?? 0),
                (float) $amount,
                null,
                'warning'
            );
        }

        $installmentNo = (int) $redemption_items->installment_no;

        $currentDate = Carbon::now()->format('Y-m-d');
        $dueDateStart = Carbon::parse($redemption_items->due_date_start);
        $dueDateEnd = Carbon::parse($redemption_items->due_date_end);

        if ($currentDate < $dueDateStart->format('Y-m-d') || Carbon::parse($currentDate)->between($dueDateStart, $dueDateEnd)) {
            $planReceivablePercentage = DB::table('plans')->where('id', $redemption->plan_id)->value('receivable_percentage_on_time');

            $additionalAmount = ($amount * $planReceivablePercentage) / 100;
            $totalAmount = $amount + $additionalAmount;

            DB::table('redemption_items')->where('id', $redemption_items->id)->update([
                'transaction_id' => $transactions_id,
                'receivable_amount' => $totalAmount,
                'receivable_gold' => gold_amount($totalAmount),
                'status' => 'paid',
                'receipt_date' => Carbon::now()->format('Y-m-d H:i:s'),
            ]);
        } else {
            DB::table('redemption_items')->where('id', $redemption_items->id)->update([
                'transaction_id' => $transactions_id,
                'receivable_amount' => $amount,
                'receivable_gold' => gold_amount($amount),
                'status' => 'paid',
                'remarks' => 'penalty for late payment of installment',
                'receipt_date' => Carbon::now()->format('Y-m-d H:i:s'),
            ]);
        }

        $plan_period = (int) DB::table('plans')->where('id', $redemption->plan_id)->value('installment_period');

        if ($installmentNo != $plan_period) {
            $next = $redemption_items->installment_no + 1;
            DB::table('redemption_items')
                ->where('redemption_id', $redemption->id)
                ->where('installment_no', $next)
                ->update(['status' => 'pending']);
        }

        try {
            DB::table('temp_transactions')->where('payment_id', $txnid)->delete();
            PaymentLog::info('payu.installment.callback.temp_order_deleted', ['txnid' => $txnid]);
        } catch (Throwable $e) {
            PaymentLog::exception('payu.installment.callback.temp_delete_failed', $e, ['txnid' => $txnid]);
        }

        $installmentLabel = $this->formatInstallmentOrdinal($installmentNo);

        session()->flash('toastr', [
            'type' => 'success',
            'message' => 'Installment Paid Successfully',
            'title' => 'Success',
        ]);

        $plan_name = DB::table('plans')->where('id', $redemption->plan_id)->value('name');

        $emailFromInput = $input['email'] ?? null;
        $phone = DB::table('users')->where('id', $order->temp_user_id)->value('phone');
        $email = $emailFromInput ?: DB::table('users')->where('id', $order->temp_user_id)->value('email');

        try {
            (new SmsController)->smsgatewayhub_installment_payment_successful($phone, $installmentLabel, $amount);
        } catch (Throwable $e) {
            PaymentLog::exception('payu.installment.callback.sms_failed', $e, ['txnid' => $txnid]);
        }

        try {
            (new SmsController)->email_installment_payment_successful($email, $installmentLabel, $amount, $plan_name ?? '');
        } catch (Throwable $e) {
            PaymentLog::exception('payu.installment.callback.email_failed', $e, ['txnid' => $txnid]);
        }

        PaymentLog::info('payu.installment.callback.completed', [
            'txnid' => $txnid,
            'transactions_id' => $transactions_id,
            'installment' => $installmentLabel,
        ]);

        return $this->renderInstallmentSuccess(
            'Installment paid successfully.',
            ['status' => $status, 'txnid' => $txnid],
            (int) ($order->temp_user_id ?? 0),
            (float) $amount,
            $installmentLabel,
            'success'
        );
    }

    private function formatInstallmentOrdinal(int $installmentNo): string
    {
        if ($installmentNo === 1) {
            return '1st';
        }
        if ($installmentNo === 2) {
            return '2nd';
        }
        if ($installmentNo === 3) {
            return '3rd';
        }

        return $installmentNo.'th';
    }

    public function payment_cancel_installment(Request $request)
    {
        $data = $request->all();
        $status = $data['status'] ?? 'failed';

        PaymentLog::info('payu.installment.cancel.received', [
            'ip' => $request->ip(),
            'keys' => array_keys($data),
        ]);

        if (empty($data)) {
            PaymentLog::warning('payu.installment.cancel.empty_body');

            return $this->renderInstallmentFailure(
                'We did not receive complete payment details. Please try again after some time.',
                [],
                0
            );
        }

        $txnid = $data['txnid'] ?? null;
        if (! $txnid) {
            PaymentLog::warning('payu.installment.cancel.missing_txnid');

            return $this->renderInstallmentFailure(
                'We did not receive the transaction ID from the payment gateway. Please try again after some time.',
                $data,
                0
            );
        }

        $order = DB::table('temp_transactions')->where('payment_id', $txnid)->first();
        if (! $order) {
            PaymentLog::warning('payu.installment.cancel.order_not_found', ['txnid' => $txnid]);
            $errorMessage = $data['error_Message'] ?? $data['error_message'] ?? 'Payment failed or cancelled';

            return $this->renderInstallmentFailure($errorMessage, ['status' => $status, 'txnid' => $txnid] + $data, 0);
        }

        try {
            Auth::guard('web')->loginUsingId($order->temp_user_id);
            Session::put('user_id', $order->temp_user_id);
        } catch (Throwable $e) {
            PaymentLog::exception('payu.installment.cancel.login_failed', $e, ['txnid' => $txnid]);
        }

        DB::table('temp_transactions')
            ->where('payment_id', $txnid)
            ->update([
                'payment_status' => 'unpaid',
                'payment_response' => json_encode($data),
                'updated_at' => now()->format('Y-m-d H:i:s'),
            ]);

        PaymentLog::info('payu.installment.cancel.updated_temp', ['txnid' => $txnid]);

        $temp_user = DB::table('temp_transactions')->where('payment_id', $txnid)->first(['temp_user_id']);

        $errorMessage = $data['error_Message'] ?? $data['error_message'] ?? 'Payment cancelled or failed';

        $temp_user_id = $temp_user ? $temp_user->temp_user_id : 0;

        return $this->renderInstallmentFailure($errorMessage, ['status' => $status, 'txnid' => $txnid] + $data, $temp_user_id);
    }

    /**
     * Prefer `fail_installment` template; if missing on the server (deploy/cache), fall back to `fail`.
     */
    private function renderInstallmentFailure(string $errorMessage, array $data, int $temp_user_id)
    {
        $data = array_merge([
            'status' => 'unknown',
            'txnid' => '',
        ], $data);

        return View::first(
            [
                'frontend.payumoney.fail_installment',
                'frontend.payumoney.fail',
            ],
            [
                'errorMessage' => $errorMessage,
                'data' => $data,
                'temp_user_id' => $temp_user_id,
            ]
        );
    }

    private function renderInstallmentSuccess(
        string $successMessage,
        array $data,
        int $temp_user_id,
        float $amount,
        ?string $installmentLabel = null,
        string $alertType = 'success'
    ) {
        $data = array_merge([
            'status' => 'success',
            'txnid' => '',
        ], $data);

        return View::first(
            [
                'frontend.payumoney.success_installment',
            ],
            [
                'successMessage' => $successMessage,
                'data' => $data,
                'temp_user_id' => $temp_user_id,
                'amount' => $amount,
                'installmentLabel' => $installmentLabel,
                'alertType' => $alertType,
            ]
        );
    }
}
