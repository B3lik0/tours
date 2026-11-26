<?php

namespace App\Services;

use Carbon\CarbonInterface;

final class Format
{
    public static function duration(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        if ($hours > 0 && $remainingMinutes > 0) {
            return __('site.duration.hours_minutes', [
                'hours' => $hours,
                'minutes' => $remainingMinutes,
            ]);
        }

        if ($hours > 0) {
            return trans_choice('site.duration.hours', $hours);
        }

        return trans_choice('site.duration.minutes', $remainingMinutes);
    }

    public static function date(CarbonInterface $date, string $timezone): string
    {
        return $date->copy()
            ->setTimezone($timezone)
            ->locale(app()->getLocale())
            ->isoFormat('ddd D MMM YYYY');
    }

    public static function time(CarbonInterface $date, string $timezone): string
    {
        return $date->copy()->setTimezone($timezone)->format('H:i');
    }
}
