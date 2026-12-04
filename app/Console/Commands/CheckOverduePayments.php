<?php

namespace App\Console\Commands;

use App\Models\PaymentPlan;
use App\Models\Student;
use App\Models\StudentPayment;
use App\Support\PaymentOverdue;
use Illuminate\Console\Command;

/**
 * Daily: make students more than 2 months overdue inactive, and make active again the ones this check blocked
 * who are no longer overdue. Rules in App\Support\PaymentOverdue.
 *
 *   php artisan payments:check-overdue --dry-run   (only lists, changes nothing)
 */
class CheckOverduePayments extends Command
{
    protected $signature = 'payments:check-overdue {--dry-run : Only list the students, change nothing}';

    protected $description = 'Make students with overdue payments inactive (and active again once they are not overdue)';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        ['changes' => $changes, 'infos' => $infos] = PaymentOverdue::checkAll($dry);

        $date = fn ($d) => $d ? $d->format('d M Y') : '-';
        $money = fn ($n) => number_format($n, 2);

        if ($dry) {
            $this->info('DRY RUN - nothing is changed.');
            $this->newLine();

            $plans = PaymentPlan::pluck('student_id');
            $noPlan = Student::whereNotIn('id', $plans)->orderBy('name')->get(['name', 'registration_no', 'status']);
            $this->line("Students with no payment plan (left out): {$noPlan->count()}");
            $this->table(['Name', 'Registration no', 'Status'], $noPlan->map(fn ($s) => [$s->name, $s->registration_no, $s->status])->all());

            $paidIds = StudentPayment::distinct()->pluck('student_id');
            $neverPaid = Student::whereIn('id', $plans)->whereNotIn('id', $paidIds)->orderBy('name')->get(['id', 'name', 'registration_no', 'created_at']);
            $this->line("Students with a payment plan who never paid (counted from the day they were added): {$neverPaid->count()}");
            $this->table(['Name', 'Registration no', 'Added on'], $neverPaid->map(fn ($s) => [$s->name, $s->registration_no, $date($s->created_at)])->all());
        }

        foreach (['warning' => 'Overdue more than 1 month (warning)', 'blocked' => 'Overdue more than 2 months (module pages blocked)'] as $stage => $title) {
            $rows = $infos->where('stage', $stage)->sortByDesc('days_overdue');
            $this->line("$title: {$rows->count()}");
            $this->table(
                ['Name', 'Registration no', 'Status', 'Last payment', 'Balance', 'Days overdue', 'Allowed until'],
                $rows->map(fn ($i) => [
                    $i['student']->name, $i['student']->registration_no, $i['student']->status,
                    $i['last_paid'] ? $date($i['last_paid']) : 'Never (added '.$date($i['from']).')',
                    $money($i['balance']), $i['days_overdue'], $date($i['allowed_until']),
                ])->all()
            );
        }

        $verb = $dry ? 'Would change' : 'Changed';
        $this->line("$verb: {$changes->count()}");
        $this->table(['Name', 'Registration no', 'New status'], $changes->map(fn ($c) => [$c['student']->name, $c['student']->registration_no, $c['change']])->all());

        return self::SUCCESS;
    }
}
