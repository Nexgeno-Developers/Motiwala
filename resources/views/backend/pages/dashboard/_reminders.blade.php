        <div class="col-md-6 col-xl-4">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <div class="card-title-row">
                        <h5><i class="ri-cake-2-line me-1" style="color:#b8862d"></i> Upcoming reminders</h5>
                        <span class="text-muted small">Next 7 days</span>
                    </div>
                    <ul class="nav nav-tabs mw-tabs mb-2" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#mwBirthdays" type="button" role="tab">Birthdays ({{ count($lists['occasions']['birthdays']) }})</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#mwAnniversaries" type="button" role="tab">Anniversaries ({{ count($lists['occasions']['anniversaries']) }})</button>
                        </li>
                    </ul>
                    <div class="tab-content">
                        @foreach (['birthdays' => 'mwBirthdays', 'anniversaries' => 'mwAnniversaries'] as $bucket => $paneId)
                            <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="{{ $paneId }}" role="tabpanel">
                                <div class="mw-list">
                                    @forelse ($lists['occasions'][$bucket] as $r)
                                        <div class="mw-row">
                                            <span class="mw-avatar">{{ mb_substr($r->fullname ?? '?', 0, 1) }}</span>
                                            <div class="mw-main">
                                                <a href="{{ $customerLink($r->user_id) }}" class="mw-name text-reset">{{ $r->fullname }}</a>
                                                <span class="mw-meta text-muted">{{ $r->label }} · {{ $r->phone }}</span>
                                            </div>
                                            <div class="mw-end">
                                                @if ($r->is_today) <span class="badge bg-success">Today</span> @else {{ $r->date->format('d M') }} @endif
                                            </div>
                                        </div>
                                    @empty
                                        <div class="mw-empty text-muted">None in the next 7 days.</div>
                                    @endforelse
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
