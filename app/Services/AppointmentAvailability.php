<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\AppointmentSetting;
use App\Models\BlockedTime;
use App\Models\Holiday;
use App\Models\WorkingHour;
use Carbon\Carbon;

class AppointmentAvailability
{
    /**
     * Determine whether a specific time slot is bookable.
     */
    public function isSlotAvailable(AppointmentService $service, Carbon $startsAt, ?int $excludeAppointmentId = null): bool
    {
        $settings = AppointmentSetting::allSettings();
        $interval = (int) ($settings['appointment_interval'] ?? 30);
        $minNotice = (int) ($settings['min_booking_notice'] ?? 120);
        $maxFuture = (int) ($settings['max_future_booking_days'] ?? 90);
        $maxPerSlot = (int) ($settings['max_bookings_per_slot'] ?? 1);
        $maxPerDay = (int) ($settings['max_bookings_per_day'] ?? 50);

        $now = now();

        // Past date check
        if ($startsAt->lt($now)) {
            return false;
        }

        // Minimum notice check
        if ($startsAt->lt($now->copy()->addMinutes($minNotice))) {
            return false;
        }

        // Max future booking check
        if ($startsAt->gt($now->copy()->addDays($maxFuture))) {
            return false;
        }

        // Holiday check
        if ($this->isHoliday($startsAt)) {
            return false;
        }

        // Working hours check
        $workingHour = WorkingHour::where('day_of_week', $startsAt->dayOfWeek)->first();
        if (!$workingHour || !$workingHour->is_open || !$workingHour->open_time || !$workingHour->close_time) {
            return false;
        }

        $duration = $service->duration + $service->buffer_before + $service->buffer_after;
        $apptEnd = $startsAt->copy()->addMinutes($duration);

        $openTime = Carbon::parse($startsAt->toDateString() . ' ' . $workingHour->open_time);
        $closeTime = Carbon::parse($startsAt->toDateString() . ' ' . $workingHour->close_time);

        if ($apptEnd->gt($closeTime)) {
            return false;
        }

        // Blocked time check
        if ($this->isBlocked($startsAt, $apptEnd)) {
            return false;
        }

        // Max bookings per day
        $dayCount = Appointment::whereDate('starts_at', $startsAt->toDateString())
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->when($excludeAppointmentId, fn ($q) => $q->where('id', '!=', $excludeAppointmentId))
            ->count();
        if ($dayCount >= $maxPerDay) {
            return false;
        }

        // Double-booking check (overlapping appointments)
        $overlaps = Appointment::where('starts_at', '<', $apptEnd)
            ->where('ends_at', '>', $startsAt)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->when($excludeAppointmentId, fn ($q) => $q->where('id', '!=', $excludeAppointmentId))
            ->count();

        if ($overlaps >= $maxPerSlot) {
            return false;
        }

        return true;
    }

    /**
     * Generate the list of available time slots for a given service and date.
     */
    public function availableSlots(AppointmentService $service, Carbon $date): array
    {
        $settings = AppointmentSetting::allSettings();
        $interval = (int) ($settings['appointment_interval'] ?? 30);
        $slots = [];

        $workingHour = WorkingHour::where('day_of_week', $date->dayOfWeek)->first();
        if (!$workingHour || !$workingHour->is_open || !$workingHour->open_time || !$workingHour->close_time) {
            return $slots;
        }

        $open = Carbon::parse($date->toDateString() . ' ' . $workingHour->open_time);
        $close = Carbon::parse($date->toDateString() . ' ' . $workingHour->close_time);

        $duration = $service->duration + $service->buffer_before + $service->buffer_after;

        for ($time = $open->copy(); $time->copy()->addMinutes($duration)->lte($close); $time->addMinutes($interval)) {
            if ($this->isSlotAvailable($service, $time->copy())) {
                $slots[] = $time->copy();
            }
        }

        return $slots;
    }

    /**
     * Check if a date is a holiday (or a recurring holiday for that month/day).
     */
    public function isHoliday(Carbon $date): bool
    {
        $holidays = Holiday::all();
        foreach ($holidays as $holiday) {
            if ($holiday->is_recurring) {
                if ($holiday->date->format('m-d') === $date->format('m-d')) {
                    return true;
                }
            } elseif ($holiday->date->toDateString() === $date->toDateString()) {
                return true;
            }
        }
        return false;
    }

    /**
     * Check if a time range is within a blocked time window.
     */
    public function isBlocked(Carbon $start, Carbon $end): bool
    {
        $blocks = BlockedTime::all();
        foreach ($blocks as $block) {
            $blockStart = null;
            $blockEnd = null;

            if ($block->date) {
                if ($block->date->toDateString() !== $start->toDateString()) {
                    continue;
                }
                $blockStart = Carbon::parse($block->date->toDateString() . ' ' . $block->start_time);
                $blockEnd = Carbon::parse($block->date->toDateString() . ' ' . $block->end_time);
            } elseif ($block->is_recurring && $block->day_of_week !== null) {
                if ($block->day_of_week !== $start->dayOfWeek) {
                    continue;
                }
                $blockStart = Carbon::parse($start->toDateString() . ' ' . $block->start_time);
                $blockEnd = Carbon::parse($start->toDateString() . ' ' . $block->end_time);
            } else {
                continue;
            }

            // Overlap check
            if ($start->lt($blockEnd) && $end->gt($blockStart)) {
                return true;
            }
        }
        return false;
    }
}

