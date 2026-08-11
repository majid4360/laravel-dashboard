<div>
    <button wire:click="toggleOpen" class="fixed bottom-6 right-6 z-50 w-12 h-12 rounded-full bg-indigo-600 text-white shadow-lg hover:bg-indigo-700 flex items-center justify-center text-lg" title="Customize dashboard">⚙</button>

    @if ($open)
        <div class="fixed inset-0 z-40" wire:click="toggleOpen"></div>
        <div class="fixed bottom-20 right-6 z-50 w-80 bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800 shadow-2xl p-4 max-h-[70vh] overflow-y-auto">
            <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-3">Customize Dashboard</h3>
            <div class="space-y-1">
                @foreach ($widgets as $widget)
                    @php $def = \App\Support\WidgetRegistry::get($widget['id']); @endphp
                    <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800">
                        <div class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                            <span>{{ $def['icon'] ?? '📦' }}</span>
                            <span>{{ $def['label'] ?? $widget['id'] }}</span>
                        </div>
                        <div class="flex items-center gap-1">
                            <button wire:click="moveUp('{{ $widget['id'] }}')" class="text-gray-400 hover:text-gray-600 text-xs px-1" title="Move up">↑</button>
                            <button wire:click="moveDown('{{ $widget['id'] }}')" class="text-gray-400 hover:text-gray-600 text-xs px-1" title="Move down">↓</button>
                            <button wire:click="toggleWidget('{{ $widget['id'] }}')" class="text-xs px-2 py-0.5 rounded {{ $widget['visible'] ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                                {{ $widget['visible'] ? '👁' : '✕' }}
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="flex gap-2 mt-3 pt-3 border-t border-gray-100 dark:border-gray-800">
                <button wire:click="resetWidgets" class="text-xs text-gray-500 hover:text-gray-700">Reset defaults</button>
            </div>
        </div>
    @endif
</div>
