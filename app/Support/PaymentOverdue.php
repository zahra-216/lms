<?php

namespace App\Support;

use App\Models\PaymentPlan;
use App\Models\Student;
use App\Models\StudentPayment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Student payment overdue rules.
 *
 * - Only students with a payment plan and a balance above 0 (total fee minus all payments).
 * - Counted from the latest payment date, or from the day the student was added when they never paid.
 * - More than 1 month after that date: overdue (warning on the student and admin dashboards).
 *   Example: paid 15 Oct -> warning from 16 Nov.
 * - More than 2 months: the student is made inactive, so every module page is blocked.
 *   Example: paid 15 Oct -> access blocked after 15 Dec, inactive from 16 Dec.
 * - Only "active" students are made inactive. A student made inactive by this check (status_reason
 *   "payment_overdue") is made active again once they are no longer 2 months overdue. Statuses the admin
 *   chose by hand are never switched back automatically.
 * - "Allow access until" (access_until), set by the admin: the check leaves the student's status alone up to and
 *   including that date.
 * - Dates are Colombo dates (app timezone). 31 Jan + 1 month = 28 Feb.
 */
class PaymentOverdue
{
    public const REASON = 'payment_overdue';

    /**
     * Figures for one student, or null when the rule does not apply (no payment plan, or nothing left to pay).
     *
     * @return array{student: Student, total_fee: float, paid: float, balance: float, last_paid: ?Carbon,
     *               from: Carbon, from_registration: bool, warn_after: Carbon, block_after: Carbon,
     *               stage: string, days_overdue: int, allowed_until: ?Carbon}|null
     */
    public static function info(Student $student): ?array
    {
        $plan = PaymentPlan::where('student_id', $student->id)->first();
        $payments = StudentPayment::where('student_id', $student->id)
            ->selectRaw('coalesce(sum(amount), 0) as paid, max(date) as last_paid')
            ->first();

        return self::build($student, $plan, (float) ($payments->paid ?? 0), $payments->last_paid ?? null);
    }

    /**
     * Figures for every student who has a payment plan and a balance above 0, keyed by student id.
     *
     * @return Collection<int, array>
     */
    public static function all(): Collection
    {
        $plans = PaymentPlan::all()->keyBy('student_id');
        if ($plans->isEmpty()) {
            return collect();
        }

        $payments = StudentPayment::whereIn('student_id', $plans->keys())
            ->selectRaw('student_id, coalesce(sum(amount), 0) as paid, max(date) as last_paid')
            ->groupBy('student_id')
            ->get()
            ->keyBy('student_id');

        return Student::whereIn('id', $plans->keys())->orderBy('name')->get()
            ->mapWithKeys(function (Student $student) use ($plans, $payments) {
                $p = $payments->get($student->id);

                return [$student->id => self::build($student, $plans->get($student->id), (float) ($p->paid ?? 0), $p->last_paid ?? null)];
            })
            ->filter();
    }

    /** Students who are overdue (more than 1 month), most overdue first, for the admin dashboard. */
    public static function overdue(): Collection
    {
        return self::all()
            ->filter(fn ($i) => $i['stage'] !== 'ok')
            ->sortByDesc('days_overdue')
            ->values();
    }

    private static function build(Student $student, ?PaymentPlan $plan, float $paid, ?string $lastPaid): ?array
    {
        if (! $plan) {
            return null;
        }

        $balance = round((float) $plan->total_fee - $paid, 2);
        if ($balance <= 0) {
            return null;
        }

        $today = Carbon::today();
        $last = $lastPaid ? Carbon::parse(substr($lastPaid, 0, 10))->startOfDay() : null;
        $from = $last ?? Carbon::parse($student->created_at ?? $today)->startOfDay();
        $warnAfter = $from->copy()->addMonthNoOverflow();
        $blockAfter = $from->copy()->addMonthsNoOverflow(2);

        $stage = $today->gt($blockAfter) ? 'blocked' : ($today->gt($warnAfter) ? 'warning' : 'ok');
        $allowed = $student->access_until && $student->access_until->gte($today) ? $student->access_until->copy() : null;

        return [
            'student' => $student,
            'total_fee' => (float) $plan->total_fee,
            'paid' => $paid,
            'balance' => $balance,
            'last_paid' => $last,
            'from' => $from,
            'from_registration' => $last === null,
            'warn_after' => $warnAfter,
            'block_after' => $blockAfter,
            'stage' => $stage,
            'days_overdue' => $stage === 'ok' ? 0 : (int) $warnAfter->diffInDays($today),
            'allowed_until' => $allowed,
        ];
    }

    /**
     * Make the student inactive or active again when the rules say so.
     * Returns "inactive", "active" or null (no change). With $dryRun nothing is saved.
     */
    public static function sync(Student $student, ?array $info, bool $dryRun = false): ?string
    {
        if ($student->access_until && $student->access_until->gte(Carbon::today())) {
            return null; // the admin allowed access up to this date
        }

        $blocked = $info && $info['stage'] === 'blocked';

        if ($blocked && $student->status === 'active') {
            $dryRun || $student->forceFill(['status' => 'inactive', 'status_reason' => self::REASON])->save();

            return 'inactive';
        }

        if (! $blocked && $student->status === 'inactive' && $student->status_reason === self::REASON) {
            $dryRun || $student->forceFill(['status' => 'active', 'status_reason' => null])->save();

            return 'active';
        }

        return null;
    }

    /** Check one student now (at sign-in and after the admin changes their payments or plan). */
    public static function check(Student|int|null $student): ?string
    {
        $student = $student instanceof Student ? $student : Student::find($student);

        return $student ? self::sync($student, self::info($student)) : null;
    }

    /**
     * Check every student (the daily job).
     *
     * @return array{changes: Collection, infos: Collection}
     */
    public static function checkAll(bool $dryRun = false): array
    {
        $infos = self::all();

        // students this check made inactive earlier but who are no longer in the list (for example fully paid)
        $others = Student::where('status_reason', self::REASON)->whereNotIn('id', $infos->keys())->get();

        $changes = collect();
        foreach ($infos as $info) {
            if ($change = self::sync($info['student'], $info, $dryRun)) {
                $changes->push(['student' => $info['student'], 'change' => $change, 'info' => $info]);
            }
        }
        foreach ($others as $student) {
            if ($change = self::sync($student, null, $dryRun)) {
                $changes->push(['student' => $student, 'change' => $change, 'info' => null]);
            }
        }

        return ['changes' => $changes, 'infos' => $infos];
    }
}
