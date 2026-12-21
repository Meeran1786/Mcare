<?php

namespace App\Services;

use App\Models\DoseLog;
use App\Models\Reminder;
use App\Models\User;
use Carbon\Carbon;

/**
 * Dose-by-dose summary for the last N days, built from the reminder schedule
 * and the dose history. A dose with no answer counts as "not recorded", not
 * as missed, because patients on the old app never tap Taken.
 */
class AdherenceReport
{
    public static function build(User $user, int $days = 30, ?Carbon $now = null): array
    {
        $now = ($now ?? Carbon::now())->copy();
        $reminders = Reminder::where('user_id', $user->id)->get();
        $rows = [];
        $totals = ['scheduled' => 0, 'taken' => 0, 'skipped' => 0, 'missed' => 0, 'not_recorded' => 0];

        foreach ($reminders as $reminder) {
            $tz = $reminder->timezone ?: config('app.timezone');
            $end = $now->copy()->setTimezone($tz);
            $start = $end->copy()->subDays($days - 1)->startOfDay();
            $created = $reminder->created_at?->copy()->setTimezone($tz);
            if ($created && $created->greaterThan($start)) {
                $start = $created;
            }

            $logs = DoseLog::where('reminder_id', $reminder->id)
                ->where('scheduled_for', '>=', $start->format('Y-m-d H:i'))
                ->where('scheduled_for', '<=', $end->format('Y-m-d H:i'))
                ->pluck('status', 'scheduled_for');

            $row = ['reminder_id' => $reminder->id, 'medicine' => $reminder->medicine_name ?: 'Medicine',
                'time' => substr((string) $reminder->time, 0, 5), 'is_active' => (bool) $reminder->is_active,
                'scheduled' => 0, 'taken' => 0, 'skipped' => 0, 'missed' => 0, 'not_recorded' => 0];

            $day = $start->copy()->startOfDay();
            for ($i = 0; $i <= $days && $day->lessThanOrEqualTo($end); $i++, $day->addDay()) {
                if (!in_array($day->format('D'), $reminder->days ?? [], true)) {
                    continue;
                }
                $at = $day->copy()->setTimeFromTimeString((string) $reminder->time);
                if ($at->lessThan($start) || $at->greaterThan($end)) {
                    continue;
                }
                $row['scheduled']++;
                $status = $logs[$at->format('Y-m-d H:i')] ?? null;
                $key = in_array($status, ['taken', 'skipped', 'missed'], true) ? $status : 'not_recorded';
                $row[$key]++;
            }

            if ($row['scheduled'] === 0) {
                continue;
            }
            $row['taken_percent'] = (int) round(100 * $row['taken'] / $row['scheduled']);
            foreach ($totals as $k => $v) {
                $totals[$k] += $row[$k];
            }
            $rows[] = $row;
        }

        $totals['taken_percent'] = $totals['scheduled'] ? (int) round(100 * $totals['taken'] / $totals['scheduled']) : null;

        return [
            'patient' => ['name' => $user->name, 'mobile_number' => $user->mobile_number],
            'days' => $days,
            'from' => $now->copy()->subDays($days - 1)->format('Y-m-d'),
            'to' => $now->format('Y-m-d'),
            'generated_at' => $now->toIso8601String(),
            'totals' => $totals,
            'medicines' => $rows,
        ];
    }
}
