{{-- Dashboard card: students whose payment is overdue, one card per level (rules in App\Support\PaymentOverdue).
     Include with ['level' => 'yellow' or 'red', 'rows' => PaymentOverdue::overdue($level)] --}}
@php
    $isRed = $level === 'red';
@endphp
<div class="card-box od-card od-{{ $level }}">
    <h3 class="section-title">
        <span class="od-dot"></span>
        {{ $isRed ? 'Payment overdue - more than 2 months' : 'Payment overdue - more than 1 month' }}
        @if ($rows->isNotEmpty())<span class="od-total">{{ $rows->count() }}</span>@endif
    </h3>
    <p class="od-note">
        {{ $isRed ? 'Students with a balance and no payment for more than 2 months.' : 'Students with a balance and no payment for 1 to 2 months.' }}
        Click a student to open their payments. Student status is only changed by the admin.
    </p>

    @if ($rows->isEmpty())
        <div class="empty-state"><i class="bi bi-check2-circle"></i>No students in this list.</div>
    @else
        @if ($rows->count() > 5)
            <input type="search" class="form-control mb-2 od-search" placeholder="Find a student..." aria-label="Find a student">
        @endif
        <div class="table-responsive od-scroll">
            <table class="table align-middle od-table">
                <thead><tr><th>Student</th><th>Last payment</th><th class="text-end">Balance due</th><th class="text-end">Days overdue</th><th>Status</th></tr></thead>
                <tbody>
                @foreach ($rows as $o)
                    @php $s = $o['student']; @endphp
                    <tr class="od-row" data-search="{{ strtolower($s->name.' '.$s->registration_no) }}" onclick="location.href='{{ route('admin.payments.show', $s->id) }}'">
                        <td>
                            <a href="{{ route('admin.payments.show', $s->id) }}" class="od-name">{{ $s->name }}</a>
                            <span class="od-reg">{{ $s->registration_no }}</span>
                        </td>
                        <td class="text-nowrap">{{ $o['last_paid'] ? $o['last_paid']->format('d M Y') : 'Never' }}</td>
                        <td class="text-end text-nowrap fw-semibold">{{ number_format($o['balance'], 2) }}</td>
                        <td class="text-end fw-semibold">{{ $o['days_overdue'] }}</td>
                        <td class="text-nowrap">
                            <span class="od-badge {{ $s->status === 'active' ? 'od-active' : 'od-inactive' }}">{{ ['active' => 'Active', 'inactive' => 'Inactive', 'dropped' => 'Dropped Out'][$s->status] ?? ucfirst($s->status) }}</span>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="od-none text-muted" hidden>No student matches.</div>
    @endif
</div>

@once
@push('styles')
<style>
    .od-card .section-title { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
    .od-dot { width:12px; height:12px; border-radius:50%; flex:0 0 12px; }
    .od-yellow .od-dot { background:#f59e0b; }
    .od-red .od-dot { background:#dc2626; }
    .od-yellow { border-left:5px solid #f59e0b; }
    .od-red { border-left:5px solid #dc2626; }
    .od-total { display:inline-block; font-size:12px; font-weight:700; border-radius:999px; padding:2px 9px; }
    .od-yellow .od-total { background:#fef3c7; color:#92400e; }
    .od-red .od-total { background:#fee2e2; color:#b91c1c; }
    .lms-main .od-note { font-size:12.5px; color:var(--muted); margin:-4px 0 12px; text-align:left !important; }
    .od-scroll { max-height:420px; overflow-y:auto; }
    .od-row { cursor:pointer; }
    .lms-main .card-box .od-table th, .lms-main .card-box .od-table td { padding-left:10px; padding-right:10px; }
    .lms-main .card-box .od-table thead th { white-space:normal; vertical-align:bottom; }
    .od-name { display:block; font-weight:700; color:var(--navy-900); text-decoration:none; }
    .od-name:hover { text-decoration:underline; }
    .od-reg { display:block; font-size:12px; color:var(--muted); overflow-wrap:anywhere; }
    .od-badge { display:inline-block; font-size:11.5px; font-weight:700; border-radius:6px; padding:3px 8px; }
    .od-active { background:#d1fae5; color:#065f46; }
    .od-inactive { background:#e5e7eb; color:#374151; }
</style>
@endpush

@push('scripts')
<script>
document.querySelectorAll('.od-card .od-search').forEach(function (box) {
    var card = box.closest('.od-card');
    box.addEventListener('input', function () {
        var words = box.value.toLowerCase().trim(), shown = 0;
        card.querySelectorAll('.od-row').forEach(function (tr) {
            var match = tr.dataset.search.indexOf(words) !== -1;
            tr.style.display = match ? '' : 'none';
            if (match) shown++;
        });
        card.querySelector('.od-none').hidden = shown > 0;
    });
});
</script>
@endpush
@endonce
