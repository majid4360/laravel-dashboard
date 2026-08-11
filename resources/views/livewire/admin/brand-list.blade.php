<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="mb-4">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search brands..." class="w-full sm:w-72 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
    </div>

    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                    <th class="px-6 py-3">Brand</th>
                    <th class="px-6 py-3">Slug</th>
                    <th class="px-6 py-3">Parent</th>
                    <th class="px-6 py-3">Products</th>
                    <th class="px-6 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($brands as $brand)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                @if ($brand->logo)
                                    <img src="{{ Storage::url($brand->logo) }}" class="w-8 h-8 rounded object-cover">
                                @endif
                                <span class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $brand->name }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">{{ $brand->slug }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">{{ $brand->parent?->name ?? '—' }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">{{ $brand->products_count ?? $brand->products()->count() }}</td>
                        <td class="px-6 py-4 text-right text-sm font-medium space-x-2">
                            @if ($confirmDelete === $brand->id)
                                <span class="text-xs text-gray-500">Delete?</span>
                                <button wire:click="delete({{ $brand->id }})" class="text-red-600 hover:text-red-800">Yes</button>
                                <button wire:click="cancelDelete" class="text-gray-600 hover:text-gray-800">No</button>
                            @else
                                <a href="{{ route('brands.edit', $brand->id) }}" wire:navigate class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900">Edit</a>
                                <button wire:click="confirmDeleteBrand({{ $brand->id }})" class="text-red-600 hover:text-red-800">Delete</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-6 py-12 text-center text-sm text-gray-500">No brands found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $brands->links(data: ['scrollTo' => false]) }}</div>
</div>
