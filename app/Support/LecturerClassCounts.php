<?php

namespace App\Support;

use App\Models\LectureRecord;
use App\Models\Lecturer;
use App\Models\LecturerPayment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Admin dashboard: how many online and physical classes each lecturer has held since they were last paid.
 *
 * - Online and physical are counted separately, each from the latest "Paid date" of a payment of that type,
 *   up to the same date one month later. Classes after that month are reported as "more after ...".
 * - A lecturer never paid for a type: all their classes of that type are counted.
 * - One class = one date and time slot of a lecturer, however many modules it covers.
 * - Only complete records count: lecturer, class type, date, start time, end time and content covered.
 */
class LecturerClassCounts
{
    public const TYPES = ['online' => 'Online', 'physical' => 'Physical'];

    /**
     * @return Collection<int, array{lecturer: Lecturer, types: array<string, array{count: int, from: ?Carbon, to: ?Carbon, after: int}>, unmarked: int}>
     */
    public static function all(): Collection
    {
        $paid = LecturerPayment::whereNotNull('paid_date')
            ->selectRaw('lecturer_id, type_of_lecture, max(paid_date) as last_paid')
            ->groupBy('lecturer_id', 'type_of_lecture')
            ->get()
            ->mapWithKeys(fn ($p) => [$p->lecturer_id.'|'.$p->type_of_lecture => $p->last_paid]);

        $classes = LectureRecord::whereNotNull('lecturer_id')
            ->whereNotNull('date')->whereNotNull('start_time')->whereNotNull('end_time')
            ->get(['lecturer_id', 'class_type', 'date', 'start_time', 'end_time', 'content_covered'])
            ->groupBy(fn ($r) => implode('|', [$r->lecturer_id, $r->class_type, $r->date, $r->start_time, $r->end_time]))
            ->filter(fn (Collection $modules) => $modules->every(fn ($r) => trim((string) $r->content_covered) !== ''))
            ->map(fn (Collection $modules) => $modules->first())
            ->groupBy('lecturer_id');

        return Lecturer::orderBy('name')->get()->map(function (Lecturer $lecturer) use ($paid, $classes) {
            $held = $classes->get($lecturer->id, collect());
            $types = [];

            foreach (array_keys(self::TYPES) as $type) {
                $dates = $held->where('class_type', $type)->map(fn ($r) => substr((string) $r->date, 0, 10));
                $last = $paid->get($lecturer->id.'|'.$type);

                if (! $last) {
                    $types[$type] = ['count' => $dates->count(), 'from' => null, 'to' => null, 'after' => 0];

                    continue;
                }

                $from = Carbon::parse($last)->startOfDay();
                $to = $from->copy()->addMonthNoOverflow(); // 31 Jan -> 28 Feb, not into March

                $types[$type] = [
                    'count' => $dates->filter(fn ($d) => $d >= $from->toDateString() && $d <= $to->toDateString())->count(),
                    'from' => $from,
                    'to' => $to,
                    'after' => $dates->filter(fn ($d) => $d > $to->toDateString())->count(),
                ];
            }

            return [
                'lecturer' => $lecturer,
                'types' => $types,
                // complete classes that cannot be counted because nobody chose Online or Physical
                'unmarked' => $held->whereNotIn('class_type', array_keys(self::TYPES))->count(),
            ];
        });
    }
}
