@extends('layouts.student')
@section('title')
Access blocked
@endsection
@section('back', route('dashboard'))
@push('styles')
<style>
.access-blocked { max-width:640px; margin:0 auto; background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:28px 24px; text-align:center; box-shadow:0 2px 8px rgba(0,0,0,0.06); }
.access-blocked .icon { width:64px; height:64px; border-radius:50%; background:#fee2e2; color:#b91c1c; display:inline-grid; place-items:center; font-size:30px; margin-bottom:14px; }
.access-blocked h5 { font-weight:800; color:#012147; margin-bottom:10px; }
.lms-main .access-blocked p { color:#475569; margin-bottom:10px; text-align:center; }
.access-blocked .facts { display:inline-block; text-align:left; margin:6px 0 10px; padding:0; list-style:none; font-size:14.5px; color:#334155; }
.access-blocked .facts li { padding:2px 0; }
.access-blocked .contact { margin-top:16px; padding:12px 14px; background:#f1f5f9; border-radius:10px; font-size:14.5px; overflow-wrap:anywhere; }
.access-blocked .btns { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; margin-top:16px; }
</style>
@endpush
@section('content')
<div class="container my-2">
    <div class="access-blocked">
        <div class="icon"><i class="bi bi-lock-fill"></i></div>

        @if ($overdue || $student->status_reason === \App\Support\PaymentOverdue::REASON)
            <h5>Payment overdue - course materials are blocked</h5>
            <p>Your payment is overdue, so you cannot open your modules, notes, videos, recordings, assignments, quizzes or marks right now.</p>
            @if ($overdue)
                <ul class="facts">
                    <li><strong>Last payment:</strong> {{ $overdue['last_paid'] ? $overdue['last_paid']->format('d M Y') : 'No payment yet' }}</li>
                    <li><strong>Balance due:</strong> {{ number_format($overdue['balance'], 2) }}</li>
                </ul>
            @endif
            <p>Please contact the campus admin office to settle the payment. Access opens again once the payment is recorded.</p>
        @else
            <h5>Course materials are blocked for your account</h5>
            <p>
                You cannot open your modules right now, because your student status is
                <strong>{{ $student->status === 'dropped' ? 'Dropped Out' : 'Inactive' }}</strong>.
            </p>
            <p>If you think this is a mistake, please contact the campus admin office and ask them to check your student status.</p>
        @endif

        <div class="contact"><i class="bi bi-envelope"></i> Email: <a href="mailto:info.ttmetro@gmail.com">info.ttmetro@gmail.com</a></div>
        <div class="btns">
            <a href="{{ route('student.my.payments') }}" class="btn btn-primary"><i class="bi bi-wallet2"></i> My Payments</a>
            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary"><i class="bi bi-house"></i> Dashboard</a>
        </div>
    </div>
</div>
@endsection
