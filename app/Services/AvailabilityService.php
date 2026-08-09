<?php

namespace App\Services;

use App\Models\Clinic;
use App\Models\Doctor;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

class AvailabilityService
{
    /**
     * Return the free slots for a doctor on a given calendar date,
     * expressed as ISO-8601 start times, excluding slots that overlap
     * an existing non-cancelled appointment.
     *
     * @return array<int, string>
     */
    public function freeSlots(Doctor $doctor, string $date): array
    {
        $dayStart = Carbon::parse("{$date} {$doctor->works_from}");
        $dayEnd = Carbon::parse("{$date} {$doctor->works_until}");

        $bookedRanges = $doctor->appointments()
            ->where('status', '!=', 'cancelled')
            ->whereBetween('starts_at', [$dayStart, $dayEnd])
            ->get(['starts_at', 'ends_at']);

        $slots = [];

        foreach (CarbonPeriod::create($dayStart, "{$doctor->slot_minutes} minutes", $dayEnd->copy()->subMinutes($doctor->slot_minutes)) as $slotStart) {
            $slotEnd = $slotStart->copy()->addMinutes($doctor->slot_minutes);

            $overlaps = $bookedRanges->contains(
                fn ($appointment) => $slotStart->lt($appointment->ends_at) && $slotEnd->gt($appointment->starts_at)
            );

            if (! $overlaps) {
                $slots[] = $slotStart->toIso8601String();
            }
        }

        return $slots;
    }

    /**
     * Keep only the clinics that have at least one doctor with a free slot
     * on the given date (and, if provided, starting at that exact time).
     *
     * @param  Collection<int, Clinic>  $clinics
     * @return Collection<int, Clinic>
     */
    public function filterClinicsWithAvailability(Collection $clinics, string $date, ?string $time = null): Collection
    {
        return $clinics
            ->filter(fn (Clinic $clinic) => $clinic->doctors->contains(
                fn (Doctor $doctor) => $this->doctorIsFreeOn($doctor, $date, $time)
            ))
            ->values();
    }

    private function doctorIsFreeOn(Doctor $doctor, string $date, ?string $time): bool
    {
        $slots = $this->freeSlots($doctor, $date);

        if (! $time) {
            return $slots !== [];
        }

        foreach ($slots as $slot) {
            if (str_contains($slot, "T{$time}")) {
                return true;
            }
        }

        return false;
    }
}
