@extends('layouts.admin')
@section('title')
Student Payments
@endsection
@push('head')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
@endpush
@push('styles')
<style>
    .level-pick { width:100%; background:#fff; border:2px solid var(--line); border-radius:18px; padding:20px; text-align:left; display:flex; flex-direction:column; gap:4px; box-shadow:var(--shadow-card); transition:all .15s; cursor:pointer; }
    .level-pick:hover { border-color:var(--brand-500); transform:translateY(-2px); }
    .level-pick.active { border-color:var(--brand-700); background:var(--sky-soft); }
    .level-pick .lp-icon { width:46px; height:46px; border-radius:14px; background:var(--sky-soft); color:var(--brand-700); display:grid; place-items:center; font-size:20px; margin-bottom:8px; }
    .level-pick.active .lp-icon { background:#fff; }
    .level-pick .lp-name { font-family:'Plus Jakarta Sans',sans-serif; font-weight:800; font-size:19px; color:var(--navy-900); }
    .level-pick .lp-count { color:var(--muted); font-size:13.5px; font-weight:600; }

.search-box { max-width:420px; margin:0 auto 25px;
}
.search-box .form-control { border-radius:10px 0 0 10px;
}
.search-box .btn { border-radius:0 10px 10px 0;
}
.faculty-block { background:#fff; border-radius:10px; margin-bottom:14px; box-shadow:0 2px 8px rgba(0,0,0,.06);
}
.faculty-header { padding:12px 18px; font-weight:600; cursor:pointer; display:flex; justify-content:space-between; align-items:center; background:#e9edf5; border-radius:10px 10px 0 0;
}
.faculty-body { display:none; padding:15px;
}
.faculty-body.show { display:block;
}
.course-block { margin-bottom:16px;
}
.course-title { font-weight:600; color:#012147; margin-bottom:8px;
}
tbody tr:nth-child(even) { background:#f8fafc;
}
.btn-sm-action { padding:6px 14px; border:none; border-radius:8px; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; gap:5px; font-size:13px; font-weight:600;
}
.view-btn { background:#012147; color:#fff;
}
.view-btn:hover { background:#1e3a6e; color:#fff;
}
.empty-note { text-align:center; color:#6b7280; padding:10px;
}
.chevron { transition:.2s;
}
.rotate { transform:rotate(180deg);
}
</style>
@endpush
@section('content')
<div class="container">
    

    <div class="page-header">
        <h2><i class="bi bi-cash-coin"></i> Student Payments</h2>
    </div>

    

    <form method="GET" action="{{ route('admin.payments.index') }}" class="search-box">
        <div class="input-group">
            <input type="text" name="search" class="form-control" placeholder="Search by name or reg no..." value="{{ $search }}">
            <button class="btn btn-primary" type="submit"><i class="fa fa-search"></i></button>
            @if($search)
                <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-secondary">Clear</a>
            @endif
        </div>
    </form>

    @php
        $levelIcons = ['Diploma' => 'fa-certificate', 'HND' => 'fa-graduation-cap', 'Top-up' => 'fa-arrow-up', 'Degree' => 'fa-award'];
        $firstWithStudents = collect($grouped)->filter(fn ($f) => $f->flatten(1)->flatten(1)->count() > 0)->keys()->first() ?? array_key_first($grouped);
    @endphp

    <div class="row g-3 mb-4" id="levelCards">
        @foreach ($grouped as $levelName => $faculties)
            @php $count = $faculties->flatten(1)->flatten(1)->count(); @endphp
            <div class="col-6 col-lg-3">
                <button type="button" class="level-pick {{ $levelName === $firstWithStudents ? 'active' : '' }}" data-level="level-{{ \Illuminate\Support\Str::slug($levelName) }}">
                    <span class="lp-icon"><i class="fa {{ $levelIcons[$levelName] ?? 'fa-layer-group' }}"></i></span>
                    <span class="lp-name">{{ $levelName }}</span>
                    <span class="lp-count">{{ $count }} {{ \Illuminate\Support\Str::plural('student', $count) }}</span>
                </button>
            </div>
        @endforeach
    </div>

    @foreach($grouped as $levelName => $faculties)
        @php $levelId = \Illuminate\Support\Str::slug($levelName); @endphp
        <div class="level-panel" id="level-{{ $levelId }}" @if ($levelName !== $firstWithStudents) hidden @endif>
            <div>
                @forelse($faculties as $facultyName => $courses)
                    @php $facultyId = $levelId.'-'.\Illuminate\Support\Str::slug($facultyName); @endphp
                    <div class="faculty-block">
                        <div class="faculty-header" onclick="toggleBlock('faculty-{{ $facultyId }}', this)">
                            <span><i class="fa fa-building"></i> {{ $facultyName }}</span>
                            <i class="fa fa-chevron-down chevron"></i>
                        </div>
                        <div class="faculty-body" id="faculty-{{ $facultyId }}">
                            @foreach($courses as $courseName => $students)
                                <div class="course-block">
                                    <div class="course-title"><i class="fa fa-book"></i> {{ $courseName }}</div>
                                    <div class="table-responsive">
                                    <table>
                                        <tr><th>Reg No</th><th>Full Name</th><th>Action</th></tr>
                                        @foreach($students as $student)
                                            <tr>
                                                <td>{{ $student->registration_no }}</td>
                                                <td>{{ $student->name }}</td>
                                                <td>
                                                    <a href="{{ route('admin.payments.show', $student->id) }}" class="btn-sm-action view-btn">
                                                        <i class="fa fa-eye"></i> View Payments
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </table>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="empty-note">No students found under {{ $levelName }}.</p>
                @endforelse
            </div>
        </div>
    @endforeach
</div>
@endsection
@push('scripts')
<script>
document.querySelectorAll('.level-pick').forEach(function (btn) {
    btn.addEventListener('click', function () {
        document.querySelectorAll('.level-pick').forEach(function (b) { b.classList.toggle('active', b === btn); });
        document.querySelectorAll('.level-panel').forEach(function (p) { p.hidden = p.id !== btn.dataset.level; });
    });
});

function toggleBlock(id, headerEl) {
    const el = document.getElementById(id);
    el.classList.toggle('show');
    headerEl.querySelector('.chevron').classList.toggle('rotate');
}
@if($search)
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.faculty-body').forEach(el => el.classList.add('show'));
    document.querySelectorAll('.chevron').forEach(el => el.classList.add('rotate'));
});
@endif
</script>
@endpush
