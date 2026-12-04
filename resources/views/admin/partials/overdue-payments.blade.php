{{-- Dashboard card: students whose payment is more than 1 month overdue (rules in App\Support\PaymentOverdue) --}}
<div class="card-box od-card">
    <h3 class="section-title"><i class="bi bi-exclamation-triangle text-danger"></i> Overdue payments
        @if ($overduePayments->isNotEmpty())<span class="od-total">{{ $overduePayments->count() }}</span>@endif
    </h3>
    <p class="od-note">Students with a balance and no payment for more than 1 month. Module pages are blocked after 2 months. Click a student to open their payments.</p>

    @if ($overduePayments->isEmpty())
        <div class="empty-state"><i class="bi bi-check2-circle"></i>No overdue payments.</div>
    @else
        @if ($overduePayments->count() > 5)
            <input type="search" id="odSearch" class="form-control mb-2" placeholder="Find a student..." aria-label="Find a student">
        @endif
        <div class="table-responsive od-scroll">
            <table class="table align-middle od-table">
                <thead><tr><th>Student</th><th>Last payment</th><th class="text-end">Balance due</th><th class="text-end">Days overdue</th><th>Status</th></tr></thead>
                <tbody>
                @foreach ($overduePayments as $o)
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
                            @if ($s->status !== 'active')
                                <span class="od-badge od-blocked">{{ $s->status === 'dropped' ? 'Dropped Out' : 'Inactive' }}</span>
                            @elseif ($o['allowed_until'])
                                <span class="od-badge od-allowed">Allowed until {{ $o['allowed_until']->format('d M') }}</span>
                            @else
                                <span class="od-badge od-warning">Blocks after {{ $o['block_after']->format('d M') }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="od-none text-muted" hidden>No student matches.</div>
    @endif
</div>

@push('styles')
<style>
    .od-total { display:inline-block; background:#fee2e2; color:#b91c1c; font-size:12px; font-weight:700; border-radius:999px; padding:2px 9px; margin-left:6px; vertical-align:middle; }
    .lms-main .od-note { font-size:12.5px; color:var(--muted); margin:-4px 0 12px; text-align:left !important; }
    .od-scroll { max-height:420px; overflow-y:auto; }
    .od-row { cursor:pointer; }
    .lms-main .card-box .od-table th, .lms-main .card-box .od-table td { padding-left:10px; padding-right:10px; }
    .lms-main .card-box .od-table thead th { white-space:normal; vertical-align:bottom; }
    .od-name { display:block; font-weight:700; color:var(--navy-900); text-decoration:none; }
    .od-name:hover { text-decoration:underline; }
    .od-reg { display:block; font-size:12px; color:var(--muted); overflow-wrap:anywhere; }
    .od-badge { display:inline-block; font-size:11.5px; font-weight:700; border-radius:6px; padding:3px 8px; }
    .od-warning { background:#fef3c7; color:#92400e; }
    .od-blocked { background:#fee2e2; color:#b91c1c; }
    .od-allowed { background:#dbeafe; color:#1d4ed8; }
</style>
@endpush

@push('scripts')
<script>
(function () {
    var box = document.getElementById('odSearch');
    if (!box) return;
    box.addEventListener('input', function () {
        var words = box.value.toLowerCase().trim(), shown = 0;
        document.querySelectorAll('.od-row').forEach(function (tr) {
            var match = tr.dataset.search.indexOf(words) !== -1;
            tr.style.display = match ? '' : 'none';
            if (match) shown++;
        });
        document.querySelector('.od-none').hidden = shown > 0;
    });
})();
</script>
@endpush
