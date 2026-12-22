{{--
    Shows which filter a list was opened with (from a dashboard box or the From / To fields),
    with a link back to the unfiltered list.
    Params: $clearUrl (string), $what (?string, e.g. 'New customers').
--}}
@php
    $validDate = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? \Carbon\Carbon::parse($v) : null;
    $noteFrom = $validDate(request('from'));
    $noteTo = $validDate(request('to'));
    $noteDates = match (true) {
        $noteFrom && $noteTo && $noteFrom->isSameDay($noteTo) => $noteFrom->format('d M Y'),
        $noteFrom && $noteTo => $noteFrom->format('d M Y') . ' – ' . $noteTo->format('d M Y'),
        (bool) $noteFrom => 'from ' . $noteFrom->format('d M Y'),
        (bool) $noteTo => 'up to ' . $noteTo->format('d M Y'),
        default => null,
    };
@endphp
@if (!empty($what) || $noteDates)
    <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 mb-3" role="status">
        <span>
            <i class="ri-filter-3-line me-1"></i>Showing only:
            @if (!empty($what)) <strong>{{ $what }}</strong> @endif
            @if (!empty($what) && $noteDates) · @endif
            @if ($noteDates) <strong>{{ $noteDates }}</strong> @endif
        </span>
        <a href="{{ $clearUrl }}" class="btn btn-sm btn-outline-dark py-0">Clear filter <i class="ri-close-line"></i></a>
    </div>
@endif
