<?php

namespace App\Console\Commands;

use App\Models\PaymentPlan;
use App\Models\Student;
use App\Models\StudentPayment;
use App\Support\PaymentOverdue;
use Illuminate\Console\Command;

/**
 * Lists students by payment overdue level. Changes nothing: student statuses are only changed by the admin.
 * Rules in App\Support\PaymentOverdue.
 *
 *   php artisan payments:check-overdue
 */
class CheckOverduePayments extends Command
{
    protected $signature = 'payments:check-overdue';

    protected $description = 'List students whose payment is overdue (changes nothing)';

    public function handle(): int
    {
        $infos = PaymentOverdue::all();
        $date = fn ($d) => $d ? $d->format('d M Y') : '-';

        $this->info('Only a list - nothing is changed.');
        $this->newLine();

        $plans = PaymentPlan::pluck('student_id');
        $noPlan = Student::whereNotIn('id', $plans)->orderBy('name')->get(['name', 'registration_no', 'status']);
        $this->line("Students with no payment plan (left out): {$noPlan->count()}");
        $this->table(['Name', 'Registration no', 'Status'], $noPlan->map(fn ($s) => [$s->name, $s->registration_no, $s->status])->all());

        $paidIds = StudentPayment::distinct()->pluck('student_id');
        $neverPaid = Student::whereIn('id', $plans)->whereNotIn('id', $paidIds)->orderBy('name')->get(['name', 'registration_no', 'created_at']);
        $this->line("Students with a payment plan who never paid (counted from the day they were added): {$neverPaid->count()}");
        $this->table(['Name', 'Registration no', 'Added on'], $neverPaid->map(fn ($s) => [$s->name, $s->registration_no, $date($s->created_at)])->all());

        foreach (['yellow' => 'Yellow - overdue more than 1 month', 'red' => 'Red - overdue more than 2 months'] as $level => $title) {
            $rows = $infos->where('level', $level)->sortByDesc('days_overdue');
            $this->line("$title: {$rows->count()}");
            $this->table(
                ['Name', 'Registration no', 'Status', 'Last payment', 'Balance', 'Days overdue'],
                $rows->map(fn ($i) => [
                    $i['student']->name, $i['student']->registration_no, $i['student']->status,
                    $i['last_paid'] ? $date($i['last_paid']) : 'Never (added '.$date($i['from']).')',
                    number_format($i['balance'], 2), $i['days_overdue'],
                ])->all()
            );
        }

        return self::SUCCESS;
    }
}
