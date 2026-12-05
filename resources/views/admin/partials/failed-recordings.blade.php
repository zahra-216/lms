{{-- Dashboard card: class recordings that could not be moved to YouTube after every automatic try.
     Shown only when there is at least one. "Try again" puts the recording back in the queue. --}}
@if ($failedRecordings->isNotEmpty())
<div class="card-box fr-card">
    <h3 class="section-title">
        <span class="fr-dot"></span>
        Class recordings need attention
        <span class="fr-total">{{ $failedRecordings->count() }}</span>
    </h3>
    <p class="fr-note">
        These recordings did not reach YouTube after every automatic try. Click Try again, or open the class to see more.
    </p>

    <div class="fr-list">
        @foreach ($failedRecordings as $r)
            @php $m = $r->meeting; @endphp
            <div class="fr-item">
                <div class="fr-main">
                    <a href="{{ route('admin.zoom.show', $m->id) }}" class="fr-class">{{ $m->topic }}</a>
                    <span class="fr-when">
                        {{ \Carbon\Carbon::parse($m->attendanceDate())->format('d M Y') }}
                        @if ($r->recorded_from) &middot; recorded {{ $r->recorded_from->format('h:i A') }} @endif
                        @if ($r->file_size) &middot; {{ number_format($r->file_size / 1048576, 1) }} MB @endif
                    </span>
                    <span class="fr-error">{{ $r->last_error ?: 'Unknown problem.' }}</span>
                </div>
                <form method="POST" action="{{ route('admin.zoom.recordings.retry', [$m->id, $r->id]) }}" class="fr-action">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-arrow-repeat"></i> Try again</button>
                </form>
            </div>
        @endforeach
    </div>
</div>

@push('styles')
<style>
    .fr-card { border-left:5px solid #dc2626; }
    .fr-card .section-title { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
    .fr-dot { width:12px; height:12px; border-radius:50%; flex:0 0 12px; background:#dc2626; }
    .fr-total { display:inline-block; font-size:12px; font-weight:700; border-radius:999px; padding:2px 9px; background:#fee2e2; color:#b91c1c; }
    .lms-main .fr-note { font-size:12.5px; color:var(--muted); margin:-4px 0 12px; text-align:left !important; }
    .fr-list { max-height:420px; overflow-y:auto; }
    .fr-item { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; padding:12px 0; border-top:1px solid var(--line); }
    .fr-main { flex:1 1 260px; min-width:0; }
    .fr-class { display:block; font-weight:700; color:var(--navy-900); text-decoration:none; overflow-wrap:anywhere; }
    .fr-class:hover { text-decoration:underline; }
    .fr-when { display:block; font-size:12.5px; color:var(--muted); }
    .lms-main .fr-error { display:block; font-size:13px; color:#b91c1c; margin-top:2px; text-align:left !important; overflow-wrap:anywhere; }
    .fr-action { flex:0 0 auto; margin:0; }
</style>
@endpush
@endif
