<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Builds every number, chart series and list shown on the admin dashboard.
 *
 * Data model notes (see AccountController / PayumoneyController):
 * - Customers are users with role_id = 0. status = 1 means registration finished;
 *   status NULL means they stopped part-way (step 6 details, 7 plan chosen, 8 payment).
 * - redemptions = one plan account per customer (status 1 active, 0 closed).
 * - redemption_items = the instalments of an account. Only the current one is
 *   'pending'; later ones are 'unpaid'; 'request_approval' waits for an admin.
 * - temp_transactions only keeps payment attempts that did not finish.
 *
 * Visibility follows the existing screens: Admin (2) and Staff (3) see only the
 * money they recorded (transactions.user_behalf), as on the Transactions page;
 * Staff also see only customers they created (users.created_by_staff_id).
 */
class DashboardStats
{
    public const PERIODS = ['day' => 'Day', 'week' => 'This week', 'month' => 'This month', 'year' => 'This year', 'all' => 'All time'];

    private const PLAN_TREASURE = 1;
    private const PLAN_FORTUNE = 2;

    private int $userId;
    private int $role;
    private string $period;
    private Carbon $today;
    /** The day used by the 'day' filter (defaults to today, never in the future). */
    private Carbon $day;
    /** Start and end of the 'custom' (From – To) filter. */
    private ?Carbon $from = null;
    private ?Carbon $to = null;

    public function __construct(object $user, string $period, ?string $date = null, ?string $from = null, ?string $to = null)
    {
        $this->userId = (int) $user->id;
        $this->role = (int) $user->role_id;
        $this->today = Carbon::today();

        // Old links used ?period=today; a ?date= on its own also means the day filter.
        if ($period === 'today' || ($period === '' && $date)) {
            $period = 'day';
        }
        $this->period = array_key_exists($period, self::PERIODS) || $period === 'custom' ? $period : 'month';

        $this->day = self::parseDate($date, $this->today) ?? $this->today->copy();

        if ($this->period === 'custom') {
            $this->from = self::parseDate($from, $this->today);
            $this->to = self::parseDate($to, $this->today) ?? $this->today->copy();
            if (!$this->from) {
                // A range needs a start date; without one fall back to the month.
                $this->period = 'month';
            } elseif ($this->from->gt($this->to)) {
                [$this->from, $this->to] = [$this->to, $this->from];
            }
        }
    }

