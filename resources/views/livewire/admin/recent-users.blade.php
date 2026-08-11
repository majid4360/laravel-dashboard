<div>
    <div class="mb-4">
        <div class="relative">
            <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400 dark:text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Search users..."
                class="w-full pl-10 pr-4 py-2.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 bg-white dark:bg-gray-800 dark:text-gray-200 dark:placeholder-gray-400"
            >
        </div>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-800/50">
                        <th wire:click="sortBy('name')" class="px-6 py-3 cursor-pointer select-none hover:text-gray-700 dark:hover:text-gray-200 group">
                            <div class="flex items-center gap-1.5">
                                <span>Name</span>
                                <svg class="w-3 h-3 {{ $sortField === 'name' ? 'text-gray-700 dark:text-gray-200' : 'text-gray-300 dark:text-gray-600 group-hover:text-gray-500 dark:group-hover:text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    @if ($sortField === 'name' && $sortDirection === 'asc')
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                                    @elseif ($sortField === 'name' && $sortDirection === 'desc')
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    @else
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 19l7-7 7 7" class="opacity-40" />
                                    @endif
                                </svg>
                            </div>
                        </th>
                        <th wire:click="sortBy('email')" class="px-6 py-3 cursor-pointer select-none hover:text-gray-700 dark:hover:text-gray-200 group">
                            <div class="flex items-center gap-1.5">
                                <span>Email</span>
                                <svg class="w-3 h-3 {{ $sortField === 'email' ? 'text-gray-700 dark:text-gray-200' : 'text-gray-300 dark:text-gray-600 group-hover:text-gray-500 dark:group-hover:text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    @if ($sortField === 'email' && $sortDirection === 'asc')
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                                    @elseif ($sortField === 'email' && $sortDirection === 'desc')
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    @else
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 19l7-7 7 7" class="opacity-40" />
                                    @endif
                                </svg>
                            </div>
                        </th>
                        <th wire:click="sortBy('created_at')" class="px-6 py-3 cursor-pointer select-none hover:text-gray-700 dark:hover:text-gray-200 group">
                            <div class="flex items-center gap-1.5">
                                <span>Joined</span>
                                <svg class="w-3 h-3 {{ $sortField === 'created_at' ? 'text-gray-700 dark:text-gray-200' : 'text-gray-300 dark:text-gray-600 group-hover:text-gray-500 dark:group-hover:text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    @if ($sortField === 'created_at' && $sortDirection === 'asc')
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                                    @elseif ($sortField === 'created_at' && $sortDirection === 'desc')
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                    @else
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 19l7-7 7 7" class="opacity-40" />
                                    @endif
                                </svg>
                            </div>
                        </th>
                        <th class="px-6 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                    @forelse ($users as $user)
                        @if ($editingId === $user->id)
                            {{-- Inline edit row --}}
                            <tr class="bg-indigo-50/50 dark:bg-indigo-900/10">
                                <td class="px-6 py-4">
                                    <input type="text" wire:model="editName" class="w-full px-3 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200" placeholder="Name">
                                </td>
                                <td class="px-6 py-4">
                                    <input type="email" wire:model="editEmail" class="w-full px-3 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200" placeholder="Email">
                                </td>
                                <td class="px-6 py-4">
                                    <select wire:model="editRole" class="w-full px-3 py-1.5 text-sm border border-gray-300 dark:border-gray-600 rounded bg-white dark:bg-gray-800 dark:text-gray-200">
                                        @foreach ($roles as $role)
                                            <option value="{{ $role->id }}" {{ (string)$role->id === $editRole ? 'selected' : '' }}>{{ $role->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm space-x-2">
                                    <button wire:click="saveUser" class="text-green-600 hover:text-green-800">Save</button>
                                    <button wire:click="$set('editingId', null)" class="text-gray-500 hover:text-gray-700">Cancel</button>
                                </td>
                            </tr>
                        @else
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 bg-indigo-100 dark:bg-indigo-900/40 rounded-full flex items-center justify-center text-sm font-medium text-indigo-700 dark:text-indigo-300">
                                            {{ substr($user->name, 0, 2) }}
                                        </div>
                                        <span class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $user->name }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600 dark:text-gray-400">{{ $user->email }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">{{ $user->created_at->format('M d, Y') }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <button wire:click="editUser({{ $user->id }})" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300">Edit</button>
                                </td>
                            </tr>
                        @endif
                    @empty

                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-sm text-gray-500 dark:text-gray-400">No users found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-800">
            {{ $users->links(data: ['scrollTo' => false]) }}
        </div>
    </div>
</div>
