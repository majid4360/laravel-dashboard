<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    {{-- Page description --}}
    <div class="mb-6">
        <h1 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Email Templates</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Reusable email layouts that speed up campaign creation and keep your branding consistent.
            Search and filter by category, then edit or duplicate any template. Templates marked
            <span class="text-green-600">Active</span> are available while building a campaign.
        </p>
    </div>

    <div class="flex items-center justify-between gap-4 mb-4 flex-wrap">
        <div class="flex items-center gap-2">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search templates..."
                class="rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm w-64">
            <select wire:model.live="category" class="rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 px-3 py-2 text-sm">
                <option value="">All categories</option>
                @foreach ($categories as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <a href="{{ route('newsletter.templates.create') }}" class="px-3 py-1.5 text-xs bg-indigo-600 text-white rounded-lg hover:bg-indigo-700">New Template</a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
        @forelse ($templates as $t)
            <div wire:key="template-{{ $t->id }}" class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-5">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ $categories[$t->category] ?? $t->category }}</span>
                    <span class="text-xs {{ $t->is_active ? 'text-green-600' : 'text-gray-400' }}">{{ $t->is_active ? 'Active' : 'Inactive' }}</span>
                </div>
                <p class="font-medium text-gray-900 dark:text-gray-100">{{ $t->name }}</p>
                <p class="text-xs text-gray-500 mt-1">{{ $t->subject }}</p>
                <div class="flex items-center gap-2 mt-3">
                    <a href="{{ route('newsletter.templates.edit', $t->id) }}" class="text-xs text-indigo-600 hover:text-indigo-800">Edit</a>
                    <button wire:click="delete({{ $t->id }})" wire:confirm="Delete this template?" class="text-xs text-red-600 hover:text-red-800">Delete</button>
                </div>
            </div>
        @empty
            <p class="text-sm text-gray-500 col-span-full text-center py-8">No templates found.</p>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $templates->links() }}
    </div>
</div>