    /** A valid Y-m-d date that is not after $max, or null. */
    private static function parseDate(?string $value, Carbon $max): ?Carbon
    {
        if (!$value || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        try {
            $d = Carbon::createFromFormat('!Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }
        return $d->format('Y-m-d') === $value && $d->lte($max) ? $d : null;
    }

    /* ------------------------------------------------------------------ access */

    public function can(string $section): bool
    {
        return match ($section) {
            'customers' => in_array($this->role, [1, 2, 3], true),
            'enquiries', 'approvals', 'staff' => in_array($this->role, [1, 2], true),
            default => true,
        };
    }

    private function scopesMoney(): bool
    {
        return in_array($this->role, [2, 3], true);
    }

    private function scopesCustomers(): bool
    {
        return $this->role === 3;
    }

    /* ----------------------------------------------------------------- helpers */

    /** [start, end] for the selected period, or null for all time. */
    private function periodRange(): ?array
    {
        return match ($this->period) {
            'day' => [$this->day->copy()->startOfDay(), $this->day->copy()->endOfDay()],
            // Weeks run Monday to Sunday.
            'week' => [$this->today->copy()->startOfWeek(Carbon::MONDAY), $this->today->copy()->endOfWeek(Carbon::SUNDAY)],
            'month' => [$this->today->copy()->startOfMonth(), $this->today->copy()->endOfMonth()->endOfDay()],
            'year' => [$this->today->copy()->startOfYear(), $this->today->copy()->endOfYear()],
            'custom' => [$this->from->copy()->startOfDay(), $this->to->copy()->endOfDay()],
            default => null,
        };
    }

    /** [start, end] of the selected period for display and links, or null for all time. */
    public function range(): ?array
    {
        return $this->periodRange();
    }

    private function inPeriod(Builder $q, string $column): Builder
    {
        if ($range = $this->periodRange()) {
            $q->whereBetween($column, $range);
        }
        return $q;
    }

    private function customers(string $alias = 'u'): Builder
    {
        return DB::table("users as {$alias}")
            ->where("{$alias}.role_id", 0)
            ->when($this->scopesCustomers(), fn ($q) => $q->where("{$alias}.created_by_staff_id", $this->userId));
    }

    private function paidTransactions(): Builder
    {
        return DB::table('transactions as t')
            ->where('t.payment_status', 'paid')
            ->when($this->scopesMoney(), fn ($q) => $q->where('t.user_behalf', $this->userId));
    }

    /** Instalments of active plan accounts, limited to visible customers. */
    private function activeInstalments(): Builder
    {
        return DB::table('redemption_items as ri')
            ->join('redemptions as r', 'r.id', '=', 'ri.redemption_id')
            ->join('users as u', 'u.id', '=', 'r.user_id')
            ->where('r.status', 1)
            ->when($this->scopesCustomers(), fn ($q) => $q->where('u.created_by_staff_id', $this->userId));
    }

    private static function stepLabel(?int $step): string
    {
        return match ($step) {
            6 => 'Personal details saved',
            7 => 'Plan chosen',
            8 => 'Reached payment',
            default => 'Phone verified',
        };
    }

    private static function paymentLabel(?string $type): string
    {
        return match ($type) {
            'payu' => 'Online (PayU)',
            'cashpay' => 'Cash',
            'upipay' => 'UPI',
            null, '' => 'Other',
            default => ucfirst($type),
        };
    }

    /* ------------------------------------------------------------------- boxes */

    public function boxes(): array
    {
        $b = [];
        $todayStr = $this->today->toDateString();

        if ($this->can('customers')) {
            $b['customers_total'] = (clone $this->customers())->where('u.status', 1)->count();
            $b['customers_new'] = $this->inPeriod((clone $this->customers())->where('u.status', 1), 'u.created_at')->count();
            $b['signups_incomplete'] = (clone $this->customers())->whereNull('u.status')->count();
            $b['signups_incomplete_new'] = $this->inPeriod((clone $this->customers())->whereNull('u.status'), 'u.created_at')->count();
        }

        $collection = $this->inPeriod($this->paidTransactions(), 't.created_at')
            ->selectRaw('COUNT(*) as c, COALESCE(SUM(t.payment_amount),0) as s')->first();
        $b['collection'] = (float) $collection->s;
        $b['collection_count'] = (int) $collection->c;

        // Collection on the picked day (today unless a date was chosen).
        $dayCollection = $this->paidTransactions()->whereDate('t.created_at', $this->day->toDateString())
            ->selectRaw('COUNT(*) as c, COALESCE(SUM(t.payment_amount),0) as s')->first();
        $b['collection_day'] = (float) $dayCollection->s;
        $b['collection_day_count'] = (int) $dayCollection->c;

        // Month to date, up to the picked day (shown instead of the day box while filtering by day).
        $mtd = $this->paidTransactions()
            ->whereBetween('t.created_at', [$this->day->copy()->startOfMonth(), $this->day->copy()->endOfDay()])
            ->selectRaw('COUNT(*) as c, COALESCE(SUM(t.payment_amount),0) as s')->first();
        $b['collection_mtd'] = (float) $mtd->s;
        $b['collection_mtd_count'] = (int) $mtd->c;

        $byPlan = $this->inPeriod($this->paidTransactions(), 't.created_at')
            ->join('redemption_items as ri', 'ri.transaction_id', '=', 't.id')
            ->join('redemptions as r', 'r.id', '=', 'ri.redemption_id')
            ->groupBy('r.plan_id')
            ->selectRaw('r.plan_id, COUNT(*) as c, COUNT(DISTINCT r.user_id) as customers, SUM(t.payment_amount) as s, COALESCE(SUM(ri.receivable_gold),0) as g')
            ->get()->keyBy('plan_id');
        foreach ([self::PLAN_TREASURE => 'treasure', self::PLAN_FORTUNE => 'fortune'] as $id => $key) {
            $row = $byPlan->get($id);
            $b["{$key}_amount"] = (float) ($row->s ?? 0);
            $b["{$key}_payments"] = (int) ($row->c ?? 0);
            $b["{$key}_customers"] = (int) ($row->customers ?? 0);
        }
        $b['fortune_gold'] = (float) ($byPlan->get(self::PLAN_FORTUNE)->g ?? 0);

        $accounts = DB::table('redemptions as r')
            ->join('users as u', 'u.id', '=', 'r.user_id')
            ->when($this->scopesCustomers(), fn ($q) => $q->where('u.created_by_staff_id', $this->userId))
            ->selectRaw('SUM(r.status = 1) as active, SUM(r.status = 0) as closed')->first();
        $b['accounts_active'] = (int) $accounts->active;
        $b['accounts_closed'] = (int) $accounts->closed;

        $due = (clone $this->activeInstalments())->where('ri.status', 'pending')
            ->whereDate('ri.due_date_start', '<=', $todayStr)
            ->selectRaw("COUNT(*) as c, COALESCE(SUM(ri.installment_amount),0) as s,
                SUM(ri.due_date_end < ?) as overdue_c,
                COALESCE(SUM(CASE WHEN ri.due_date_end < ? THEN ri.installment_amount END),0) as overdue_s", [$todayStr, $todayStr])
            ->first();
        $b['due_count'] = (int) $due->c;
        $b['due_amount'] = (float) $due->s;
        $b['overdue_count'] = (int) $due->overdue_c;
        $b['overdue_amount'] = (float) $due->overdue_s;

        $failed = $this->inPeriod(DB::table('temp_transactions as tt'), 'tt.created_at')
            ->whereIn('tt.payment_status', ['created', 'unpaid'])
            ->when($this->scopesMoney(), fn ($q) => $q->where('tt.user_behalf', $this->userId))
            ->selectRaw('COUNT(*) as c, COALESCE(SUM(tt.grand_total),0) as s')->first();
        $b['failed_count'] = (int) $failed->c;
        $b['failed_amount'] = (float) $failed->s;

        if ($this->can('enquiries')) {
            $b['enquiries'] = $this->inPeriod(DB::table('contact as c'), 'c.created_at')->count();
        }
        if ($this->can('approvals')) {
            $b['approvals'] = DB::table('redemption_items')->where('status', 'request_approval')->count();
        }

        $b['gold_rate'] = (float) DB::table('business_settings')
            ->where('type', 'gold_rate_in_1gram_per_day')->value('value');

        return $b;
    }

    /* ------------------------------------------------------------------ charts */

    public function charts(): array
    {
        $months = collect(range(11, 0))->map(fn ($i) => $this->today->copy()->startOfMonth()->subMonths($i));
        $monthKeys = $months->map->format('Y-m')->all();
        $monthLabels = $months->map->format('M y')->all();
        $from12 = $months->first()->copy()->startOfDay();

        $days = collect(range(29, 0))->map(fn ($i) => $this->today->copy()->subDays($i));
        $dayKeys = $days->map->toDateString()->all();
        $dayLabels = $days->map->format('d M')->all();

        $fill = fn (array $keys, $rows, string $field = 's') =>
            array_map(fn ($k) => round((float) ($rows[$k]->$field ?? 0), 2), $keys);

        // Collection trend: monthly (12 months) and daily (30 days).
        $monthly = $this->paidTransactions()->where('t.created_at', '>=', $from12)
            ->groupByRaw("DATE_FORMAT(t.created_at, '%Y-%m')")
            ->selectRaw("DATE_FORMAT(t.created_at, '%Y-%m') as k, SUM(t.payment_amount) as s, COUNT(*) as c")
            ->get()->keyBy('k');
        $daily = $this->paidTransactions()->where('t.created_at', '>=', $days->first())
            ->groupByRaw('DATE(t.created_at)')
            ->selectRaw('DATE(t.created_at) as k, SUM(t.payment_amount) as s, COUNT(*) as c')
            ->get()->keyBy('k');

        $charts = [
            'collection' => [
                'monthly' => ['labels' => $monthLabels, 'amount' => $fill($monthKeys, $monthly), 'count' => $fill($monthKeys, $monthly, 'c')],
                'daily' => ['labels' => $dayLabels, 'amount' => $fill($dayKeys, $daily), 'count' => $fill($dayKeys, $daily, 'c')],
            ],
        ];

        // Payment method split for the selected period.
        $methods = $this->inPeriod($this->paidTransactions(), 't.created_at')
            ->groupBy('t.payment_type')->selectRaw('t.payment_type as k, SUM(t.payment_amount) as s')
            ->orderByDesc('s')->get();
        $charts['methods'] = [
            'labels' => $methods->map(fn ($r) => self::paymentLabel($r->k))->all(),
            'values' => $methods->map(fn ($r) => (float) $r->s)->all(),
        ];

        // Golden Fortune gold accumulated per month (grams).
        $gold = $this->paidTransactions()->where('t.created_at', '>=', $from12)
            ->join('redemption_items as ri', 'ri.transaction_id', '=', 't.id')
            ->join('redemptions as r', 'r.id', '=', 'ri.redemption_id')
            ->where('r.plan_id', self::PLAN_FORTUNE)
            ->groupByRaw("DATE_FORMAT(t.created_at, '%Y-%m')")
            ->selectRaw("DATE_FORMAT(t.created_at, '%Y-%m') as k, SUM(ri.receivable_gold) as s")
            ->get()->keyBy('k');
        $charts['gold'] = ['labels' => $monthLabels, 'values' => $fill($monthKeys, $gold)];

        $charts['gold_rate'] = $this->goldRateSeries();

        // Instalment health of active accounts.
        $todayStr = $this->today->toDateString();
        $inst = (clone $this->activeInstalments())
            ->selectRaw("SUM(ri.status = 'paid') as paid,
                SUM(ri.status = 'pending' AND ri.due_date_end < ?) as overdue,
                SUM(ri.status = 'pending' AND ri.due_date_start <= ? AND ri.due_date_end >= ?) as due,
                SUM(ri.status = 'unpaid' OR (ri.status = 'pending' AND ri.due_date_start > ?)) as upcoming,
                SUM(ri.status = 'request_approval') as approval", [$todayStr, $todayStr, $todayStr, $todayStr])
            ->first();
        $charts['instalments'] = [
            'labels' => ['Paid', 'Due now', 'Overdue', 'Upcoming', 'Awaiting approval'],
            'values' => [(int) $inst->paid, (int) $inst->due, (int) $inst->overdue, (int) $inst->upcoming, (int) $inst->approval],
        ];

        if ($this->can('customers')) {
            $growth = (clone $this->customers())->where('u.status', 1)->where('u.created_at', '>=', $from12)
                ->groupByRaw("DATE_FORMAT(u.created_at, '%Y-%m')")
                ->selectRaw("DATE_FORMAT(u.created_at, '%Y-%m') as k, COUNT(*) as s")
                ->get()->keyBy('k');
            $charts['growth'] = ['labels' => $monthLabels, 'values' => $fill($monthKeys, $growth)];

            // Signup funnel: each stage counts everyone who got at least that far.
            $f = (clone $this->customers())
                ->leftJoin('userdetails as d', 'd.user_id', '=', 'u.id')
                ->selectRaw('COUNT(DISTINCT u.id) as started,
                    COUNT(DISTINCT CASE WHEN u.status = 1 OR u.step >= 6 THEN u.id END) as details,
                    COUNT(DISTINCT CASE WHEN u.status = 1 OR u.step >= 7 THEN u.id END) as plan,
                    COUNT(DISTINCT CASE WHEN u.status = 1 OR u.step >= 8 THEN u.id END) as payment,
                    COUNT(DISTINCT CASE WHEN u.status = 1 THEN u.id END) as done,
                    COUNT(DISTINCT CASE WHEN d.ekyc IS NOT NULL THEN u.id END) as ekyc,
                    COUNT(DISTINCT CASE WHEN d.esign IS NOT NULL THEN u.id END) as esign')
                ->first();
            $charts['funnel'] = [
                'labels' => ['Phone verified', 'Details saved', 'Plan chosen', 'Reached payment', 'Registered'],
                'values' => [(int) $f->started, (int) $f->details, (int) $f->plan, (int) $f->payment, (int) $f->done],
                'ekyc' => (int) $f->ekyc,
                'esign' => (int) $f->esign,
            ];
        }

        return $charts;
    }

    /* ------------------------------------------------------------------- lists */

    public function lists(): array
    {
        $todayStr = $this->today->toDateString();
        $l = [];

        $latestPlan = DB::raw('(SELECT r1.user_id, p.name AS plan_name FROM redemptions r1
            JOIN plans p ON p.id = r1.plan_id
            WHERE r1.id IN (SELECT MAX(id) FROM redemptions GROUP BY user_id)) as lp');

        $l['payments'] = $this->paidTransactions()
            ->leftJoin('users as u', 'u.id', '=', 't.user_id')
            ->leftJoin('users as s', 's.id', '=', 't.user_behalf')
            ->leftJoin('redemption_items as ri', 'ri.transaction_id', '=', 't.id')
            ->leftJoin('redemptions as r', 'r.id', '=', 'ri.redemption_id')
            ->leftJoin('plans as p', 'p.id', '=', 'r.plan_id')
            ->orderByDesc('t.created_at')->limit(8)
            ->get(['u.id as user_id', 'u.fullname', 't.payment_amount', 't.payment_type', 't.created_at', 's.fullname as staff', 'p.name as plan_name', 'ri.installment_no'])
            ->map(function ($r) { $r->method = self::paymentLabel($r->payment_type); return $r; });

        $instalmentCols = ['u.id as user_id', 'u.fullname', 'u.phone', 'p.name as plan_name', 'ri.installment_no', 'ri.installment_amount', 'ri.due_date_start', 'ri.due_date_end'];

        $l['due_soon'] = (clone $this->activeInstalments())
            ->join('plans as p', 'p.id', '=', 'r.plan_id')
            ->where('ri.status', 'pending')
            ->whereDate('ri.due_date_end', '>=', $todayStr)
            ->whereDate('ri.due_date_start', '<=', $this->today->copy()->addDays(7)->toDateString())
            ->orderBy('ri.due_date_end')->limit(8)->get($instalmentCols);

        $l['overdue'] = (clone $this->activeInstalments())
            ->join('plans as p', 'p.id', '=', 'r.plan_id')
            ->where('ri.status', 'pending')
            ->whereDate('ri.due_date_end', '<', $todayStr)
            ->orderBy('ri.due_date_end')->limit(8)->get($instalmentCols)
            ->map(function ($r) { $r->days_late = Carbon::parse($r->due_date_end)->diffInDays($this->today); return $r; });

        $l['maturing'] = DB::table('redemptions as r')
            ->join('users as u', 'u.id', '=', 'r.user_id')
            ->join('plans as p', 'p.id', '=', 'r.plan_id')
            ->when($this->scopesCustomers(), fn ($q) => $q->where('u.created_by_staff_id', $this->userId))
            ->where('r.status', 1)
            ->whereDate('r.maturity_date_start', '<=', $this->today->copy()->addDays(30)->toDateString())
            ->whereDate('r.maturity_date_end', '>=', $todayStr)
            ->orderBy('r.maturity_date_start')->limit(8)
            ->get(['u.id as user_id', 'u.fullname', 'u.phone', 'p.name as plan_name', 'r.maturity_date_start', 'r.maturity_date_end']);

        $l['closed'] = DB::table('redemptions as r')
            ->join('users as u', 'u.id', '=', 'r.user_id')
            ->join('plans as p', 'p.id', '=', 'r.plan_id')
            ->when($this->scopesCustomers(), fn ($q) => $q->where('u.created_by_staff_id', $this->userId))
            ->where('r.status', 0)
            ->whereBetween('r.closing_date', [$this->today->copy()->startOfMonth()->toDateString(), $this->today->copy()->endOfMonth()->toDateString()])
            ->orderByDesc('r.closing_date')->limit(8)
            ->get(['u.id as user_id', 'u.fullname', 'p.name as plan_name', 'r.closing_date', 'r.closing_amount', 'r.closing_remark']);

        $failedQuery = DB::table('temp_transactions as tt')
            ->whereIn('tt.payment_status', ['created', 'unpaid'])
            ->when($this->scopesMoney(), fn ($q) => $q->where('tt.user_behalf', $this->userId));
        $l['failed'] = $failedQuery->orderByDesc('tt.created_at')->limit(8)
            ->get(['tt.name', 'tt.phone', 'tt.grand_total', 'tt.payment_status', 'tt.created_at']);

        if ($this->can('customers')) {
            $l['customers'] = (clone $this->customers())->where('u.status', 1)
                ->leftJoin($latestPlan, 'lp.user_id', '=', 'u.id')
                ->orderByDesc('u.created_at')->limit(8)
                ->get(['u.id as user_id', 'u.fullname', 'u.phone', 'u.created_at', 'lp.plan_name']);

            $l['incomplete'] = (clone $this->customers())->whereNull('u.status')
                ->orderByDesc('u.updated_at')->limit(8)
                ->get(['u.id as user_id', 'u.fullname', 'u.phone', 'u.step', 'u.updated_at'])
                ->map(function ($r) { $r->step_label = self::stepLabel($r->step === null ? null : (int) $r->step); return $r; });

            $l['occasions'] = $this->occasions();
        }

        if ($this->can('enquiries')) {
            $l['enquiries'] = DB::table('contact')->orderByDesc('created_at')->limit(5)
                ->get(['id', 'name', 'phone', 'description', 'created_at']);
        }

        if ($this->can('staff')) {
            $l['staff'] = $this->staffPerformance();
        }

        return $l;
    }

    /**
     * Daily 22KT gold rate for the selected period (last 30 days for the day
     * filter, all saved history for all time). A day with no save keeps the
     * previous day's rate; days before the first saved rate are left empty.
     */
    private function goldRateSeries(): array
    {
        $empty = ['labels' => [], 'values' => [], 'since' => null];
        try {
            $first = DB::table('gold_rate_history')->min('rate_date');
        } catch (\Throwable) {
            return $empty; // Table not migrated yet.
        }
        if (!$first) {
            return $empty;
        }

        $end = $this->today->copy();
        $range = $this->periodRange();
        if ($this->period === 'custom' || in_array($this->period, ['week', 'month', 'year'], true)) {
            [$start, $end] = [$range[0]->copy()->startOfDay(), $range[1]->copy()->startOfDay()->min($this->today)];
        } elseif ($this->period === 'all') {
            $start = Carbon::parse($first);
        } else {
            $end = $this->day->copy();
            $start = $end->copy()->subDays(29);
        }

        $rows = DB::table('gold_rate_history')->whereBetween('rate_date', [$start->toDateString(), $end->toDateString()])
            ->pluck('rate', 'rate_date');
        // The rate in force when the range starts, if it was saved earlier.
        $last = DB::table('gold_rate_history')->where('rate_date', '<', $start->toDateString())
            ->orderByDesc('rate_date')->value('rate');

        $labels = $values = [];
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $key = $d->toDateString();
            if (isset($rows[$key])) {
                $last = $rows[$key];
            }
            $labels[] = $d->format('d M');
            $values[] = $last === null ? null : (float) $last;
        }

        return ['labels' => $labels, 'values' => $values, 'since' => Carbon::parse($first)->format('d M Y')];
    }

    /** Birthdays, spouse birthdays and anniversaries in the next 7 days. */
    private function occasions(): array
    {
        $rows = (clone $this->customers())->where('u.status', 1)
            ->join('userdetails as d', 'd.user_id', '=', 'u.id')
            ->where(fn ($q) => $q->whereNotNull('d.dob')->orWhereNotNull('d.marriage_date')->orWhereNotNull('d.spouse_dob'))
            ->get(['u.id as user_id', 'u.fullname', 'u.phone', 'd.dob', 'd.marriage_date', 'd.spouse_name', 'd.spouse_dob']);

        $out = ['birthdays' => [], 'anniversaries' => []];
        $end = $this->today->copy()->addDays(7);

        $next = function (?string $date): ?Carbon {
            if (!$date || str_starts_with($date, '0000')) {
                return null;
            }
            try {
                $d = Carbon::parse($date);
            } catch (\Throwable) {
                return null;
            }
            // Feb 29 falls back to Feb 28 in non-leap years.
            $n = Carbon::create($this->today->year, $d->month, min($d->day, Carbon::create($this->today->year, $d->month, 1)->daysInMonth));
            return $n->lt($this->today) ? $n->addYear() : $n;
        };

        foreach ($rows as $r) {
            foreach ([['dob', 'birthdays', 'Birthday'], ['spouse_dob', 'birthdays', 'Spouse birthday'], ['marriage_date', 'anniversaries', 'Anniversary']] as [$col, $bucket, $label]) {
                $n = $next($r->$col);
                if ($n && $n->lte($end)) {
                    $out[$bucket][] = (object) [
                        'user_id' => $r->user_id,
                        'fullname' => $r->fullname,
                        'phone' => $r->phone,
                        'label' => $col === 'spouse_dob' && $r->spouse_name ? "{$label} ({$r->spouse_name})" : $label,
                        'date' => $n,
                        'is_today' => $n->isSameDay($this->today),
                    ];
                }
            }
        }

        foreach ($out as &$list) {
            usort($list, fn ($a, $b) => $a->date <=> $b->date);
        }
        return $out;
    }

    /** Customers added and money recorded by each team member in the period. */
    private function staffPerformance()
    {
        $money = $this->inPeriod(DB::table('transactions as t'), 't.created_at')
            ->where('t.payment_status', 'paid')->whereNotNull('t.user_behalf')
            ->groupBy('t.user_behalf')
            ->selectRaw('t.user_behalf as id, COUNT(*) as payments, SUM(t.payment_amount) as amount')
            ->get()->keyBy('id');
        $added = $this->inPeriod(DB::table('users as u'), 'u.created_at')
            ->where('u.role_id', 0)->whereNotNull('u.created_by_staff_id')
            ->groupBy('u.created_by_staff_id')
            ->selectRaw('u.created_by_staff_id as id, COUNT(*) as customers')
            ->get()->keyBy('id');

        $roles = DB::table('roles')->pluck('name', 'id');

        return DB::table('users')->whereIn('role_id', [1, 2, 3, 4])->orderBy('fullname')
            ->get(['id', 'fullname', 'role_id', 'status'])
            ->map(function ($s) use ($money, $added, $roles) {
                $s->role = ucfirst($roles[$s->role_id] ?? '');
                $s->payments = (int) ($money[$s->id]->payments ?? 0);
                $s->amount = (float) ($money[$s->id]->amount ?? 0);
                $s->customers = (int) ($added[$s->id]->customers ?? 0);
                return $s;
            })
            ->sortByDesc(fn ($s) => [$s->amount, $s->customers])->values();
    }

    public function period(): string
    {
        return $this->period;
    }

    public function day(): Carbon
    {
        return $this->day->copy();
    }

    public function today(): Carbon
    {
        return $this->today->copy();
    }

    /** Short label for badges: '14 Dec 2026', 'This month', '01 Nov – 15 Nov 2026', 'All time'. */
    public function periodLabel(): string
    {
        return match ($this->period) {
            'day' => $this->day->format('d M Y'),
            'custom' => $this->rangeText(),
            default => self::PERIODS[$this->period],
        };
    }

    /** The dates the period covers: '01 Dec 2026 – 31 Dec 2026', or 'All records'. */
    public function rangeText(): string
    {
        $r = $this->periodRange();
        if (!$r) {
            return 'All records';
        }
        [$a, $b] = $r;
        if ($a->isSameDay($b)) {
            return $a->format('d M Y');
        }
        return $a->format($a->year === $b->year ? 'd M' : 'd M Y') . ' – ' . $b->format('d M Y');
    }

    /** Query string for list pages opened from a box: ['from' => .., 'to' => ..] or [] for all time. */
    public function rangeParams(): array
    {
        $r = $this->periodRange();
        return $r ? ['from' => $r[0]->toDateString(), 'to' => $r[1]->toDateString()] : [];
    }

    public function from(): ?Carbon
    {
        return $this->from?->copy();
    }

    public function to(): ?Carbon
    {
        return $this->to?->copy();
    }

    /** Words for sentences: 'today', 'on 12 Dec 2026', 'this month', 'all time'. */
    public function periodWords(): string
    {
        if ($this->period === 'day') {
            return $this->day->isSameDay($this->today) ? 'today' : 'on ' . $this->day->format('d M Y');
        }
        if ($this->period === 'custom') {
            return 'from ' . $this->rangeText();
        }
        return match ($this->period) {
            'week' => 'this week',
            'month' => 'this month',
            'year' => 'this year',
            default => 'all time',
        };
    }

    /** Indian-style rupee amount: ₹12,34,567 (no paise unless asked). */
    public static function inr(float|int|string|null $amount, int $decimals = 0): string
    {
        $amount = (float) $amount;
        $negative = $amount < 0;
        $parts = explode('.', number_format(abs($amount), $decimals, '.', ''));
        $int = $parts[0];
        if (strlen($int) > 3) {
            $last3 = substr($int, -3);
            $rest = substr($int, 0, -3);
            $int = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest) . ',' . $last3;
        }
        return ($negative ? '-' : '') . '₹' . $int . (isset($parts[1]) ? '.' . $parts[1] : '');
    }
}
