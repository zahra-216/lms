@extends('layouts.admin')
@section('title')
Lecture Records
@endsection
@push('styles')
<style>
@media (max-width:576px) {
.top-actions { flex-direction:column; align-items:stretch !important;
}
}
.action-btn {
        border:none; background:#fff; color:#012147; font-weight:600;
        padding:8px 16px; border-radius:10px; box-shadow:0 4px 12px rgba(0,0,0,0.06);
        text-decoration:none; display:inline-flex; align-items:center; gap:6px;
}
.action-btn:hover { background:#012147; color:#fff;
}
.top-actions { display:flex; gap:10px; flex-wrap:wrap;
}
.icon-btn {
        border:none; background:#fff; color:#012147;
        width:34px; height:34px; border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,0.06);
        display:inline-flex; align-items:center; justify-content:center;
        text-decoration:none; transition:background .15s; font-size:14px;
}
.icon-btn:hover { background:#012147; color:#fff;
}
.icon-btn.text-danger:hover { background:#ef4444; color:#fff;
}
.actions-cell { display:flex; gap:8px;
}
.module-list-cell { line-height:1.7;
}
table.lr-table { border-collapse:separate; border-spacing:0;
}
table.lr-table thead th {
        background:#012147; color:#fff; font-weight:600; border:none;
        padding:12px 10px; white-space:nowrap;
}
table.lr-table thead th:first-child { border-top-left-radius:10px;
}
table.lr-table thead th:last-child { border-top-right-radius:10px;
}
table.lr-table tbody td { vertical-align:middle; padding:10px;
}
table.lr-table tbody tr:nth-child(even) { background:#f8fafc;
}
table.lr-table tbody tr:hover { background:#eef2f9;
}
.badge-pending { background:#fef3c7; color:#92400e; padding:4px 10px; border-radius:20px; font-size:12px; font-weight:600;
}
.badge-complete { background:#d1fae5; color:#065f46; padding:4px 10px; border-radius:20px; font-size:12px; font-weight:600;
}
</style>
@endpush
@section('content')
<div class="container">
    <div class="page-header">
        <div>
            <h2><i class="bi bi-journal-text"></i> Lecture Records</h2>
            <small>All lecture records across every module</small>
        </div>
        <div class="top-actions">
            <a href="{{ route('admin.lecture-records.reports.index') }}" class="action-btn">
                <i class="bi bi-file-earmark-pdf"></i> Reports
            </a>
            <a href="{{ route('admin.lecture-records.create') }}" class="action-btn">
                <i class="bi bi-plus-circle"></i> Add Record
            </a>
        </div>
    </div>

    

    <div class="card-box" style="margin-bottom:16px; padding:14px 20px;">
        <input type="search" id="recordSearch" class="form-control" placeholder="Search records..." aria-label="Search records">
    </div>

    <div class="card-box">
        <div class="table-responsive">
        <table class="table lr-table align-middle">
            <thead>
                <tr>
                    <th>Module</th>
                    <th>Date</th>
                    <th>Start</th>
                    <th>End</th>
                    <th>Duration</th>
                    <th>Lecturer</th>
                    <th>Type</th>
                    <th>Content Covered</th>
                    <th>Status</th>
                    <th>Remarks</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($grouped as $group)
                    @php
                        $first = $group->first();
                        $modules = $group->pluck('subject')->filter()->unique('id')->values();
                        $idsCsv = $group->pluck('id')->implode(',');
                        // other ways of typing the date, so "2026-11-20" and "20/11/2026" match too
                        $dateForms = $first->date ? \Carbon\Carbon::parse($first->date)->format('Y-m-d d/m/Y d-m-Y') : '';
                    @endphp
                    <tr data-search-extra="{{ $dateForms }}">
                        <td class="module-list-cell">
                            @forelse($modules as $subj)
                                {{ $subj->code }} - {{ $subj->name }}<br>
                            @empty
                                -
                            @endforelse
                        </td>
                        <td>{{ $first->date ? \Carbon\Carbon::parse($first->date)->format('d M Y') : '-' }}</td>
                        <td>{{ $first->start_time ? \Carbon\Carbon::parse($first->start_time)->format('h:i A') : '-' }}</td>
                        <td>{{ $first->end_time ? \Carbon\Carbon::parse($first->end_time)->format('h:i A') : '-' }}</td>
                        <td>{{ $first->duration ?? '-' }}</td>
                        <td>{{ $first->lecturer->name ?? '-' }}</td>
                        <td>{{ \App\Support\LecturerClassCounts::TYPES[$first->class_type] ?? 'Not marked' }}</td>
                        <td>{{ $first->content_covered ?? '-' }}</td>
                        <td>
                            @if($first->content_covered && $first->date)
                                <span class="badge-complete">Complete</span>
                            @else
                                <span class="badge-pending">Pending</span>
                            @endif
                        </td>
                        <td>{{ $first->remarks ?? '-' }}</td>
                        <td>
                            <div class="actions-cell">
                                <a href="{{ route('admin.lecture-records.edit', $idsCsv) }}" class="icon-btn" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <form action="{{ route('admin.lecture-records.destroy', $idsCsv) }}" method="POST"
                                      data-confirm="Delete this record{{ $group->count() > 1 ? ' (all '.$group->count().' modules)' : '' }}?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="icon-btn text-danger" title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="text-center text-muted">No lecture records yet.</td></tr>
                @endforelse            </tbody>
        </table>
        </div>
        <p id="noRecordMatch" class="text-center text-muted mb-0 py-2" hidden>No records match your search.</p>
    </div>
</div>
@endsection
@push('scripts')
<script>
// Search every column of the table (not the edit / delete buttons). Not case sensitive; extra spaces are ignored.
(function () {
    const box = document.getElementById('recordSearch');
    const rows = [...document.querySelectorAll('table.lr-table tbody tr[data-search-extra]')];
    const none = document.getElementById('noRecordMatch');
    const clean = s => s.toLowerCase().replace(/\s+/g, ' ');

    rows.forEach(row => {
        const cells = [...row.cells].slice(0, -1).map(td => td.textContent);
        row.dataset.search = clean(cells.join(' ') + ' ' + row.dataset.searchExtra);
    });

    box.addEventListener('input', function () {
        const query = clean(this.value).trim();
        let shown = 0;
        rows.forEach(row => {
            const match = row.dataset.search.includes(query);
            row.style.display = match ? '' : 'none';
            if (match) shown++;
        });
        none.hidden = shown > 0 || rows.length === 0;
    });
})();
</script>
@endpush
