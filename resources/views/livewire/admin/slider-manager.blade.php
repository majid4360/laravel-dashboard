<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 mb-4">
        <div class="relative w-full sm:w-72">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search sliders..." class="w-full pl-9 pr-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
        </div>
        @if (!$editing)
            <button wire:click="createNew" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 dark:bg-indigo-500">+ Add Slider</button>
        @endif
    </div>

    @if ($editing)
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 mb-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">{{ $editing->exists ? 'Edit Slider' : 'New Slider' }}</h3>
            <form wire:submit="save" class="space-y-4 max-w-lg">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Slider Name *</label>
                    <input type="text" wire:model="name" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label>
                    <textarea wire:model="description" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" placeholder="Optional description..."></textarea>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Status</label>
                        <select wire:model="status" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="flex flex-col gap-2 pt-6">
                        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                            <input type="checkbox" wire:model="show_on_desktop" class="rounded border-gray-300 dark:border-gray-600 text-indigo-600">
                            Show on Desktop
                        </label>
                        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                            <input type="checkbox" wire:model="show_on_mobile" class="rounded border-gray-300 dark:border-gray-600 text-indigo-600">
                            Show on Mobile
                        </label>
                    </div>
                </div>
                <div class="flex gap-3">
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">{{ $editing->exists ? 'Save' : 'Create' }}</button>
                    <button type="button" wire:click="cancel" class="px-4 py-2 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-sm rounded-lg hover:bg-gray-200 dark:hover:bg-gray-700">Cancel</button>
                </div>
            </form>
        </div>
    @endif

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <table class="w-full">
            <thead>
                <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                    <th class="px-6 py-3">Name</th>
                    <th class="px-6 py-3">Slides</th>
                    <th class="px-6 py-3">Status</th>
                    <th class="px-6 py-3">Desktop</th>
                    <th class="px-6 py-3">Mobile</th>
                    <th class="px-6 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($sliders as $slider)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <td class="px-6 py-4 text-sm font-medium text-gray-900 dark:text-gray-100">{{ $slider->name }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">{{ $slider->slides_count }}</td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $slider->status === 'active' ? 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300' : 'bg-gray-100 dark:bg-gray-800 text-gray-800 dark:text-gray-300' }}">{{ ucfirst($slider->status) }}</span>
                        </td>
                        <td class="px-6 py-4 text-sm">{!! $slider->show_on_desktop ? '<span class="text-green-600">&#10003;</span>' : '<span class="text-red-400">&#10007;</span>' !!}</td>
                        <td class="px-6 py-4 text-sm">{!! $slider->show_on_mobile ? '<span class="text-green-600">&#10003;</span>' : '<span class="text-red-400">&#10007;</span>' !!}</td>
                        <td class="px-6 py-4 text-right text-sm font-medium space-x-2">
                            <a href="{{ route('slides', $slider->id) }}" wire:navigate class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900">Manage Slides</a>
                            <button wire:click="edit({{ $slider->id }})" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900">Edit</button>
                            <button wire:click="delete({{ $slider->id }})" class="text-red-600 hover:text-red-800" onclick="return confirm('Delete this slider and all its slides?')">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-12 text-center text-sm text-gray-500">No sliders found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $sliders->links(data: ['scrollTo' => false]) }}</div>
</div>
