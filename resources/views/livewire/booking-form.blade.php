<div>
    @if ($bookedAppointment)
        <div class="max-w-xl mx-auto bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-8 text-center">
            <div class="mx-auto w-16 h-16 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center mb-4">
                <svg class="w-8 h-8 text-green-600 dark:text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
            </div>
            <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100 mb-1">Appointment successfully booked</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-6">We look forward to seeing you!</p>
            <div class="space-y-2 text-sm text-left max-w-xs mx-auto">
                <div class="flex justify-between py-1.5 border-b border-gray-100 dark:border-gray-800"><span class="text-gray-500">Service</span><span class="font-medium">{{ $bookedAppointment['service'] }}</span></div>
                <div class="flex justify-between py-1.5 border-b border-gray-100 dark:border-gray-800"><span class="text-gray-500">Date</span><span class="font-medium">{{ $bookedAppointment['date'] }}</span></div>
                <div class="flex justify-between py-1.5 border-b border-gray-100 dark:border-gray-800"><span class="text-gray-500">Time</span><span class="font-medium">{{ $bookedAppointment['time'] }}</span></div>
                <div class="flex justify-between py-1.5"><span class="text-gray-500">Reference</span><span class="font-medium text-indigo-600">{{ $bookedAppointment['reference'] }}</span></div>
            </div>
        </div>
    @else
        <div class="max-w-3xl mx-auto">
            <div class="mb-8 text-center">
                <h1 class="text-3xl font-bold text-gray-900 dark:text-gray-100">Book an Appointment</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Choose your service, pick a date and time.</p>
            </div>

            <form wire:submit="submit" class="space-y-6">
                {{-- Service --}}
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Select a Service</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach ($services as $service)
                            <button type="button" wire:click="$set('service_id', {{ $service->id }})"
                                class="p-4 border-2 rounded-lg text-left transition-colors {{ $service_id === $service->id ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/20' : 'border-gray-200 dark:border-gray-700 hover:border-indigo-300' }}">
                                <div class="flex items-center justify-between">
                                    <span class="font-medium text-gray-900 dark:text-gray-100">{{ $service->name }}</span>
                                    @if ($service->price !== null)
                                        <span class="text-sm font-semibold text-indigo-600">{{ $service->price > 0 ? \App\Models\AppointmentSetting::getValue('currency', '$') . number_format($service->price, 2) : 'Free' }}</span>
                                    @endif
                                </div>
                                @if ($service->description)
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $service->description }}</p>
                                @endif
                                <p class="text-xs text-gray-400 mt-2">{{ $service->duration }} minutes</p>
                            </button>
                        @endforeach
                    </div>
                    @error('service_id') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Date --}}
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Select a Date</label>
                    <div class="grid grid-cols-7 gap-1.5 text-center text-xs text-gray-400 mb-1">
                        @foreach (['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $d) <span>{{ $d }}</span> @endforeach
                    </div>
                    <div class="grid grid-cols-7 gap-1.5">
                        @foreach ($calendarDays as $day)
                            @php
                                $selected = $date === $day['date'];
                                $btnClasses = 'p-2 rounded-lg text-sm transition-colors ';
                                if ($selected) {
                                    $btnClasses .= 'bg-indigo-600 text-white';
                                } elseif ($day['available']) {
                                    $btnClasses .= 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100 cursor-pointer';
                                } else {
                                    $btnClasses .= 'bg-gray-100 text-gray-400 dark:bg-gray-800 dark:text-gray-600 cursor-not-allowed';
                                }
                            @endphp
                            <button type="button" wire:click="{{ $day['available'] ? '$set(\'date\', \'' . $day['date'] . '\')' : '' }}"
                                class="{{ $btnClasses }}" {{ !$day['available'] ? 'disabled' : '' }}>
                                {{ $day['day_num'] }}
                                <span class="block text-[9px] font-normal {{ $selected ? 'text-indigo-200' : 'text-gray-400' }}">
                                    @if ($day['reason'] === 'past') Past
                                    @elseif ($day['reason'] === 'holiday') Holiday
                                    @elseif ($day['reason'] === 'closed') Closed
                                    @elseif ($day['booked']) Full
                                    @elseif ($day['available']) Open
                                    @endif
                                </span>
                            </button>
                        @endforeach
                    </div>
                    @error('date') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Time --}}
                @if ($date && $service_id)
                    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Select a Time</label>
                        @if (count($availableSlots))
                            <div class="grid grid-cols-3 sm:grid-cols-4 gap-2">
                                @foreach ($availableSlots as $slot)
                                    <button type="button" wire:click="$set('time', '{{ $slot }}')"
                                        class="px-3 py-2 text-sm rounded-lg border transition-colors {{ $time === $slot ? 'bg-indigo-600 text-white border-indigo-600' : 'border-gray-300 dark:border-gray-600 hover:border-indigo-400' }}">
                                        {{ \Carbon\Carbon::parse($slot)->format(\App\Models\AppointmentSetting::getValue('time_format') === 'g:i A' ? 'g:i A' : 'H:i') }}
                                    </button>
                                @endforeach
                            </div>
                        @else
                            <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-4">No available time slots for this day.</p>
                        @endif
                        @error('time') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                @endif

                {{-- Contact Info --}}
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Your Information</label>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Full Name *</label>
                        <input type="text" wire:model="name" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Phone <span class="text-xs text-gray-400">(or email)</span></label>
                            <input type="text" wire:model="phone" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            @error('phone') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email <span class="text-xs text-gray-400">(or phone)</span></label>
                            <input type="email" wire:model="email" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            @error('email') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Notes <span class="text-xs text-gray-400">(optional)</span></label>
                        <textarea wire:model="notes" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                    </div>
                </div>

                <button type="submit" class="w-full py-3 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 dark:bg-indigo-500">Book Appointment</button>
            </form>
        </div>
    @endif
</div>
