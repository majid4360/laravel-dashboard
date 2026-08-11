<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    {{-- Page description --}}
    <div class="mb-6">
        <h1 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Email Automations</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Set up triggered emails that fire automatically when a subscriber does something —
            like joining, leaving items in their cart, or checking out. Define the trigger,
            choose a template, and set the delay before the email is sent.
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Automation form --}}
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-4">
                {{ $editingAutomation ? 'Edit Automation' : 'New Automation' }}
            </h2>
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Name</label>
                    <input type="text" wire:model="name" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="e.g. Welcome Series">
                    <p class="text-xs text-gray-500 mt-1">Internal name to identify this automation. Not shown to subscribers.</p>
                    @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Trigger</label>
                    <select wire:model="trigger" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm">
                        @foreach ($triggers as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-gray-500 mt-1">The event that starts this automation, e.g. “Subscribed to newsletter”.</p>
                    @error('trigger') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Subject</label>
                    <input type="text" wire:model="subject" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="Automation email subject">
                    <p class="text-xs text-gray-500 mt-1">The subject line of the automated email.</p>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Template</label>
                    <select wire:model="templateId" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm">
                        <option value="">No template</option>
                        @foreach ($templates as $tpl)
                            <option value="{{ $tpl->id }}">{{ $tpl->name }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Which reusable layout to use for this automated email.</p>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1">Delay (hours)</label>
                    <input type="number" wire:model="settings.delay_hours" min="0" class="w-full rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm" placeholder="e.g. 24">
                    <p class="text-xs text-gray-500 mt-1">How long to wait after the trigger before sending. 0 sends immediately.</p>
                </div>
                <label class="flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300">
                    <input type="checkbox" wire:model="isActive" class="rounded"> Active
                </label>
                <p class="text-xs text-gray-500">Only active automations fire. Turn off to pause without deleting.</p>
                <div class="flex items-center gap-2 pt-1">
                    <button wire:click="save" class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">Save Automation</button>
                    @if ($editingAutomation)
                        <button wire:click="resetForm" class="px-3 py-2 text-sm text-gray-600 dark:text-gray-300 hover:text-gray-900">Cancel</button>
                    @endif
                </div>
            </div>
        </div>

        {{-- Automations list --}}
        <div class="lg:col-span-2 space-y-3">
            <p class="text-xs text-gray-500 mb-1">
                Existing automations — use Activate/Deactivate to toggle, Edit to change settings, Delete to remove entirely.
            </p>
            @forelse ($automations as $auto)
                <div wire:key="auto-{{ $auto->id }}" class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <p class="font-medium text-gray-900 dark:text-gray-100">{{ $auto->name }}</p>
                                <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $auto->is_active ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300' : 'bg-gray-100 text-gray-500' }}">
                                    {{ $auto->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">
                                {{ $triggers[$auto->trigger] ?? $auto->trigger }}
                                @if ($auto->template) · Template: {{ $auto->template->name }} @endif
                                @if (!empty($auto->settings['delay_hours'])) · {{ $auto->settings['delay_hours'] }}h delay @endif
                                · {{ number_format($auto->triggered_count) }} triggered
                            </p>
                        </div>
                        <div class="flex items-center gap-2 flex-shrink-0">
                            <button wire:click="toggle({{ $auto->id }})" class="text-xs text-indigo-600 hover:text-indigo-800">{{ $auto->is_active ? 'Deactivate' : 'Activate' }}</button>
                            <button wire:click="edit({{ $auto->id }})" class="text-xs text-gray-600 dark:text-gray-300 hover:text-gray-900">Edit</button>
                            <button wire:click="delete({{ $auto->id }})" wire:confirm="Delete this automation?" class="text-xs text-red-600 hover:text-red-800">Delete</button>
                        </div>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500 text-center py-8">No automations yet. Create one to start.</p>
            @endforelse
        </div>
    </div>
</div>