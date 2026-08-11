<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        {{-- Toolbar --}}
        <div class="flex flex-wrap items-center justify-between gap-3 p-4 border-b border-gray-200 dark:border-gray-800">
            <div class="flex items-center gap-2">
                <button wire:click="prev" class="p-2 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50">&larr;</button>
                <button wire:click="today" class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-gray-50">Today</button>
                <button wire:click="next" class="p-2 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-50">&rarr;</button>
                <span class="text-lg font-semibold text-gray-800 dark:text-white/90 ml-2">{{ \Carbon\Carbon::parse($currentDate)->format('F Y') }}</span>
            </div>
            <div class="flex items-center gap-2">
                <div class="flex rounded-lg border border-gray-300 dark:border-gray-600 overflow-hidden">
                    @foreach (['day' => 'Day', 'week' => 'Week', 'month' => 'Month', 'agenda' => 'Agenda'] as $key => $label)
                        <button wire:click="setView('{{ $key }}')" class="px-3 py-2 text-sm {{ $view === $key ? 'bg-indigo-600 text-white' : 'hover:bg-gray-50 dark:hover:bg-gray-800' }}">{{ $label }}</button>
                    @endforeach
                </div>
                <button wire:click="prepareManual" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">+ New Appointment</button>
            </div>
        </div>

        {{-- Calendar Body --}}
        @if ($view === 'month')
            @php
                $start = \Carbon\Carbon::parse($currentDate)->startOfMonth();
                $end = $start->copy()->endOfMonth();
                $gridStart = $start->copy()->startOfWeek();
                $days = collect();
                for ($d = $gridStart->copy(); $d->lte($end); $d->addDay()) {
                    $days->push($d->copy());
                }
                $apptsByDay = $appointments->groupBy(fn ($a) => $a->starts_at->toDateString());
            @endphp
            <div class="grid grid-cols-7 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 py-2 border-b border-gray-200 dark:border-gray-800">
                @foreach (['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $d) <div>{{ $d }}</div> @endforeach
            </div>
            <div class="grid grid-cols-7">
                @foreach ($days as $day)
                    <div class="min-h-[100px] border border-gray-100 dark:border-gray-800 p-1 {{ $day->month !== $start->month ? 'bg-gray-50 dark:bg-gray-900/50' : '' }}">
                        <div class="text-xs font-medium {{ $day->toDateString() === now()->toDateString() ? 'bg-indigo-600 text-white rounded-full w-6 h-6 flex items-center justify-center' : 'text-gray-600 dark:text-gray-300' }}">{{ $day->day }}</div>
                        @foreach (($apptsByDay[$day->toDateString()] ?? []) as $appt)
                            <button wire:click="viewAppointment({{ $appt->id }})" class="mt-1 w-full text-left text-[10px] px-1.5 py-0.5 rounded text-white truncate" style="background-color: {{ $appt->service?->color ?? '#6366f1' }}">
                                {{ $appt->starts_at->format('H:i') }} {{ $appt->customer?->name }}
                            </button>
                        @endforeach
                    </div>
                @endforeach
            </div>
        @elseif ($view === 'day')
            <div class="divide-y divide-gray-100 dark:divide-gray-800">
                @php $apptsByTime = $appointments->keyBy(fn ($a) => $a->starts_at->format('H:i')); @endphp
                @for ($h = 8; $h <= 20; $h++)
                    @foreach ([0, 30] as $min)
                        @php $time = sprintf('%02d:%02d', $h, $min); $appt = $apptsByTime[$time] ?? null; @endphp
                        <div class="flex min-h-[60px]">
                            <div class="w-16 text-xs text-gray-400 py-2 pr-2 text-right border-r border-gray-100 dark:border-gray-800">{{ $time }}</div>
                            <div class="flex-1 p-1">
                                @if ($appt)
                                    <button wire:click="viewAppointment({{ $appt->id }})" class="w-full text-left p-2 rounded text-white text-xs" style="background-color: {{ $appt->service?->color ?? '#6366f1' }}">
                                        <span class="font-semibold">{{ $appt->customer?->name }}</span><br>
                                        {{ $appt->service?->name }} ({{ ucfirst($appt->status) }})
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @endfor
            </div>
        @elseif ($view === 'week')
            @php
                $weekStart = \Carbon\Carbon::parse($currentDate)->startOfWeek();
                $apptsByDay = $appointments->groupBy(fn ($a) => $a->starts_at->toDateString());
            @endphp
            <div class="grid grid-cols-7">
                @for ($i = 0; $i < 7; $i++)
                    @php $day = $weekStart->copy()->addDays($i); @endphp
                    <div class="min-h-[200px] border border-gray-100 dark:border-gray-800 p-1">
                        <div class="text-center text-xs font-semibold {{ $day->toDateString() === now()->toDateString() ? 'text-indigo-600' : 'text-gray-500' }}">{{ $day->format('D d') }}</div>
                        @foreach (($apptsByDay[$day->toDateString()] ?? []) as $appt)
                            <button wire:click="viewAppointment({{ $appt->id }})" class="mt-1 w-full text-left text-[10px] px-1.5 py-0.5 rounded text-white truncate" style="background-color: {{ $appt->service?->color ?? '#6366f1' }}">
                                {{ $appt->starts_at->format('H:i') }} {{ $appt->customer?->name }}
                            </button>
                        @endforeach
                    </div>
                @endfor
            </div>
        @else {{-- agenda --}}
            <div class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($appointments as $appt)
                    <button wire:click="viewAppointment({{ $appt->id }})" class="w-full flex items-center gap-4 p-3 hover:bg-gray-50 dark:hover:bg-gray-800 text-left">
                        <span class="w-16 text-sm font-semibold text-gray-700 dark:text-gray-300">{{ $appt->starts_at->format('H:i') }}</span>
                        <span class="w-24 text-xs text-gray-500">{{ $appt->starts_at->format('M d, Y') }}</span>
                        <span class="w-32 text-sm font-medium text-gray-900 dark:text-gray-100">{{ $appt->customer?->name }}</span>
                        <span class="text-sm text-gray-500">{{ $appt->service?->name }}</span>
                        <span class="ml-auto text-xs font-medium px-2 py-0.5 rounded-full {{ $appt->status === 'confirmed' ? 'bg-green-100 text-green-800' : ($appt->status === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-gray-100 text-gray-700') }}">{{ ucfirst($appt->status) }}</span>
                    </button>
                @empty
                    <div class="p-12 text-center text-sm text-gray-500">No upcoming appointments.</div>
                @endforelse
            </div>
        @endif
    </div>

    {{-- Appointment Detail Modal --}}
    @if ($viewing)
        <div class="fixed inset-0 z-[200] flex items-center justify-center bg-black/60 p-4">
            <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-800 w-full max-w-md overflow-hidden">
                <div class="p-4 border-b border-gray-200 dark:border-gray-800 flex items-center justify-between">
                    <h3 class="font-semibold text-gray-900 dark:text-gray-100">{{ $viewing->reference_number }}</h3>
                    <button wire:click="closeAppointment" class="text-gray-400 hover:text-gray-600">&times;</button>
                </div>
                <div class="p-5 space-y-3 text-sm">
                    <div class="flex justify-between"><span class="text-gray-500">Customer</span><span class="font-medium">{{ $viewing->customer?->name }}</span></div>
                    @if ($viewing->customer?->phone) <div class="flex justify-between"><span class="text-gray-500">Phone</span><span>{{ $viewing->customer->phone }}</span></div> @endif
                    @if ($viewing->customer?->email) <div class="flex justify-between"><span class="text-gray-500">Email</span><span>{{ $viewing->customer->email }}</span></div> @endif
                    <div class="flex justify-between"><span class="text-gray-500">Service</span><span>{{ $viewing->service?->name }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Date</span><span>{{ $viewing->starts_at->format('M d, Y') }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Time</span><span>{{ $viewing->starts_at->format('g:i A') }} - {{ $viewing->ends_at->format('g:i A') }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-500">Status</span>
                        <select wire:change="updateStatus({{ $viewing->id }}, $event.target.value)" class="text-xs border border-gray-300 dark:border-gray-600 rounded px-2 py-1">
                            @foreach (\App\Models\Appointment::STATUSES as $key => $label)
                                <option value="{{ $key }}" {{ $viewing->status === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if ($viewing->notes) <div class="flex justify-between"><span class="text-gray-500">Notes</span><span>{{ $viewing->notes }}</span></div> @endif
                    @if ($viewing->google_event_id) <div class="flex justify-between"><span class="text-gray-500">Google Event</span><span class="text-xs text-gray-400 truncate">{{ $viewing->google_event_id }}</span></div> @endif
                    <div class="flex justify-between"><span class="text-gray-500">Created</span><span class="text-xs text-gray-400">{{ $viewing->created_at->format('M d, Y H:i') }}</span></div>
                </div>
                <div class="p-4 border-t border-gray-200 dark:border-gray-800 flex gap-2">
                    <button wire:click="deleteAppointment({{ $viewing->id }})" class="px-3 py-2 bg-red-600 text-white text-xs rounded-lg hover:bg-red-700" onclick="return confirm('Delete this appointment?')">Delete</button>
                    <button wire:click="closeAppointment" class="px-3 py-2 bg-gray-100 dark:bg-gray-800 text-xs rounded-lg">Close</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Manual Creation Modal --}}
    @if ($manualForm)
        <div class="fixed inset-0 z-[200] flex items-center justify-center bg-black/60 p-4">
            <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-2xl border border-gray-200 dark:border-gray-800 w-full max-w-md p-6">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">New Appointment</h3>
                <div class="space-y-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Customer Name *</label>
                        <input type="text" wire:model="manualForm.customer_name" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        @error('manualForm.customer_name') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Phone</label><input type="text" wire:model="manualForm.phone" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email</label><input type="email" wire:model="manualForm.email" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Service *</label>
                        <select wire:model="manualForm.service_id" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            <option value="">Select...</option>
                            @foreach ($services as $svc)
                                <option value="{{ $svc->id }}">{{ $svc->name }} ({{ $svc->duration }} min)</option>
                            @endforeach
                        </select>
                        @error('manualForm.service_id') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Date *</label><input type="date" wire:model="manualForm.date" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                        <div><label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Time *</label><input type="time" wire:model="manualForm.time" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></div>
                    </div>
                    @error('manualForm.time') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Status</label>
                        <select wire:model="manualForm.status" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            @foreach (\App\Models\Appointment::STATUSES as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Notes</label>
                        <textarea wire:model="manualForm.notes" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                    </div>
                </div>
                <div class="flex gap-3 mt-4">
                    <button wire:click="createManual" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Create</button>
                    <button wire:click="$set('manualForm', [])" class="px-4 py-2 bg-gray-100 dark:bg-gray-800 text-sm rounded-lg">Cancel</button>
                </div>
            </div>
        </div>
    @endif
</div>
