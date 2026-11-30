{{-- Dashboard card: classes held by each lecturer since the last payment (rules in App\Support\LecturerClassCounts) --}}
<div class="card-box lc-card">
    <h3 class="section-title"><i class="bi bi-easel2 text-primary"></i> Lecturer classes</h3>
    <p class="lc-note">Completed classes from the last paid date to one month later. Click a lecturer to open their payments.</p>

    @if ($lecturerClasses->isEmpty())
        <div class="empty-state"><i class="bi bi-person-workspace"></i>No lecturers yet.</div>
    @else
        @if ($lecturerClasses->count() > 5)
            <input type="search" id="lcSearch" class="form-control mb-2" placeholder="Find a lecturer..." aria-label="Find a lecturer">
        @endif

        <div class="lc-list">
            @foreach ($lecturerClasses as $row)
                <a class="lc-item" href="{{ route('admin.lecturer-payments.show', $row['lecturer']->id) }}" data-name="{{ strtolower($row['lecturer']->name) }}">
                    <span class="lc-name">{{ $row['lecturer']->name }}</span>

                    @foreach ($row['types'] as $type => $c)
                        <span class="lc-line">
                            <span class="lc-type lc-{{ $type }}">{{ \App\Support\LecturerClassCounts::TYPES[$type] }}</span>
                            <strong class="lc-count">{{ $c['count'] }}</strong>
                            <span class="lc-period">
                                @if ($c['from'])
                                    {{ $c['from']->format($c['from']->year === $c['to']->year ? 'd M' : 'd M Y') }} - {{ $c['to']->format('d M Y') }}
                                    @if ($c['after'])
                                        <span class="lc-after">{{ $c['after'] }} more {{ $c['after'] === 1 ? 'class' : 'classes' }} after {{ $c['to']->format('d M') }}</span>
                                    @endif
                                @else
                                    No payment yet
                                @endif
                            </span>
                        </span>
                    @endforeach

                    @if ($row['unmarked'])
                        <span class="lc-unmarked"><i class="bi bi-exclamation-circle"></i> {{ $row['unmarked'] }} {{ $row['unmarked'] === 1 ? 'class has' : 'classes have' }} no class type</span>
                    @endif
                </a>
            @endforeach
        </div>
        <div class="lc-none text-muted" hidden>No lecturer matches.</div>
    @endif
</div>

@push('styles')
<style>
    .lms-main .lc-note { font-size:12.5px; color:var(--muted); margin:-4px 0 12px; text-align:left !important; }
    .lc-list { max-height:460px; overflow-y:auto; }
    .lc-item { display:block; padding:12px 14px; border:1px solid var(--line); border-radius:14px; background:var(--surface); color:var(--navy-900); text-decoration:none; margin-bottom:10px; transition:background .15s, border-color .15s; }
    .lc-item:hover { background:var(--sky-soft); border-color:var(--sky); color:var(--navy-900); }
    .lc-name { display:block; font-weight:700; font-size:14px; margin-bottom:6px; overflow-wrap:anywhere; }
    .lc-line { display:flex; align-items:baseline; gap:10px; padding:3px 0; }
    .lc-type { flex:0 0 68px; text-align:center; font-size:11px; font-weight:700; border-radius:6px; padding:3px 0; }
    .lc-online { background:#dbeafe; color:#1d4ed8; }
    .lc-physical { background:#fef3c7; color:#92400e; }
    .lc-count { flex:0 0 28px; font-size:17px; text-align:right; }
    .lc-period { font-size:12px; color:var(--muted); line-height:1.35; }
    .lc-after { display:block; color:#b45309; font-weight:600; }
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
