<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="mb-4">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search categories..." class="w-full sm:w-72 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
    </div>

    <div class="space-y-4">
        @forelse ($categories as $cat)
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 overflow-hidden">
                <div class="flex items-center justify-between p-4 border-b border-gray-200 dark:border-gray-800">
                    <div class="flex items-center gap-3">
                        @if ($cat->image)
                            <img src="{{ Storage::url($cat->image) }}" class="w-12 h-12 object-cover rounded-lg border">
                        @endif
                        <div>
                            <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ $cat->name }} <span class="text-xs text-gray-400 font-normal">({{ $cat->services->count() }} services)</span></h3>
                            @if ($cat->description)
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $cat->description }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button wire:click="prepareAddService({{ $cat->id }})" class="px-3 py-1.5 bg-indigo-600 text-white text-xs rounded-lg hover:bg-indigo-700">+ Add Service</button>
                        <a href="{{ route('services.categories.edit', $cat->id) }}" wire:navigate class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 text-xs rounded-lg hover:bg-gray-50">Edit</a>
                        <button wire:click="deleteCategory({{ $cat->id }})" class="px-3 py-1.5 border border-red-300 dark:border-red-700 text-red-600 text-xs rounded-lg hover:bg-red-50" onclick="return confirm('Delete this category and all its services?')">Delete</button>
                        <button wire:click="toggleExpand({{ $cat->id }})" class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 text-xs rounded-lg hover:bg-gray-50">{{ $expandedCategory === $cat->id ? 'Hide' : 'Show' }} Services</button>
                    </div>
                </div>

                @if ($expandedCategory === $cat->id)
                    <div class="p-4 space-y-3">
                        {{-- Add Service Form --}}
                        @if (($serviceForm['category_id'] ?? null) === $cat->id)
                            <div class="border border-indigo-200 dark:border-indigo-800 bg-indigo-50/50 dark:bg-indigo-900/10 rounded-lg p-4 space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">New Service in "{{ $cat->name }}"</span>
                                    <button wire:click="$set('serviceForm', [])" class="text-red-600 hover:text-red-800 text-sm">Cancel</button>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs text-gray-500 mb-1">Service Name *</label>
                                        <input type="text" wire:model="serviceForm.name" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                        @error('serviceForm.name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs text-gray-500 mb-1">Service Fee ($)</label>
                                        <input type="number" step="0.01" wire:model="serviceForm.fee" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Service Image</label>
                                    <div class="flex items-start gap-3">
                                        @if ($serviceForm['image'] ?? null)
                                            <div class="relative">
                                                <img src="{{ Storage::url($serviceForm['image']) }}" class="w-16 h-12 object-cover rounded border">
                                                <button type="button" wire:click="$set('serviceForm.image', null)" class="absolute -top-2 -right-2 w-5 h-5 bg-red-500 text-white rounded-full text-xs">&times;</button>
                                            </div>
                                        @endif
                                        <button type="button" wire:click="openServiceImagePicker" class="px-3 py-1.5 border border-gray-300 dark:border-gray-600 rounded text-sm hover:bg-gray-50">From Library</button>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-500 mb-1">Description</label>
                                    <textarea wire:model="serviceForm.description" rows="2" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
                                </div>
                                <button wire:click="addService" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">Add Service</button>
                            </div>
                        @endif

                        {{-- Services List --}}
                        @forelse ($cat->services as $service)
                            <div class="flex items-center justify-between border border-gray-200 dark:border-gray-700 rounded-lg p-3">
                                <div class="flex items-center gap-3">
                                    @if ($service->image)
                                        <img src="{{ Storage::url($service->image) }}" class="w-10 h-10 object-cover rounded border">
                                    @endif
                                    <div>
                                        <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $service->name }}</p>
                                        @if ($service->description)
                                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $service->description }}</p>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="text-sm font-semibold text-indigo-600 dark:text-indigo-400">${{ number_format($service->fee, 2) }}</span>
                                    <a href="{{ route('appointments.services.add', ['from' => $service->id]) }}" wire:navigate class="px-3 py-1.5 bg-emerald-600 text-white text-xs rounded-lg hover:bg-emerald-700 whitespace-nowrap">+ Add to Appointment Services</a>
                                    <button wire:click="deleteService({{ $service->id }})" class="text-red-600 hover:text-red-800 text-sm">Delete</button>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-4">No services in this category yet.</p>
                        @endforelse
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 p-12 text-center">
                <p class="text-sm text-gray-500 dark:text-gray-400">No service categories found.</p>
                <a href="{{ route('services.categories.create') }}" wire:navigate class="mt-3 inline-block text-sm font-medium text-indigo-600 dark:text-indigo-400 hover:text-indigo-800">+ Add Service Category</a>
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $categories->links(data: ['scrollTo' => false]) }}</div>

    @if ($pickerTarget)
        @include('components.image-picker-modal', ['pickerImages' => $pickerImages, 'refName' => 'svcPickerInput'])
    @endif
</div>
