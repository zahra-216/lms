@extends('layouts.admin')
@section('title')
Edit Student
@endsection
@section('back', route('admin.students.index'))
@push('styles')
<style>
.password-wrap { position:relative;
}
.password-wrap .form-control { padding-right:42px;
}
.toggle-eye { position:absolute; top:38px; right:14px; cursor:pointer; color:#64748b;
}
.hint { font-size:12px; color:#6b7280; margin-top:-8px; margin-bottom:16px;
}
.overdue-box { display:flex; gap:10px; align-items:flex-start; background:#fef3c7; border:1px solid #fcd34d; color:#78350f; border-radius:10px; padding:10px 14px; margin-bottom:16px; font-size:13.5px; text-align:left;
}
.overdue-box .bi { margin-top:2px;
}
</style>
@endpush
@section('content')
<div class="container">
    

    <div class="page-header">
        <h3><i class="bi bi-pencil-square"></i> Edit Student</h3>
    </div>

    @if($errors->any())
        <div class="alert alert-danger rounded-3">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card-box">
            <div class="text-center mb-4" style="padding-bottom:20px; border-bottom:1px solid #e2e8f0;">
                <img src="{{ route('admin.students.qr', $student->id) }}" alt="QR Code" style="width:180px; border-radius:10px;">
                <div class="mt-2">
                    <a href="{{ route('admin.students.qr', $student->id) }}" download="{{ $student->registration_no }}-qr.svg" class="back-btn" style="margin:0; display:inline-flex;">
                        <i class="bi bi-download"></i> Download QR
                    </a>
                </div>
            </div>
        <form action="{{ route('admin.students.update', $student->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="mb-3">
                <label class="form-label">Registration Number</label>
                <input type="text" name="registration_no" class="form-control" value="{{ $student->registration_no }}"
                       style="text-transform:uppercase;" oninput="this.value = this.value.toUpperCase();" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control" value="{{ $student->name }}" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="{{ $student->email }}">
            </div>

            <div class="mb-3">
                <label class="form-label">Branch</label>
                <select name="branch" class="form-select" required>
                    <option value="">Select Branch</option>
                    <option value="Head Office - Mount Lavinia" {{ $student->branch == 'Head Office - Mount Lavinia' ? 'selected' : '' }}>Head Office - Mount Lavinia</option>
                    <option value="Sammanthurai Branch" {{ $student->branch == 'Sammanthurai Branch' ? 'selected' : '' }}>Sammanthurai Branch</option>
                    <option value="Batticaloa Branch" {{ $student->branch == 'Batticaloa Branch' ? 'selected' : '' }}>Batticaloa Branch</option>
                    <option value="Trincomalee Branch" {{ $student->branch == 'Trincomalee Branch' ? 'selected' : '' }}>Trincomalee Branch</option>
                    <option value="Nuwara Eliya Branch" {{ $student->branch == 'Nuwara Eliya Branch' ? 'selected' : '' }}>Nuwara Eliya Branch</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Course</label>
                <select name="course_id" id="course_id" class="form-select" required>
                    <option value="">Select Course</option>
                    @foreach($courses as $c)
                        <option value="{{ $c->id }}" {{ $student->course_id == $c->id ? 'selected' : '' }}>{{ $c->code }} - {{ $c->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Level</label>
                <select name="level_id" id="level_id" class="form-select" required>
                    <option value="">Select Level</option>
                    @foreach($levels as $l)
                        <option value="{{ $l->id }}" {{ $student->level_id == $l->id ? 'selected' : '' }}>{{ $l->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Semester</label>
                <select name="semester_id" id="semester_id" class="form-select" required>
                    <option value="">Select Semester</option>
                    @foreach($semesters as $s)
                        <option value="{{ $s->id }}" {{ $student->semester_id == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select" required>
                    <option value="active" {{ $student->status == 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ $student->status == 'inactive' ? 'selected' : '' }}>Inactive</option>
                    <option value="dropped" {{ $student->status == 'dropped' ? 'selected' : '' }}>Dropped Out</option>
                </select>
                <div class="form-text">Inactive and Dropped Out students cannot open their modules (notes, videos, recordings, assignments, quizzes, marks). They can still sign in and see the dashboard, payments and profile.</div>
            </div>

            @if ($overdue && $overdue['stage'] !== 'ok')
                <div class="overdue-box">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div>
                        <strong>Payment overdue by {{ $overdue['days_overdue'] }} {{ $overdue['days_overdue'] === 1 ? 'day' : 'days' }}.</strong>
                        Last payment: {{ $overdue['last_paid'] ? $overdue['last_paid']->format('d M Y') : 'none (added '.$overdue['from']->format('d M Y').')' }}.
                        Balance due: {{ number_format($overdue['balance'], 2) }}.
                        @if ($overdue['stage'] === 'blocked' && $student->status !== 'active')
                            The student is over 2 months overdue, so their module pages are blocked.
                        @elseif ($overdue['stage'] === 'blocked')
                            The student is over 2 months overdue{{ $overdue['allowed_until'] ? ', but access is allowed until '.$overdue['allowed_until']->format('d M Y') : '; the daily check makes them Inactive' }}.
                        @else
                            Module pages will be blocked after {{ $overdue['block_after']->format('d M Y') }}.
                        @endif
                        To give them more time, set <em>Active</em> and an <em>Allow access until</em> date below.
                    </div>
                </div>
            @elseif ($student->status_reason === \App\Support\PaymentOverdue::REASON)
                <div class="overdue-box"><i class="bi bi-info-circle-fill"></i><div>This student was made Inactive automatically because their payment was overdue.</div></div>
            @endif

            <div class="mb-3">
                <label class="form-label">Allow access until <span class="text-muted fw-normal">(optional)</span></label>
                <input type="date" name="access_until" class="form-control" value="{{ old('access_until', $student->access_until?->format('Y-m-d')) }}">
                <div class="form-text">Up to and including this date, the payment overdue check does not change this student's status. Use it when a student asks for more time to pay. Leave empty for the normal rule.</div>
            </div>

            <div class="mb-3 password-wrap">
                <label class="form-label">New Password</label>
                <input type="password" name="password" id="studentNewPassword" class="form-control" placeholder="Leave blank to keep unchanged">
                <i class="bi bi-eye toggle-eye" onclick="togglePassword('studentNewPassword', this)"></i>
            </div>

            <div class="mb-2 password-wrap">
                <label class="form-label">Confirm New Password</label>
                <input type="password" name="password_confirmation" id="studentConfirmPassword" class="form-control">
                <i class="bi bi-eye toggle-eye" onclick="togglePassword('studentConfirmPassword', this)"></i>
            </div>
            <div class="hint">Only fill this in if you want to reset the student's password.</div>

            <button type="submit" class="btn-navy">Update Student</button>
        </form>
    </div>
</div>
@endsection
@push('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
function togglePassword(id, icon) {
    const input = document.getElementById(id);
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
    }
}

$(document).ready(function () {
    $('#course_id').on('change', function () {
        let courseId = $(this).val();
        $('#level_id').html('<option value="">Loading...</option>');

        if (courseId) {
            $.ajax({
                url: '/admin/get-levels/' + courseId,
                type: 'GET',
                success: function (data) {
                    $('#level_id').empty().append('<option value="">Select Level</option>');
                    if (data.length === 0) {
                        $('#level_id').append('<option>No levels found</option>');
                        return;
                    }
                    data.forEach(function (l) {
                        $('#level_id').append(`<option value="${l.id}">${l.name}</option>`);
                    });
                }
            });
        } else {
            $('#level_id').html('<option value="">Select Level</option>');
        }
    });

    $('#level_id').on('change', function () {
        let levelId = $(this).val();
        $('#semester_id').html('<option value="">Loading...</option>');

        if (levelId) {
            $.ajax({
                url: '/admin/get-semesters/' + levelId,
                type: 'GET',
                success: function (data) {
                    $('#semester_id').empty().append('<option value="">Select Semester</option>');
                    if (data.length === 0) {
                        $('#semester_id').append('<option>No semesters found</option>');
                        return;
                    }
                    data.forEach(function (s) {
                        $('#semester_id').append(`<option value="${s.id}">${s.name}</option>`);
                    });
                }
            });
        } else {
            $('#semester_id').html('<option value="">Select Semester</option>');
        }
    });
});
</script>
@endpush
