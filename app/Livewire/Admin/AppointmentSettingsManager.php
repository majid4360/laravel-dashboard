<?php

namespace App\Livewire\Admin;

use App\Models\AppointmentSetting;
use App\Models\BlockedTime;
use App\Models\Holiday;
use App\Models\WorkingHour;
use Livewire\Component;

class AppointmentSettingsManager extends Component
{
    public string $activeTab = 'working_hours';
    public array $settings = [];
    public array $workingHours = [];
    public array $blockedTimes = [];
    public array $holidays = [];

    protected $rules = [
        'workingHours.*.open_time' => 'nullable',
        'workingHours.*.close_time' => 'nullable',
    ];

    public function mount(): void
    {
        foreach (AppointmentSetting::allSettings() as $key => $value) {
            $this->settings[$key] = $value;
        }
        $this->loadWorkingHours();
        $this->loadBlockedTimes();
        $this->loadHolidays();
    }

    private function loadWorkingHours(): void
    {
        $this->workingHours = WorkingHour::orderBy('day_of_week')->get()
            ->map(fn ($w) => [
                'id' => $w->id,
                'day_of_week' => $w->day_of_week,
                'is_open' => (bool) $w->is_open,
                'open_time' => $w->open_time,
                'close_time' => $w->close_time,
            ])->toArray();
    }

    private function loadBlockedTimes(): void
    {
        $this->blockedTimes = BlockedTime::orderBy('date')->orderBy('start_time')->get()
            ->map(fn ($b) => [
                'id' => $b->id,
                'title' => $b->title,
                'date' => $b->date?->toDateString(),
                'day_of_week' => $b->day_of_week,
                'start_time' => $b->start_time,
                'end_time' => $b->end_time,
                'is_recurring' => (bool) $b->is_recurring,
            ])->toArray();
    }

    private function loadHolidays(): void
    {
        $this->holidays = Holiday::orderBy('date')->get()
            ->map(fn ($h) => [
                'id' => $h->id,
                'name' => $h->name,
                'date' => $h->date->toDateString(),
                'is_recurring' => (bool) $h->is_recurring,
            ])->toArray();
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function saveSettings(): void
    {
        foreach ($this->settings as $key => $value) {
            AppointmentSetting::setValue($key, $value);
        }
        session()->flash('message', 'Settings saved.');
    }

    public function saveWorkingHours(): void
    {
        foreach ($this->workingHours as $wh) {
            WorkingHour::updateOrCreate(
                ['id' => $wh['id'] ?? null],
                [
                    'day_of_week' => $wh['day_of_week'],
                    'is_open' => $wh['is_open'] ?? false,
                    'open_time' => ($wh['is_open'] ?? false) ? $wh['open_time'] : null,
                    'close_time' => ($wh['is_open'] ?? false) ? $wh['close_time'] : null,
                ]
            );
        }
        $this->loadWorkingHours();
        session()->flash('message', 'Working hours saved.');
    }

    public function addBlockedTime(): void
    {
        $this->blockedTimes[] = ['id' => null, 'title' => '', 'date' => now()->toDateString(), 'day_of_week' => null, 'start_time' => '12:00', 'end_time' => '13:00', 'is_recurring' => false];
    }

    public function removeBlockedTime(int $index): void
    {
        $bt = $this->blockedTimes[$index] ?? null;
        if ($bt && !empty($bt['id'])) {
            BlockedTime::find($bt['id'])?->delete();
        }
        unset($this->blockedTimes[$index]);
        $this->blockedTimes = array_values($this->blockedTimes);
    }

    public function saveBlockedTimes(): void
    {
        foreach ($this->blockedTimes as $bt) {
            $data = [
                'title' => $bt['title'] ?: 'Blocked',
                'date' => (!empty($bt['is_recurring']) || empty($bt['date'])) ? null : $bt['date'],
                'day_of_week' => !empty($bt['is_recurring']) ? $bt['day_of_week'] : null,
                'start_time' => $bt['start_time'],
                'end_time' => $bt['end_time'],
                'is_recurring' => $bt['is_recurring'] ?? false,
            ];
            if (!empty($bt['id'])) {
                BlockedTime::find($bt['id'])?->update($data);
            } else {
                BlockedTime::create($data);
            }
        }
        $this->loadBlockedTimes();
        session()->flash('message', 'Blocked times saved.');
    }

    public function addHoliday(): void
    {
        $this->holidays[] = ['id' => null, 'name' => '', 'date' => now()->toDateString(), 'is_recurring' => false];
    }

    public function removeHoliday(int $index): void
    {
        $h = $this->holidays[$index] ?? null;
        if ($h && !empty($h['id'])) {
            Holiday::find($h['id'])?->delete();
        }
        unset($this->holidays[$index]);
        $this->holidays = array_values($this->holidays);
    }

    public function saveHolidays(): void
    {
        foreach ($this->holidays as $h) {
            $data = ['name' => $h['name'] ?: 'Holiday', 'date' => $h['date'], 'is_recurring' => $h['is_recurring'] ?? false];
            if (!empty($h['id'])) {
                Holiday::find($h['id'])?->update($data);
            } else {
                Holiday::create($data);
            }
        }
        $this->loadHolidays();
        session()->flash('message', 'Holidays saved.');
    }

    public function render()
    {
        return view('livewire.admin.appointment-settings-manager');
    }
}
