<?php

namespace App\Jobs;

use App\Http\Controllers\Common\SmsController;
use App\Support\PaymentLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class SendPaymentNotifications implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [60, 300, 900];

    public function __construct(
        public string $mode,
        public string $txnid,
        public string $phone,
        public ?string $email,
        public ?string $fullname,
        public ?int $planId,
        public float $amount,
        public string $installmentLabel = '1st',
    ) {
        $this->mode = strtolower(trim($this->mode));
        $this->txnid = (string) $this->txnid;
        $this->phone = (string) $this->phone;
        $this->email = $this->email ? (string) $this->email : null;
        $this->fullname = $this->fullname ? (string) $this->fullname : null;
        $this->planId = $this->planId ? (int) $this->planId : null;
        $this->amount = (float) $this->amount;
        $this->installmentLabel = (string) $this->installmentLabel;
    }

    public function handle(): void
    {
        $planName = DB::table('transactions as t')
            ->join('redemption_items as ri', 'ri.transaction_id', '=', 't.id')
            ->join('redemptions as r', 'r.id', '=', 'ri.redemption_id')
            ->join('plans as p', 'p.id', '=', 'r.plan_id')
            ->where('t.payment_id', $this->txnid)
            ->value('p.name');

        if ($planName === null && !empty($this->planId)) {
            // Fallback for older flows that still pass a plan id directly.
            $planName = DB::table('plans')->where('id', $this->planId)->value('name');
        }

        $sms = new SmsController();

        // Installment payment success notifications (used in both registration and installment modes)
        try {
            if ($this->phone !== '') {
                $sms->smsgatewayhub_installment_payment_successful($this->phone, $this->installmentLabel, $this->amount);
            }
        } catch (\Throwable $e) {
            PaymentLog::exception('payment.notify.sms.installment_failed', $e, ['txnid' => $this->txnid]);
        }

        try {
            if (!empty($this->email)) {
                $sms->email_installment_payment_successful($this->email, $this->installmentLabel, $this->amount, $planName ?? '');
            }
        } catch (\Throwable $e) {
            PaymentLog::exception('payment.notify.email.installment_failed', $e, ['txnid' => $this->txnid]);
        }

        try {
            if ($this->phone !== '') {
                $sms->wati_payment_success($this->phone, $this->fullname ?? 'Customer', $this->installmentLabel, $planName ?? '', $this->amount);
            }
        } catch (\Throwable $e) {
            PaymentLog::exception('payment.notify.wati.installment_failed', $e, ['txnid' => $this->txnid]);
        }

        if ($this->mode !== 'registration') {
            return;
        }

        // Registration success notifications (only in registration mode)
        try {
            if ($this->phone !== '') {
                $sms->smsgatewayhub_registration_successful($this->phone);
            }
        } catch (\Throwable $e) {
            PaymentLog::exception('payment.notify.sms.registration_failed', $e, ['txnid' => $this->txnid]);
        }

        try {
            if (!empty($this->email)) {
                $sms->email_registration_successful($this->phone, $this->email);
            }
        } catch (\Throwable $e) {
            PaymentLog::exception('payment.notify.email.registration_failed', $e, ['txnid' => $this->txnid]);
        }

        try {
            if ($this->phone !== '') {
                $sms->wati_registration_success($this->phone);
            }
        } catch (\Throwable $e) {
            PaymentLog::exception('payment.notify.wati.registration_failed', $e, ['txnid' => $this->txnid]);
        }
    }
}
