<?php

namespace App\Support;

use App\Models\PaymentPlan;
use App\Models\Student;
use App\Models\StudentPayment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Student payment overdue warnings. Nothing here changes a student's status: only the admin does that, by hand.
 *
 * - Only students with a payment plan and a balance above 0 (total fee minus all payments).
 * - Counted from the latest payment date, or from the day the student was added when they never paid.
 * - More than 1 month after that date: yellow warning (student dashboard and admin dashboard).
 *   Example: paid 15 Oct -> yellow from 16 Nov.
 * - More than 2 months: red warning. Example: paid 15 Oct -> red from 16 Dec.
 * - Days overdue are counted from the 1-month mark. Dates are Colombo dates (app timezone). 31 Jan + 1 month = 28 Feb.
 */
class PaymentOverdue
{
    /**
     * Figures for one student, or null when the rule does not apply (no payment plan, or nothing left to pay).
     *
     * @return array{student: Student, total_fee: float, paid: float, balance: float, last_paid: ?Carbon,
     *               from: Carbon, from_registration: bool, yellow_after: Carbon, red_after: Carbon,
     *               level: string, days_overdue: int}|null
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

    /** Overdue students of one level ("yellow" or "red"), most overdue first, for the admin dashboard. */
    public static function overdue(string $level): Collection
    {
        return self::all()
            ->filter(fn ($i) => $i['level'] === $level)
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
        $yellowAfter = $from->copy()->addMonthNoOverflow();
        $redAfter = $from->copy()->addMonthsNoOverflow(2);

        $level = $today->gt($redAfter) ? 'red' : ($today->gt($yellowAfter) ? 'yellow' : 'ok');

        return [
            'student' => $student,
            'total_fee' => (float) $plan->total_fee,
            'paid' => $paid,
            'balance' => $balance,
            'last_paid' => $last,
            'from' => $from,
            'from_registration' => $last === null,
            'yellow_after' => $yellowAfter,
            'red_after' => $redAfter,
            'level' => $level,
            'days_overdue' => $level === 'ok' ? 0 : (int) $yellowAfter->diffInDays($today),
        ];
    }
}
