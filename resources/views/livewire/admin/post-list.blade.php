<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 mb-4">
        <div class="relative w-full sm:w-72">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search posts..." class="w-full pl-9 pr-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
        </div>

        @if (count($selected))
            <div class="flex items-center gap-2 text-sm">
                <span class="text-gray-500 dark:text-gray-400">{{ count($selected) }} selected</span>
                <button wire:click="bulkPublish" class="px-3 py-1.5 bg-green-600 text-white rounded-lg hover:bg-green-700">Publish</button>
                <button wire:click="bulkDraft" class="px-3 py-1.5 bg-gray-500 text-white rounded-lg hover:bg-gray-600">Draft</button>
                <button wire:click="bulkDelete" class="px-3 py-1.5 bg-red-600 text-white rounded-lg hover:bg-red-700">Delete</button>
            </div>
        @endif
    </div>

    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                    <th class="px-4 py-3 w-10">
                        <input type="checkbox" wire:model.live="selectAll" class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
                    </th>
                    <th class="px-6 py-3">Title</th>
                    <th class="px-6 py-3">Status</th>
                    <th class="px-6 py-3">Author</th>
                    <th class="px-6 py-3">Date</th>
                    <th class="px-6 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                @forelse ($posts as $post)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors {{ in_array($post->id, $selected) ? 'bg-indigo-50 dark:bg-indigo-900/10' : '' }}">
                        <td class="px-4 py-4">
                            <input type="checkbox" wire:model.live="selected" value="{{ $post->id }}" class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                @php $thumb = $post->getMeta('_featured_image_url'); @endphp
                                @if ($thumb)
                                    @php $thumbUrl = str_starts_with($thumb, '/') ? $thumb : Storage::url($thumb); @endphp
                                    <img src="{{ $thumbUrl }}" class="w-10 h-10 rounded object-cover flex-shrink-0">
                                @else
                                    <div class="w-10 h-10 bg-gray-100 dark:bg-gray-800 rounded flex items-center justify-center flex-shrink-0">
                                        <svg class="w-5 h-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" /></svg>
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <a href="{{ route('posts.edit', $post->id) }}" wire:navigate class="text-sm font-medium text-gray-900 dark:text-gray-100 hover:text-indigo-600 dark:hover:text-indigo-400 truncate block">{{ $post->title }}</a>
                                    @php $seo = $post->getMeta('_seo_title'); @endphp
                                    @if ($seo)
                                        <p class="text-xs text-gray-400 dark:text-gray-500 truncate">{{ $seo }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $post->status === 'published' ? 'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300' : 'bg-gray-100 dark:bg-gray-800 text-gray-800 dark:text-gray-300' }}">
                                {{ ucfirst($post->status) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">{{ $post->user?->name ?? '—' }}</td>
                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">{{ $post->published_at?->format('M d, Y') ?? $post->created_at->format('M d, Y') }}</td>
                        <td class="px-6 py-4 text-right text-sm font-medium space-x-2 whitespace-nowrap">
                            @if ($confirmDelete === $post->id)
                                <span class="text-xs text-gray-500">Delete?</span>
                                <button wire:click="delete({{ $post->id }})" class="text-red-600 hover:text-red-800">Yes</button>
                                <button wire:click="cancelDelete" class="text-gray-600 hover:text-gray-800">No</button>
                            @else
                                <a href="{{ route('posts.edit', $post->id) }}" wire:navigate class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900">Edit</a>
                                <button wire:click="confirmDeletePost({{ $post->id }})" class="text-red-600 hover:text-red-800">Delete</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-6 py-12 text-center text-sm text-gray-500 dark:text-gray-400">No posts found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $posts->links(data: ['scrollTo' => false]) }}</div>
</div>
