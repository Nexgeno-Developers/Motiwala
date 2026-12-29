        <div class="{{ $stats->can('customers') ? 'col-md-6' : 'col-12' }}">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <div class="card-title-row">
                        <h5><i class="ri-lock-line me-1" style="color:#b8862d"></i> Plans closed this month</h5>
                        <span class="badge badge-soft-gold">{{ count($lists['closed']) }}</span>
                    </div>
                    <div class="mw-list">
                        @forelse ($lists['closed'] as $r)
                            <div class="mw-row">
                                <span class="mw-avatar">{{ mb_substr($r->fullname ?? '?', 0, 1) }}</span>
                                <div class="mw-main">
                                    @if ($link = $customerLink($r->user_id)) <a href="{{ $link }}" class="mw-name text-reset">{{ $r->fullname }}</a> @else <span class="mw-name">{{ $r->fullname }}</span> @endif
                                    <span class="mw-meta text-muted d-block text-truncate">{{ $r->plan_name }}{{ $r->closing_remark ? ' · ' . $r->closing_remark : '' }}</span>
                                </div>
                                <div class="mw-end">{{ $r->closing_amount !== null ? $inr($r->closing_amount) : '' }}<br><span class="text-muted">{{ $fmtDate($r->closing_date) }}</span></div>
                            </div>
                        @empty
                            <div class="mw-empty text-muted">No plans closed this month.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
