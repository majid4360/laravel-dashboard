<div>
    @if (!$subscriber)
        <div class="p-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg text-sm text-red-800 dark:text-red-300">
            Invalid or expired preferences link.
        </div>
    @else
        @if (session()->has('message'))
            <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
        @endif

        <div class="p-4 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Email Preferences</h3>
            <p class="text-sm text-gray-600 dark:text-gray-300 mt-1">
                Manage what {{ $subscriber->email }} receives.
            </p>
            <div class="space-y-2 mt-4">
                @foreach ($categories as $key => $label)
                    <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200">
                        <input type="checkbox" value="1" wire:model="prefs.{{ $key }}" class="rounded">
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            <button wire:click="save" class="mt-4 px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">
                Save Preferences
            </button>
        </div>
    @endif
</div>