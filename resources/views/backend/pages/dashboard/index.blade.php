@extends('backend.layouts.app')

@section('page.name', 'Dashboard')

@php
    $inr = fn ($n) => \App\Services\DashboardStats::inr($n);
    $pl = fn ($count, $word) => $count . ' ' . \Illuminate\Support\Str::plural($word, $count);
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $periodLabel = $stats->periodLabel();
    $periodWord = $stats->periodWords();
    $day = $stats->day();
    $isToday = $day->isSameDay($stats->today());
    $dayLink = fn ($d) => route('backend.dashboard', ['period' => 'day', 'date' => $d->toDateString()]);
    $userName = auth()->user()->fullname ?: 'Admin';
    $fmtDate = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('d M Y') : '-';
    $customerLink = fn ($id) => $stats->can('customers') && $id ? route('Customer.list_account', $id) : null;
@endphp

@section('page.content')
<style>
    .mw-dash { --mw-gold: #b8862d; --mw-gold-soft: rgba(184, 134, 45, .12); }
    .mw-dash .mw-hero { background: linear-gradient(120deg, #2a1f12 0%, #4a3416 55%, #8a6223 100%); color: #fff; border-radius: 10px; }
    .mw-dash .mw-hero .eyebrow { color: #e6c27a; letter-spacing: .18em; font-size: 11px; font-weight: 600; text-transform: uppercase; }
    .mw-dash .mw-hero h2 { color: #fff; }
    .mw-dash .mw-hero .text-white-50 { color: rgba(255,255,255,.7) !important; }
    .mw-dash .mw-period .btn { border-color: rgba(255,255,255,.35); color: #fff; }
    .mw-dash .mw-period .btn.active { background: #e6c27a; border-color: #e6c27a; color: #2a1f12; font-weight: 600; }
    .mw-dash .mw-period .btn.disabled { opacity: .4; }
    /* Bootstrap's outline-light turns white on hover, which hid the white label. */
    .mw-dash .mw-period .btn:not(.active):hover,
    .mw-dash .mw-period .btn:not(.active):focus-visible { background: rgba(230, 194, 122, .22); border-color: #e6c27a; color: #fff; }
    .mw-dash .mw-period .btn.active:hover { background: #f0d08e; border-color: #f0d08e; color: #2a1f12; }
    .mw-dash .mw-range-form label { color: rgba(255,255,255,.75); }
    .mw-dash .mw-range-form .form-control { width: 140px; background: rgba(0,0,0,.18); border-color: rgba(255,255,255,.35); color: #fff; color-scheme: dark; }
    .mw-dash .mw-range-form .form-control:focus { border-color: #e6c27a; box-shadow: 0 0 0 .2rem rgba(230, 194, 122, .35); }
    .mw-dash .mw-range-form.is-active .form-control { border-color: #e6c27a; }
    .mw-dash .mw-range-form .mw-apply { background: #e6c27a; border-color: #e6c27a; color: #2a1f12; font-weight: 600; }
    .mw-dash .mw-range-form .mw-apply:hover { background: #f0d08e; border-color: #f0d08e; color: #2a1f12; }
    @media (max-width: 575.98px) { .mw-dash .mw-range-form .form-control { width: 128px; } }
    .mw-dash .mw-date-btn { display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
    .mw-dash .mw-date-btn input[type="date"] { background: transparent; border: 0; padding: 0; color: inherit; font: inherit; font-weight: inherit; outline: none; cursor: pointer; width: 128px; color-scheme: dark; }
    .mw-dash .mw-date-btn.active input[type="date"] { color-scheme: light; }
    .mw-dash .mw-date-btn:focus-within { box-shadow: 0 0 0 .2rem rgba(230, 194, 122, .5); }
    .mw-dash .mw-stat { border: 0; border-radius: 10px; height: 100%; transition: transform .15s, box-shadow .15s; }
    .mw-dash a.mw-stat-link:hover .mw-stat { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(0,0,0,.08); }
    .mw-dash .mw-stat .mw-icon { display: inline-flex; font-size: 20px; line-height: 1; opacity: .6; color: var(--mw-gold); flex-shrink: 0; margin-left: auto; }
    .mw-dash .mw-stat .mw-label { font-size: 14px; font-weight: 700; line-height: 1.3; color: var(--bs-emphasis-color, #313a46); }
    .mw-dash .mw-stat .mw-value { font-size: 24px; font-weight: 700; line-height: 1.2; margin: 10px 0 2px; white-space: nowrap; }
    @media (min-width: 768px) and (max-width: 1199.98px) { .mw-dash .mw-stat .mw-value { font-size: 20px; } }
    @media (max-width: 575.98px) { .mw-dash .mw-stat .mw-value { font-size: 18px; } .mw-dash .mw-stat .card-body { padding: 12px !important; } }
    .mw-dash .mw-stat .mw-sub { font-size: 12px; }
    .mw-dash .card-title-row { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 12px; }
    .mw-dash .card-title-row h5 { margin: 0; font-size: 15px; }
    .mw-dash .mw-list { max-height: 360px; overflow-y: auto; }
    .mw-dash .mw-list .mw-row { display: flex; align-items: center; gap: 10px; padding: 9px 0; border-bottom: 1px dashed rgba(128,128,128,.2); }
    .mw-dash .mw-list .mw-row:last-child { border-bottom: 0; }
    .mw-dash .mw-avatar { width: 34px; height: 34px; border-radius: 50%; background: var(--mw-gold-soft); color: var(--mw-gold); font-weight: 700; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 13px; text-transform: uppercase; }
    .mw-dash .mw-row .mw-main { min-width: 0; flex: 1; }
    .mw-dash .mw-row .mw-name { font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: block; }
    .mw-dash .mw-row .mw-meta { font-size: 12px; }
    .mw-dash .mw-row .mw-end { text-align: end; font-size: 12px; white-space: nowrap; }
    .mw-dash .mw-empty { padding: 28px 0; text-align: center; font-size: 13px; }
    .mw-dash .mw-toggle .btn { padding: 2px 10px; font-size: 12px; }
    .mw-dash .mw-toggle .btn.active { background: var(--mw-gold); border-color: var(--mw-gold); color: #fff; }
    .mw-dash .nav-tabs.mw-tabs .nav-link { padding: 4px 10px; font-size: 13px; }
    .mw-dash .nav-tabs.mw-tabs .nav-link.active { color: var(--mw-gold); border-bottom-color: var(--mw-gold); }
    .mw-dash .badge-soft-gold { background: var(--mw-gold-soft); color: var(--mw-gold); }
</style>

<div class="col-12 mw-dash">

    {{-- ===================================================== header --}}
    @php
        $range = $stats->range();
        $todayStr = $stats->today()->toDateString();
        $rangeFrom = $period === 'custom' ? $stats->from() : ($range[0] ?? null);
        $rangeTo = $period === 'custom' ? $stats->to() : (isset($range[1]) ? $range[1]->copy()->min($stats->today()) : null);
    @endphp
    <div class="mw-hero px-3 px-md-4 py-3 mb-3">
        {{-- Row 1: greeting. --}}
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
            <div>
                <div class="eyebrow">Your business at a glance</div>
                <h2 class="h4 my-1">{{ $greeting }}, {{ $userName }}</h2>
                <div class="text-white-50">Here's what's happening at Motiwala {{ $periodWord }}.
                    Today's 22KT gold rate: <strong class="text-white">{{ $inr($boxes['gold_rate']) }}/g</strong></div>
            </div>
        </div>

        {{-- Row 2: custom From – To range (left), quick periods and approvals (right). --}}
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2">
            <form method="GET" action="{{ route('backend.dashboard') }}" class="mw-range-form d-flex flex-wrap align-items-center gap-2 {{ $period === 'custom' ? 'is-active' : '' }}" aria-label="Custom date range">
                <input type="hidden" name="period" value="custom">
                <label class="mb-0 small" for="mw-from">From</label>
                <input type="date" id="mw-from" name="from" class="form-control form-control-sm" required
                    value="{{ $rangeFrom?->toDateString() }}" max="{{ $todayStr }}">
                <label class="mb-0 small" for="mw-to">To</label>
                <input type="date" id="mw-to" name="to" class="form-control form-control-sm" required
                    value="{{ $rangeTo?->toDateString() ?? $todayStr }}" max="{{ $todayStr }}">
                <button type="submit" class="btn btn-sm mw-apply">Apply</button>
            </form>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="btn-group btn-group-sm mw-period" role="group" aria-label="Period">
                    @foreach (['week' => 'Week', 'month' => 'Month', 'year' => 'Year', 'all' => 'All time'] as $key => $label)
                        <a href="{{ route('backend.dashboard', ['period' => $key]) }}"
                            class="btn btn-outline-light {{ $period === $key ? 'active' : '' }}"
                            @if ($period === $key) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                </div>
                @if ($stats->can('approvals'))
                    <a href="{{ route('approvaltransaction.index') }}"
                        class="badge {{ $boxes['approvals'] ? 'bg-danger' : 'bg-dark bg-opacity-25 border border-light border-opacity-25' }} text-white text-decoration-none px-2 py-2">
                        <i class="ri-checkbox-circle-line me-1"></i>{{ $boxes['approvals'] }} awaiting approval
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- ===================================================== stat boxes --}}
    @php
        $cards = [];
        // Boxes open the matching list, filtered to the same dates as the dashboard.
        $rp = $stats->rangeParams();
        $customersUrl = fn (array $q = []) => $stats->can('customers') ? route('Customer.index', $q) : null;
        if ($stats->can('customers')) {
            $cards[] = ['label' => 'Total customers', 'value' => number_format($boxes['customers_total']), 'sub' => '+' . $boxes['customers_new'] . ' joined ' . $periodWord, 'icon' => 'ri-group-line', 'link' => $customersUrl(['only' => 'registered'])];
            $cards[] = ['label' => 'New customers', 'value' => number_format($boxes['customers_new']), 'sub' => 'Registered ' . $periodWord, 'icon' => 'ri-user-add-line', 'link' => $customersUrl(['only' => 'registered'] + $rp)];
            $cards[] = ['label' => 'Incomplete signups', 'value' => number_format($boxes['signups_incomplete']), 'sub' => $boxes['signups_incomplete_new'] . ' started ' . $periodWord . ', not finished', 'icon' => 'ri-user-unfollow-line', 'link' => $customersUrl(['only' => 'incomplete'])];
        }
        $cards[] = ['label' => 'Collection', 'value' => $inr($boxes['collection']), 'sub' => $pl($boxes['collection_count'], 'payment') . ' ' . $periodWord, 'icon' => 'ri-wallet-3-line', 'link' => route('transaction.index', $rp)];
        if ($period === 'day') {
            $cards[] = ['label' => $day->format('F') . ' so far', 'value' => $inr($boxes['collection_mtd']), 'sub' => $pl($boxes['collection_mtd_count'], 'payment') . ', 1–' . $day->format('d M'), 'icon' => 'ri-calendar-check-line', 'link' => route('backend.dashboard', ['period' => 'month'])];
        } else {
            $cards[] = ['label' => "Today's collection", 'value' => $inr($boxes['collection_day']), 'sub' => $pl($boxes['collection_day_count'], 'payment') . ' today', 'icon' => 'ri-calendar-check-line', 'link' => route('backend.dashboard', ['period' => 'day'])];
        }
        $cards[] = ['label' => 'Golden Treasure', 'value' => $inr($boxes['treasure_amount']), 'sub' => $pl($boxes['treasure_payments'], 'payment') . ' · ' . $pl($boxes['treasure_customers'], 'customer') . '', 'icon' => 'ri-vip-crown-line', 'link' => route('transaction.index', ['plan' => 1] + $rp)];
        $cards[] = ['label' => 'Golden Fortune', 'value' => $inr($boxes['fortune_amount']), 'sub' => number_format($boxes['fortune_gold'], 2) . ' g gold · ' . $pl($boxes['fortune_customers'], 'customer') . '', 'icon' => 'ri-copper-coin-line', 'link' => route('transaction.index', ['plan' => 2] + $rp)];
        $cards[] = ['label' => 'Active plan accounts', 'value' => number_format($boxes['accounts_active']), 'sub' => $boxes['accounts_closed'] . ' closed so far', 'icon' => 'ri-safe-2-line', 'link' => $customersUrl(['status' => 1])];
        $cards[] = ['label' => 'Instalments due now', 'value' => $inr($boxes['due_amount']), 'sub' => $pl($boxes['due_count'], 'instalment') . ' waiting for payment', 'icon' => 'ri-time-line', 'link' => $customersUrl(['only' => 'due']) ?? '#mw-due'];
        $cards[] = ['label' => 'Overdue', 'value' => $inr($boxes['overdue_amount']), 'sub' => $pl($boxes['overdue_count'], 'instalment') . ' past due date', 'icon' => 'ri-alarm-warning-line', 'link' => $customersUrl(['only' => 'overdue']) ?? '#mw-overdue'];
        $cards[] = ['label' => 'Unfinished payments', 'value' => number_format($boxes['failed_count']), 'sub' => $inr($boxes['failed_amount']) . ' not completed ' . $periodWord, 'icon' => 'ri-error-warning-line', 'link' => '#mw-failed'];
        if ($stats->can('enquiries')) {
            $cards[] = ['label' => 'Enquiries', 'value' => number_format($boxes['enquiries']), 'sub' => 'Contact form ' . $periodWord, 'icon' => 'ri-mail-line', 'link' => route('contact.index', $rp)];
        }
    @endphp

    <div class="row g-3 mb-1">
        @foreach ($cards as $c)
            <div class="col-6 col-md-4 col-xl-3">
                @if (!empty($c['link'])) <a href="{{ $c['link'] }}" class="mw-stat-link text-reset text-decoration-none d-block h-100"> @endif
                <div class="card mw-stat mb-0">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <span class="mw-label">{{ $c['label'] }}</span>
                            <span class="mw-icon"><i class="{{ $c['icon'] }}"></i></span>
                        </div>
                        <div class="mw-value">{{ $c['value'] }}</div>
                        <div class="mw-sub text-muted">{{ $c['sub'] }}</div>
                    </div>
                </div>
                @if (!empty($c['link'])) </a> @endif
            </div>
        @endforeach
    </div>

    {{-- ===================================================== charts --}}
    <div class="row g-3 mt-1">
        <div class="col-xl-8">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <div class="card-title-row">
                        <h5>Collection overview</h5>
                        <div class="btn-group btn-group-sm mw-toggle" role="group" aria-label="Chart range">
                            <button type="button" class="btn btn-outline-secondary" data-range="daily">Daily (30 days)</button>
                            <button type="button" class="btn btn-outline-secondary active" data-range="monthly">Monthly (12 months)</button>
                        </div>
                    </div>
                    <div id="mwCollectionChart" style="min-height: 300px;"></div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-4">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <div class="card-title-row">
                        <h5>Collection by plan</h5>
                        <span class="badge badge-soft-gold">{{ $periodLabel }}</span>
                    </div>
                    <div id="mwPlanChart" style="min-height: 280px;"></div>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-4">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <div class="card-title-row">
                        <h5>Payment methods</h5>
                        <span class="badge badge-soft-gold">{{ $periodLabel }}</span>
                    </div>
                    <div id="mwMethodChart" style="min-height: 280px;"></div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-4">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <div class="card-title-row">
                        <h5>Instalment status</h5>
                        <span class="badge badge-soft-gold">Active accounts</span>
                    </div>
                    <div id="mwInstalmentChart" style="min-height: 280px;"></div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-4">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <div class="card-title-row">
                        <h5>Golden Fortune gold collected</h5>
                        <span class="badge badge-soft-gold">grams / month</span>
                    </div>
                    <div id="mwGoldChart" style="min-height: 280px;"></div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <div class="card-title-row">
                        <h5>22KT gold rate (per gram)</h5>
                        <span class="badge badge-soft-gold">Daily · {{ $period === 'day' ? 'last 30 days' : $stats->rangeText() }}</span>
                    </div>
                    <div id="mwGoldRateChart" style="min-height: 260px;"></div>
                    @if ($charts['gold_rate']['since'])
                        <div class="text-muted small mt-1">Rates are recorded each time the gold rate is saved in Settings, from {{ $charts['gold_rate']['since'] }}. A day with no change keeps the previous day's rate.</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Customer growth and Signup funnel charts: hidden for now. Remove this comment to show them again.
        @if ($stats->can('customers'))
            <div class="col-md-6 col-xl-6">
                <div class="card h-100 mb-0">
                    <div class="card-body">
                        <div class="card-title-row">
                            <h5>Customer growth</h5>
                            <span class="badge badge-soft-gold">New registrations / month</span>
                        </div>
                        <div id="mwGrowthChart" style="min-height: 280px;"></div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-6">
                <div class="card h-100 mb-0">
                    <div class="card-body">
                        <div class="card-title-row">
                            <h5>Signup funnel</h5>
                            <span class="text-muted small">e-KYC done: <strong>{{ $charts['funnel']['ekyc'] }}</strong> · e-sign done: <strong>{{ $charts['funnel']['esign'] }}</strong></span>
                        </div>
                        <div id="mwFunnelChart" style="min-height: 280px;"></div>
                    </div>
                </div>
            </div>
        @endif
        --}}
    </div>

    {{-- ===================================================== reminders & lists --}}
    <div class="row g-3 mt-1">

        {{-- Instalments due this week --}}
        <div class="col-md-6 col-xl-4" id="mw-due">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <div class="card-title-row">
                        <h5><i class="ri-time-line text-warning me-1"></i> Due this week</h5>
                        <span class="badge bg-warning-subtle text-warning">{{ count($lists['due_soon']) }}</span>
                    </div>
                    <div class="mw-list">
                        @forelse ($lists['due_soon'] as $r)
                            <div class="mw-row">
                                <span class="mw-avatar">{{ mb_substr($r->fullname ?? '?', 0, 1) }}</span>
                                <div class="mw-main">
                                    @if ($link = $customerLink($r->user_id)) <a href="{{ $link }}" class="mw-name text-reset">{{ $r->fullname }}</a> @else <span class="mw-name">{{ $r->fullname }}</span> @endif
                                    <span class="mw-meta text-muted">{{ $r->plan_name }} · #{{ $r->installment_no }} · {{ $r->phone }}</span>
                                </div>
                                <div class="mw-end"><strong>{{ $inr($r->installment_amount) }}</strong><br><span class="text-muted">by {{ $fmtDate($r->due_date_end) }}</span></div>
                            </div>
                        @empty
                            <div class="mw-empty text-muted">No instalments due in the next 7 days.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Overdue --}}
        <div class="col-md-6 col-xl-4" id="mw-overdue">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <div class="card-title-row">
                        <h5><i class="ri-alarm-warning-line text-danger me-1"></i> Overdue customers</h5>
                        <span class="badge bg-danger-subtle text-danger">{{ $boxes['overdue_count'] }}</span>
                    </div>
                    <div class="mw-list">
                        @forelse ($lists['overdue'] as $r)
                            <div class="mw-row">
                                <span class="mw-avatar">{{ mb_substr($r->fullname ?? '?', 0, 1) }}</span>
                                <div class="mw-main">
                                    @if ($link = $customerLink($r->user_id)) <a href="{{ $link }}" class="mw-name text-reset">{{ $r->fullname }}</a> @else <span class="mw-name">{{ $r->fullname }}</span> @endif
                                    <span class="mw-meta text-muted">{{ $r->plan_name }} · #{{ $r->installment_no }} · {{ $r->phone }}</span>
                                </div>
                                <div class="mw-end"><strong>{{ $inr($r->installment_amount) }}</strong><br><span class="text-danger">{{ $r->days_late }} days late</span></div>
                            </div>
                        @empty
                            <div class="mw-empty text-muted">Nobody is overdue. 🎉</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Maturing --}}
        <div class="col-md-6 col-xl-4">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <div class="card-title-row">
                        <h5><i class="ri-medal-line text-success me-1"></i> Maturing / ready to redeem</h5>
                        <span class="badge bg-success-subtle text-success">{{ count($lists['maturing']) }}</span>
                    </div>
                    <div class="mw-list">
                        @forelse ($lists['maturing'] as $r)
                            <div class="mw-row">
                                <span class="mw-avatar">{{ mb_substr($r->fullname ?? '?', 0, 1) }}</span>
                                <div class="mw-main">
                                    @if ($link = $customerLink($r->user_id)) <a href="{{ $link }}" class="mw-name text-reset">{{ $r->fullname }}</a> @else <span class="mw-name">{{ $r->fullname }}</span> @endif
                                    <span class="mw-meta text-muted">{{ $r->plan_name }} · {{ $r->phone }}</span>
                                </div>
                                <div class="mw-end"><span class="text-muted">from</span> {{ $fmtDate($r->maturity_date_start) }}<br><span class="text-muted">until</span> {{ $fmtDate($r->maturity_date_end) }}</div>
                            </div>
                        @empty
                            <div class="mw-empty text-muted">No plans maturing in the next 30 days.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Recent payments --}}
        <div class="col-md-6 col-xl-4">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <div class="card-title-row">
                        <h5><i class="ri-wallet-3-line me-1" style="color:#b8862d"></i> Recent payments</h5>
                        <a href="{{ route('transaction.index') }}" class="small">View all <i class="ri-arrow-right-line"></i></a>
                    </div>
                    <div class="mw-list">
                        @forelse ($lists['payments'] as $r)
                            <div class="mw-row">
                                <span class="mw-avatar">{{ mb_substr($r->fullname ?? '?', 0, 1) }}</span>
                                <div class="mw-main">
                                    @if ($link = $customerLink($r->user_id)) <a href="{{ $link }}" class="mw-name text-reset">{{ $r->fullname ?? 'Unknown' }}</a> @else <span class="mw-name">{{ $r->fullname ?? 'Unknown' }}</span> @endif
                                    <span class="mw-meta text-muted">{{ $r->plan_name ?? '-' }}{{ $r->installment_no ? ' · #' . $r->installment_no : '' }} · {{ $r->method }}{{ $r->staff ? ' · by ' . $r->staff : '' }}</span>
                                </div>
                                <div class="mw-end"><strong class="text-success">{{ $inr($r->payment_amount) }}</strong><br><span class="text-muted">{{ \Carbon\Carbon::parse($r->created_at)->format('d M, h:i A') }}</span></div>
                            </div>
                        @empty
                            <div class="mw-empty text-muted">No payments yet.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        @if ($stats->can('customers'))
            {{-- Recently added customers --}}
            <div class="col-md-6 col-xl-4">
                <div class="card h-100 mb-0">
                    <div class="card-body">
                        <div class="card-title-row">
                            <h5><i class="ri-group-line me-1" style="color:#b8862d"></i> Recently added customers</h5>
                            <a href="{{ route('Customer.index') }}" class="small">View all <i class="ri-arrow-right-line"></i></a>
                        </div>
                        <div class="mw-list">
                            @forelse ($lists['customers'] as $r)
                                <div class="mw-row">
                                    <span class="mw-avatar">{{ mb_substr($r->fullname ?? '?', 0, 1) }}</span>
                                    <div class="mw-main">
                                        <a href="{{ $customerLink($r->user_id) }}" class="mw-name text-reset">{{ $r->fullname }}</a>
                                        <span class="mw-meta text-muted">{{ $r->plan_name ?? 'No plan' }} · {{ $r->phone }}</span>
                                    </div>
                                    <div class="mw-end text-muted">{{ $fmtDate($r->created_at) }}</div>
                                </div>
                            @empty
                                <div class="mw-empty text-muted">No customers yet.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- Incomplete signups --}}
            <div class="col-md-6 col-xl-4" id="mw-incomplete">
                <div class="card h-100 mb-0">
                    <div class="card-body">
                        <div class="card-title-row">
                            <h5><i class="ri-user-unfollow-line text-info me-1"></i> Incomplete signups</h5>
                            <span class="badge bg-info-subtle text-info">{{ $boxes['signups_incomplete'] }}</span>
                        </div>
                        <div class="mw-list">
                            @forelse ($lists['incomplete'] as $r)
                                <div class="mw-row">
                                    <span class="mw-avatar">{{ mb_substr($r->fullname ?: '?', 0, 1) }}</span>
                                    <div class="mw-main">
                                        <span class="mw-name">{{ $r->fullname ?: 'Name not given' }}</span>
                                        <span class="mw-meta text-muted">{{ $r->phone ?: '-' }} · stopped at: {{ $r->step_label }}</span>
                                    </div>
                                    <div class="mw-end text-muted">{{ $fmtDate($r->updated_at) }}</div>
                                </div>
                            @empty
                                <div class="mw-empty text-muted">No incomplete signups.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Unfinished payments --}}
        <div class="col-md-6 col-xl-4" id="mw-failed">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <div class="card-title-row">
                        <h5><i class="ri-error-warning-line text-danger me-1"></i> Unfinished payments</h5>
                        <span class="text-muted small">Follow up</span>
                    </div>
                    <div class="mw-list">
                        @forelse ($lists['failed'] as $r)
                            <div class="mw-row">
                                <span class="mw-avatar">{{ mb_substr($r->name ?: '?', 0, 1) }}</span>
                                <div class="mw-main">
                                    <span class="mw-name">{{ $r->name ?: 'Unknown' }}</span>
                                    <span class="mw-meta text-muted">{{ $r->phone ?: '-' }} · {{ $r->payment_status === 'unpaid' ? 'Payment failed' : 'Left before paying' }}</span>
                                </div>
                                <div class="mw-end"><strong>{{ $inr($r->grand_total) }}</strong><br><span class="text-muted">{{ \Carbon\Carbon::parse($r->created_at)->format('d M, h:i A') }}</span></div>
                            </div>
                        @empty
                            <div class="mw-empty text-muted">No unfinished payments.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        @if ($stats->can('enquiries'))
            {{-- Enquiries --}}
            <div class="col-md-6 col-xl-4">
                <div class="card h-100 mb-0">
                    <div class="card-body">
                        <div class="card-title-row">
                            <h5><i class="ri-mail-line text-info me-1"></i> Latest enquiries</h5>
                            <a href="{{ route('contact.index') }}" class="small">View all <i class="ri-arrow-right-line"></i></a>
                        </div>
                        <div class="mw-list">
                            @forelse ($lists['enquiries'] as $r)
                                <div class="mw-row">
                                    <span class="mw-avatar">{{ mb_substr($r->name ?: '?', 0, 1) }}</span>
                                    <div class="mw-main">
                                        <a href="{{ route('contact.view', $r->id) }}" class="mw-name text-reset">{{ $r->name ?: 'Unknown' }}</a>
                                        <span class="mw-meta text-muted d-block text-truncate">{{ $r->phone }}{{ $r->description ? ' · ' . \Illuminate\Support\Str::limit(strip_tags($r->description), 60) : '' }}</span>
                                    </div>
                                    <div class="mw-end text-muted">{{ $fmtDate($r->created_at) }}</div>
                                </div>
                            @empty
                                <div class="mw-empty text-muted">No enquiries yet.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @include('backend.pages.dashboard._closed_plans')

        {{-- Without the staff table, reminders end the grid; with it, they sit beside it at the bottom. --}}
        @if ($stats->can('customers') && !$stats->can('staff'))
            @include('backend.pages.dashboard._reminders')
        @endif
    </div>

    @if ($stats->can('staff'))
        {{-- ===================================================== reminders + staff performance --}}
        <div class="row g-3 mt-1 mb-3">
        @include('backend.pages.dashboard._reminders')
        <div class="col-xl-8">
        <div class="card h-100 mb-0">
            <div class="card-body">
                <div class="card-title-row">
                    <h5><i class="ri-team-line me-1" style="color:#b8862d"></i> Staff performance</h5>
                    <span class="badge badge-soft-gold">{{ $periodLabel }}</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-centered table-nowrap mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Team member</th>
                                <th>Role</th>
                                <th class="text-end">Customers added</th>
                                <th class="text-end">Payments recorded</th>
                                <th class="text-end">Amount collected</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($lists['staff'] as $s)
                                <tr>
                                    <td>
                                        <span class="mw-avatar me-2" style="width:28px;height:28px;font-size:12px">{{ mb_substr($s->fullname ?? '?', 0, 1) }}</span>
                                        {{ $s->fullname }}
                                        @if ((string) $s->status === '0') <span class="badge bg-secondary-subtle text-secondary ms-1">Inactive</span> @endif
                                    </td>
                                    <td class="text-muted">{{ $s->role }}</td>
                                    <td class="text-end">{{ $s->customers }}</td>
                                    <td class="text-end">{{ $s->payments }}</td>
                                    <td class="text-end fw-semibold">{{ $inr($s->amount) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">No team members found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <p class="text-muted small mb-0 mt-2">Counts only payments and customers a team member entered for a customer from the admin panel. Customers who sign up and pay online themselves aren't credited to anyone.</p>
            </div>
        </div>
        </div>
        </div>
    @endif
</div>
@endsection

@section('page.scripts')
<script>
(function () {
    if (typeof ApexCharts === 'undefined') return;

    const charts = @json($charts);
    const planData = {
        labels: ['Golden Treasure', 'Golden Fortune'],
        values: [{{ (float) $boxes['treasure_amount'] }}, {{ (float) $boxes['fortune_amount'] }}],
    };

    const gold = '#b8862d', palette = ['#b8862d', '#2f6f6a', '#c1666b', '#5b7db1', '#8d8d8d'];
    const isDark = () => document.documentElement.getAttribute('data-bs-theme') === 'dark';
    const textColor = () => isDark() ? '#aab8c5' : '#6c757d';

    // Indian grouping: 1,09,67,000. Short form for axes: 1.1 Cr / 3.4 L / 12 K.
    const inr = (n) => '₹' + Math.round(n || 0).toLocaleString('en-IN');
    const inrShort = (n) => {
        n = n || 0;
        if (n >= 1e7) return '₹' + (n / 1e7).toFixed(n >= 1e8 ? 0 : 1) + ' Cr';
        if (n >= 1e5) return '₹' + (n / 1e5).toFixed(n >= 1e6 ? 0 : 1) + ' L';
        if (n >= 1e3) return '₹' + (n / 1e3).toFixed(0) + ' K';
        return '₹' + n;
    };

    const base = () => ({
        chart: { fontFamily: 'inherit', toolbar: { show: false }, foreColor: textColor(), background: 'transparent' },
        theme: { mode: isDark() ? 'dark' : 'light' },
        grid: { borderColor: 'rgba(128,128,128,.15)', strokeDashArray: 4 },
        dataLabels: { enabled: false },
        legend: { position: 'bottom' },
    });

    const empty = (el, msg) => { el.innerHTML = '<div class="mw-empty text-muted d-flex align-items-center justify-content-center" style="height:260px">' + msg + '</div>'; };
    const render = (id, opts, hasData, emptyMsg) => {
        const el = document.getElementById(id);
        if (!el) return null;
        if (!hasData) { empty(el, emptyMsg || 'No data for this period yet.'); return null; }
        const c = new ApexCharts(el, Object.assign(base(), opts));
        c.render();
        return c;
    };
    const sum = (a) => (a || []).reduce((x, y) => x + Number(y || 0), 0);

    // Collection overview (bars = amount, line = number of payments).
    const coll = charts.collection;
    const collOpts = (range) => ({
        chart: Object.assign(base().chart, { type: 'line', height: 300 }),
        series: [
            { name: 'Amount', type: 'column', data: coll[range].amount },
            { name: 'Payments', type: 'line', data: coll[range].count },
        ],
        colors: [gold, '#2f6f6a'],
        stroke: { width: [0, 3], curve: 'smooth' },
        plotOptions: { bar: { borderRadius: 4, columnWidth: range === 'daily' ? '60%' : '45%' } },
        labels: coll[range].labels,
        xaxis: { labels: { rotate: -45, hideOverlappingLabels: true } },
        yaxis: [
            { labels: { formatter: inrShort } },
            { opposite: true, labels: { formatter: (v) => Math.round(v) } },
        ],
        tooltip: { shared: true, y: { formatter: (v, o) => o.seriesIndex === 0 ? inr(v) : v + ' payments' } },
    });
    let collChart = render('mwCollectionChart', collOpts('monthly'), true);
    document.querySelectorAll('.mw-toggle [data-range]').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.mw-toggle [data-range]').forEach((b) => b.classList.toggle('active', b === btn));
            if (collChart) collChart.destroy();
            collChart = render('mwCollectionChart', collOpts(btn.dataset.range), true);
        });
    });

    const donut = (labels, values, colors, valueFmt, totalLabel) => ({
        chart: Object.assign(base().chart, { type: 'donut', height: 280 }),
        series: values, labels: labels, colors: colors,
        plotOptions: { pie: { donut: { size: '68%', labels: { show: true, total: { show: true, label: totalLabel, formatter: (w) => valueFmt(w.globals.seriesTotals.reduce((a, b) => a + b, 0)) } } } } },
        tooltip: { y: { formatter: valueFmt } },
        stroke: { width: 0 },
    });

    render('mwPlanChart', donut(planData.labels, planData.values, [gold, '#2f6f6a'], inr, 'Total'), sum(planData.values) > 0);
    render('mwMethodChart', donut(charts.methods.labels, charts.methods.values, palette, inr, 'Total'), sum(charts.methods.values) > 0);
    render('mwInstalmentChart', donut(charts.instalments.labels, charts.instalments.values,
        ['#0acf97', '#ffbc00', '#fa5c7c', '#8d8d8d', '#39afd1'], (v) => Math.round(v), 'Instalments'), sum(charts.instalments.values) > 0, 'No active plan accounts.');

    render('mwGoldChart', {
        chart: Object.assign(base().chart, { type: 'area', height: 280 }),
        series: [{ name: 'Gold', data: charts.gold.values }],
        colors: [gold], stroke: { curve: 'smooth', width: 3 },
        fill: { type: 'gradient', gradient: { opacityFrom: .45, opacityTo: .05 } },
        xaxis: { categories: charts.gold.labels, labels: { rotate: -45, hideOverlappingLabels: true } },
        yaxis: { labels: { formatter: (v) => v.toFixed(0) + ' g' } },
        tooltip: { y: { formatter: (v) => v.toFixed(2) + ' g' } },
    }, sum(charts.gold.values) > 0);

    // Daily gold rate: a step line, since the rate holds until it is changed.
    const rate = charts.gold_rate;
    const rateValues = (rate.values || []).filter((v) => v !== null);
    render('mwGoldRateChart', {
        chart: Object.assign(base().chart, { type: 'area', height: 260, zoom: { enabled: false } }),
        series: [{ name: '22KT rate', data: rate.values }],
        colors: [gold], stroke: { curve: 'stepline', width: 3 },
        fill: { type: 'gradient', gradient: { opacityFrom: .35, opacityTo: .03 } },
        markers: { size: rate.values.length <= 31 ? 3 : 0, hover: { size: 5 } },
        xaxis: { categories: rate.labels, tickAmount: Math.min(rate.labels.length, 12), labels: { rotate: -45, hideOverlappingLabels: true } },
        yaxis: {
            tickAmount: 4,
            labels: { formatter: (v) => v == null ? '' : inr(v) },
            min: rateValues.length ? Math.floor(Math.min(...rateValues) * 0.98 / 100) * 100 : undefined,
            max: rateValues.length ? Math.ceil(Math.max(...rateValues) * 1.02 / 100) * 100 : undefined,
        },
        tooltip: { y: { formatter: (v) => v == null ? 'Not recorded' : inr(v) + ' / g' } },
    }, rateValues.length > 0, 'No gold rate recorded for these dates. Rates are saved from the day the gold rate is updated in Settings.');

    if (charts.growth) {
        render('mwGrowthChart', {
            chart: Object.assign(base().chart, { type: 'bar', height: 280 }),
            series: [{ name: 'New customers', data: charts.growth.values }],
            colors: [gold], plotOptions: { bar: { borderRadius: 4, columnWidth: '45%' } },
            xaxis: { categories: charts.growth.labels, labels: { rotate: -45, hideOverlappingLabels: true } },
            yaxis: { labels: { formatter: (v) => Math.round(v) } },
        }, sum(charts.growth.values) > 0);
    }

    if (charts.funnel) {
        const top = charts.funnel.values[0] || 1;
        render('mwFunnelChart', {
            chart: Object.assign(base().chart, { type: 'bar', height: 280 }),
            series: [{ name: 'People', data: charts.funnel.values }],
            colors: [gold],
            plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '60%', distributed: false } },
            dataLabels: { enabled: true, formatter: (v) => v + '  (' + Math.round(v / top * 100) + '%)', style: { colors: ['#fff'] } },
            xaxis: { categories: charts.funnel.labels },
            tooltip: { y: { formatter: (v) => v + ' people' } },
        }, charts.funnel.values[0] > 0, 'No signups yet.');
    }
})();
</script>
@endsection
