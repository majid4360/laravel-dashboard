<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <div class="mb-6">
        <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-3">Select Category</h2>
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="selectCategory(null)"
                    class="px-4 py-2 text-sm rounded-lg border transition-colors {{ $categoryId === null ? 'border-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700 dark:text-indigo-300 font-medium' : 'border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:border-indigo-300' }}">
                Global (All Products)
            </button>
            @foreach ($categories as $cat)
                <button type="button" wire:click="selectCategory({{ $cat->id }})"
                        class="px-4 py-2 text-sm rounded-lg border transition-colors {{ $categoryId === $cat->id ? 'border-indigo-400 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700 dark:text-indigo-300 font-medium' : 'border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:border-indigo-300' }}">
                    {{ $cat->name }}
                </button>
            @endforeach
        </div>
    </div>

    <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-semibold text-gray-800 dark:text-white/90">
                Rating Criteria
                <span class="text-gray-400 font-normal">({{ count($criteria) }})</span>
            </h2>
            <button type="button" wire:click="addCriterion" class="px-3 py-1.5 bg-indigo-600 text-white text-xs rounded-lg hover:bg-indigo-700">+ Add Criterion</button>
        </div>

        @if (count($criteria))
            <div class="space-y-2">
                @foreach ($criteria as $index => $c)
                    <div class="flex flex-wrap items-center gap-2 p-3 border border-gray-200 dark:border-gray-700 rounded-lg">
                        <div class="flex flex-col">
                            <button type="button" wire:click="moveCriterionUp({{ $index }})" class="text-gray-400 hover:text-gray-600 text-[10px] leading-none">&uarr;</button>
                            <button type="button" wire:click="moveCriterionDown({{ $index }})" class="text-gray-400 hover:text-gray-600 text-[10px] leading-none">&darr;</button>
                        </div>
                        <input type="text" wire:model="criteria.{{ $index }}.name" placeholder="Criterion name (e.g. Build Quality)"
                               class="flex-1 min-w-[180px] px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                        <select wire:model="criteria.{{ $index }}.scale" class="px-2 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            @foreach ($scales as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <select wire:model="criteria.{{ $index }}.type" class="px-2 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                            @foreach ($types as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <label class="inline-flex items-center gap-1.5 text-xs text-gray-600 dark:text-gray-400">
                            <input type="checkbox" wire:model="criteria.{{ $index }}.is_required" class="rounded border-gray-300 text-indigo-600"> Required
                        </label>
                        <label class="inline-flex items-center gap-1.5 text-xs text-gray-600 dark:text-gray-400">
                            <input type="checkbox" wire:model="criteria.{{ $index }}.status" value="active" true-value="active" false-value="disabled" class="rounded border-gray-300 text-indigo-600"> Active
                        </label>
                        <button type="button" wire:click="removeCriterion({{ $index }})" class="text-red-500 hover:text-red-700 text-sm px-1">&times;</button>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-gray-500 text-center py-8">No criteria defined. Click "+ Add Criterion" to start.</p>
        @endif

        @if (count($criteria))
            <div class="mt-4">
                <button type="button" wire:click="save" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Save Criteria</button>
            </div>
        @endif
    </div>

    <div class="mt-4 text-sm text-gray-500 dark:text-gray-400">
        <p>Criteria defined at the <strong>Global</strong> level apply to all products. Category criteria apply to products in that category. Products without a matching category fall back to global criteria.</p>
    </div>
</div>
