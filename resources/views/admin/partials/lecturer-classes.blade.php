{{-- Dashboard card: classes held by each lecturer since the last payment (rules in App\Support\LecturerClassCounts) --}}
<div class="card-box lc-card">
    <h3 class="section-title"><i class="bi bi-easel2 text-primary"></i> Lecturer classes</h3>
    <p class="lc-note">Completed classes after the last paid date, up to today. Click Online or Physical to add a payment with the hours filled in.</p>

    @if ($lecturerClasses->isEmpty())
        <div class="empty-state"><i class="bi bi-person-workspace"></i>No lecturers yet.</div>
    @else
        @if ($lecturerClasses->count() > 5)
            <input type="search" id="lcSearch" class="form-control mb-2" placeholder="Find a lecturer..." aria-label="Find a lecturer">
        @endif

        <div class="lc-list">
            @foreach ($lecturerClasses as $row)
                <div class="lc-item" data-name="{{ strtolower($row['lecturer']->name) }}">
                    <a class="lc-name" href="{{ route('admin.lecturer-payments.show', $row['lecturer']->id) }}">{{ $row['lecturer']->name }}</a>

                    @foreach ($row['types'] as $type => $c)
                        <a class="lc-line" href="{{ route('admin.lecturer-payments.show', ['lecturerId' => $row['lecturer']->id, 'type' => $type]) }}"
                           title="Add a {{ strtolower(\App\Support\LecturerClassCounts::TYPES[$type]) }} payment for {{ $row['lecturer']->name }}">
                            <span class="lc-type lc-{{ $type }}">{{ \App\Support\LecturerClassCounts::TYPES[$type] }}</span>
                            <span class="lc-figures">
                                <span class="lc-nw"><strong>{{ $c['count'] }}</strong> {{ $c['count'] === 1 ? 'class' : 'classes' }}</span>
                                <span class="lc-dot">·</span>
                                <strong class="lc-nw">{{ \App\Support\LecturerClassCounts::hoursLabel($c['minutes']) }}</strong>
                                <span class="lc-period">{{ $c['since'] ? 'since '.$c['since']->format('d M Y') : 'No payment yet' }}</span>
                            </span>
                        </a>
                    @endforeach

                    @if ($row['unmarked'])
                        <span class="lc-unmarked"><i class="bi bi-exclamation-circle"></i> {{ $row['unmarked'] }} {{ $row['unmarked'] === 1 ? 'class has' : 'classes have' }} no class type</span>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="lc-none text-muted" hidden>No lecturer matches.</div>
    @endif
</div>

@push('styles')
<style>
    .lms-main .lc-note { font-size:12.5px; color:var(--muted); margin:-4px 0 12px; text-align:left !important; }
    .lc-list { max-height:460px; overflow-y:auto; }
    .lc-item { padding:12px 14px; border:1px solid var(--line); border-radius:14px; background:var(--surface); color:var(--navy-900); margin-bottom:10px; }
    .lc-name { display:inline-block; font-weight:700; font-size:14px; margin-bottom:6px; overflow-wrap:anywhere; color:var(--navy-900); text-decoration:none; }
    .lc-name:hover { color:var(--sky); text-decoration:underline; }
    .lc-line { display:flex; flex-wrap:wrap; align-items:baseline; gap:4px 10px; padding:5px 6px; margin:0 -6px; border-radius:8px; color:var(--navy-900); text-decoration:none; transition:background .15s; }
    .lc-line:hover { background:var(--sky-soft); color:var(--navy-900); }
    .lc-type { flex:0 0 68px; text-align:center; font-size:11px; font-weight:700; border-radius:6px; padding:3px 0; }
    .lc-online { background:#dbeafe; color:#1d4ed8; }
    .lc-physical { background:#fef3c7; color:#92400e; }
    .lc-figures { flex:1 1 120px; font-size:13px; line-height:1.4; min-width:0; }
    .lc-nw { white-space:nowrap; }
    .lc-figures strong { font-size:15px; }
    .lc-dot { color:var(--muted); margin:0 2px; }
    .lc-period { display:block; font-size:12px; color:var(--muted); }
    .lc-unmarked { display:block; font-size:12px; color:#b91c1c; font-weight:600; margin-top:4px; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    var box = document.getElementById('lcSearch');
    if (!box) return;
    box.addEventListener('input', function () {
        var words = box.value.toLowerCase().trim(), shown = 0;
        document.querySelectorAll('.lc-item').forEach(function (a) {
            var match = a.dataset.name.indexOf(words) !== -1;
            a.style.display = match ? '' : 'none';
            if (match) shown++;
        });
        document.querySelector('.lc-none').hidden = shown > 0;
    });
})();
</script>
@endpush
