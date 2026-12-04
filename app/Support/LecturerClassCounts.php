<?php

namespace App\Support;

use App\Models\LectureRecord;
use App\Models\Lecturer;
use App\Models\LecturerPayment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Admin dashboard: how many online and physical classes (and hours) each lecturer has held since they were last paid.
 *
 * - Online and physical are counted separately, each from the latest "Paid date" of a payment of that type.
 * - Counted: classes dated AFTER that paid date, up to today (Colombo time). A class on the paid date itself
 *   is treated as already paid. Classes dated in the future are not counted yet.
 * - A lecturer never paid for a type: all their classes of that type up to today are counted.
 * - One class = one date and time slot of a lecturer, however many modules it covers (its hours count once).
 * - Only complete records count: lecturer, class type, date, start time, end time and content covered.
 * - Complete classes with no type are reported as a warning, with the same rule, counted from the lecturer's
 *   latest payment of either type (all of them when never paid).
 */
class LecturerClassCounts
{
    public const TYPES = ['online' => 'Online', 'physical' => 'Physical'];

    /**
     * @return Collection<int, array{lecturer: Lecturer, types: array<string, array{count: int, minutes: int, hours: float, since: ?Carbon}>, unmarked: int}>
     */
    public static function all(): Collection
    {
        return self::build(Lecturer::orderBy('name')->get());
    }

    /**
     * The same figures for one lecturer (used to pre-fill the payment form).
     *
     * @return array{lecturer: Lecturer, types: array<string, array{count: int, minutes: int, hours: float, since: ?Carbon}>, unmarked: int}
     */
    public static function forLecturer(Lecturer $lecturer): array
    {
        return self::build(collect([$lecturer]), $lecturer->id)->first();
    }

    private static function build(Collection $lecturers, ?int $onlyId = null): Collection
    {
        $today = Carbon::today()->toDateString(); // app timezone is Asia/Colombo

        $paid = LecturerPayment::whereNotNull('paid_date')
            ->when($onlyId, fn ($q) => $q->where('lecturer_id', $onlyId))
            ->selectRaw('lecturer_id, type_of_lecture, max(paid_date) as last_paid')
            ->groupBy('lecturer_id', 'type_of_lecture')
            ->get()
            ->mapWithKeys(fn ($p) => [$p->lecturer_id.'|'.$p->type_of_lecture => substr((string) $p->last_paid, 0, 10)]);

        $classes = LectureRecord::whereNotNull('lecturer_id')
            ->when($onlyId, fn ($q) => $q->where('lecturer_id', $onlyId))
            ->whereNotNull('date')->whereNotNull('start_time')->whereNotNull('end_time')
            ->whereDate('date', '<=', $today)
            ->get(['lecturer_id', 'class_type', 'date', 'start_time', 'end_time', 'content_covered'])
            ->groupBy(fn ($r) => implode('|', [$r->lecturer_id, $r->class_type, $r->date, $r->start_time, $r->end_time]))
            ->filter(fn (Collection $modules) => $modules->every(fn ($r) => trim((string) $r->content_covered) !== ''))
            ->map(fn (Collection $modules) => $modules->first())
            ->groupBy('lecturer_id');

        return $lecturers->map(function (Lecturer $lecturer) use ($paid, $classes) {
            $held = $classes->get($lecturer->id, collect());
            $types = [];

            foreach (array_keys(self::TYPES) as $type) {
                $last = $paid->get($lecturer->id.'|'.$type);

                // dates are plain Y-m-d strings, so a text compare is a date compare
                $counted = $held->where('class_type', $type)
                    ->filter(fn ($r) => ! $last || substr((string) $r->date, 0, 10) > $last);

                $minutes = $counted->sum(fn ($r) => self::minutes($r->start_time, $r->end_time));

                $types[$type] = [
                    'count' => $counted->count(),
                    'minutes' => $minutes,
                    'hours' => round($minutes / 60, 2),
                    'since' => $last ? Carbon::parse($last) : null,
                ];
            }

            // Complete classes that cannot be counted because nobody chose Online or Physical. Same date rule:
            // after the lecturer's latest payment of either type (no type = no type-specific date), up to today.
            $lastAny = collect(array_keys(self::TYPES))
                ->map(fn ($type) => $paid->get($lecturer->id.'|'.$type))
                ->filter()
                ->max();

            return [
                'lecturer' => $lecturer,
                'types' => $types,
                'unmarked' => $held->whereNotIn('class_type', array_keys(self::TYPES))
                    ->filter(fn ($r) => ! $lastAny || substr((string) $r->date, 0, 10) > $lastAny)
                    ->count(),
            ];
        });
    }

    /** Length of one class in minutes (0 when the end time is not after the start time). */
    private static function minutes(string $start, string $end): int
    {
        $s = Carbon::parse($start);
        $e = Carbon::parse($end);

        return $e->greaterThan($s) ? (int) $s->diffInMinutes($e) : 0;
    }

    /** "12h 30m", "2h", "45m", "0h" */
    public static function hoursLabel(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return trim(($h || ! $m ? "{$h}h " : '').($m ? "{$m}m" : ''));
    }
}
