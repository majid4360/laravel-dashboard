<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <form wire:submit="save" class="max-w-lg bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-5 mb-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Category Name *</label>
            <input type="text" wire:model="name" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
            @error('name') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description (optional)</label>
            <textarea wire:model="description" rows="3" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200"></textarea>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Image (optional)</label>
            <div class="flex flex-wrap items-start gap-4">
                @if ($image)
                    <div class="relative">
                        <img src="{{ Storage::url($image) }}" class="w-24 h-16 object-cover rounded border">
                        <button type="button" wire:click="$set('image', null)" class="absolute -top-2 -right-2 w-5 h-5 bg-red-500 text-white rounded-full text-xs">&times;</button>
                    </div>
                @endif
                <label class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm cursor-pointer hover:bg-gray-50">Upload<input type="file" accept="image/*" wire:model="upload" class="hidden"></label>
                <button type="button" wire:click="$set('pickerTarget', 'category')" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-gray-50">From Library</button>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <input type="checkbox" wire:model="is_active" class="rounded border-gray-300 text-indigo-600">
            <label class="text-sm text-gray-700 dark:text-gray-300">Active</label>
        </div>
        <div class="flex gap-3 pt-2">
            <button type="submit" class="px-5 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 dark:bg-indigo-500">Save Category</button>
            <a href="{{ route('services') }}" wire:navigate class="px-5 py-2 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-sm rounded-lg hover:bg-gray-200 dark:hover:bg-gray-700">Back to Services</a>
        </div>
    </form>

    {{-- Services Section (edit mode only) --}}
    @if ($category)
        <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Services in "{{ $category->name }}" ({{ $services->count() }})</h3>
                <button wire:click="prepareAddService" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">+ Add Service</button>
            </div>

            {{-- Add/Edit Service Form --}}
            @if ($serviceForm)
                <div class="border border-indigo-200 dark:border-indigo-800 bg-indigo-50/50 dark:bg-indigo-900/10 rounded-lg p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $editingServiceId ? 'Edit Service' : 'New Service' }}</span>
                        <button wire:click="cancelServiceForm" class="text-red-600 hover:text-red-800 text-sm">Cancel</button>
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
                    <button wire:click="addService" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">{{ $editingServiceId ? 'Update Service' : 'Add Service' }}</button>
                </div>
            @endif

            {{-- Services List --}}
            @forelse ($services as $service)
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
                        <button wire:click="editService({{ $service->id }})" class="text-indigo-600 hover:text-indigo-800 text-sm">Edit</button>
                        <button wire:click="deleteService({{ $service->id }})" class="text-red-600 hover:text-red-800 text-sm">Delete</button>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500 dark:text-gray-400 text-center py-4 border border-dashed border-gray-300 dark:border-gray-600 rounded-lg">No services yet. Click "+ Add Service" to add one.</p>
            @endforelse
        </div>
    @endif

    @if ($pickerTarget)
        @include('components.image-picker-modal', ['pickerImages' => $pickerImages, 'refName' => 'catPickerInput'])
    @endif
</div>
