<div wire:init="$refresh">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Task List</h2>
        <nav>
            <ol class="flex items-center gap-1.5">
                <li><a class="inline-flex items-center gap-1.5 text-sm text-gray-500 dark:text-gray-400" href="{{ route('dashboard') }}" wire:navigate>Home <svg class="stroke-current" width="17" height="16" viewBox="0 0 17 16"><path d="M6.0765 12.667L10.2432 8.50033L6.0765 4.33366" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/></svg></a></li>
                <li class="text-sm text-gray-800 dark:text-white/90">Task List</li>
            </ol>
        </nav>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex flex-col items-center px-4 py-5 xl:px-6 xl:py-6" x-data="{ selectedTaskGroup: 'All' }">
            <div class="flex flex-col w-full gap-5 sm:justify-between xl:flex-row xl:items-center">
                <div class="flex flex-wrap items-center gap-x-1 gap-y-2 rounded-lg bg-gray-100 p-0.5 dark:bg-gray-900">
                    <button @click="selectedTaskGroup = 'All'" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-md group" :class="selectedTaskGroup === 'All' ? 'text-gray-900 dark:text-white bg-white dark:bg-gray-800' : 'text-gray-500 dark:text-gray-400'">
                        All Tasks
                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium leading-normal" :class="selectedTaskGroup === 'All' ? 'text-brand-500 dark:text-brand-400 bg-brand-50 dark:bg-brand-500/15' : 'bg-white dark:bg-white/[0.03]'">{{ $todoTasks->count() + $inProgressTasks->count() + $completedTasks->count() }}</span>
                    </button>
                    <button @click="selectedTaskGroup = 'Todo'" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-md group" :class="selectedTaskGroup === 'Todo' ? 'text-gray-900 dark:text-white bg-white dark:bg-gray-800' : 'text-gray-500 dark:text-gray-400'">
                        To Do
                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium leading-normal" :class="selectedTaskGroup === 'Todo' ? 'text-brand-500 dark:text-brand-400 bg-brand-50 dark:bg-brand-500/15' : 'bg-white dark:bg-white/[0.03]'">{{ $todoTasks->count() }}</span>
                    </button>
                    <button @click="selectedTaskGroup = 'InProgress'" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-md group" :class="selectedTaskGroup === 'InProgress' ? 'text-gray-900 dark:text-white bg-white dark:bg-gray-800' : 'text-gray-500 dark:text-gray-400'">
                        In Progress
                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium leading-normal" :class="selectedTaskGroup === 'InProgress' ? 'text-brand-500 dark:text-brand-400 bg-brand-50 dark:bg-brand-500/15' : 'bg-white dark:bg-white/[0.03]'">{{ $inProgressTasks->count() }}</span>
                    </button>
                    <button @click="selectedTaskGroup = 'Completed'" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-md group" :class="selectedTaskGroup === 'Completed' ? 'text-gray-900 dark:text-white bg-white dark:bg-gray-800' : 'text-gray-500 dark:text-gray-400'">
                        Completed
                        <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium leading-normal" :class="selectedTaskGroup === 'Completed' ? 'text-brand-500 dark:text-brand-400 bg-brand-50 dark:bg-brand-500/15' : 'bg-white dark:bg-white/[0.03]'">{{ $completedTasks->count() }}</span>
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-3 xl:justify-end">
                    <button @click="$dispatch('open-task-modal')" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600">
                        <svg class="fill-current" width="20" height="20" viewBox="0 0 20 20"><path fill-rule="evenodd" clip-rule="evenodd" d="M9.2502 4.99951C9.2502 4.5853 9.58599 4.24951 10.0002 4.24951C10.4144 4.24951 10.7502 4.5853 10.7502 4.99951V9.24971H15.0006C15.4148 9.24971 15.7506 9.5855 15.7506 9.99971C15.7506 10.4139 15.4148 10.7497 15.0006 10.7497H10.7502V15.0001C10.7502 15.4143 10.4144 15.7501 10.0002 15.7501C9.58599 15.7501 9.2502 15.4143 9.2502 15.0001V10.7497H5C4.58579 10.7497 4.25 10.4139 4.25 9.99971C4.25 9.5855 4.58579 9.24971 5 9.24971H9.2502V4.99951Z"/></svg>
                        Add New Task
                    </button>
                </div>
            </div>
        </div>

        {{-- Kanban Board --}}
        <div class="p-4 space-y-8 border-t border-gray-200 dark:border-gray-800 xl:p-6" x-data="kanbanBoard()">
            @foreach ([
                ['status' => 'todo', 'title' => 'To Do', 'tasks' => $todoTasks, 'countClass' => 'bg-gray-100 text-gray-700 dark:bg-white/[0.03] dark:text-white/80'],
                ['status' => 'in_progress', 'title' => 'In Progress', 'tasks' => $inProgressTasks, 'countClass' => 'bg-yellow-50 text-yellow-700 dark:bg-yellow-500/15 dark:text-yellow-400'],
                ['status' => 'completed', 'title' => 'Completed', 'tasks' => $completedTasks, 'countClass' => 'bg-green-50 text-green-700 dark:bg-green-500/15 dark:text-green-500'],
            ] as $col)
                <div class="flex flex-col gap-4 swim-lane" x-show="selectedTaskGroup === 'All' || selectedTaskGroup === '{{ ucfirst($col['status']) === 'In_progress' ? 'InProgress' : ucfirst($col['status']) }}'">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="flex items-center gap-3 text-base font-medium text-gray-800 dark:text-white/90">
                            {{ $col['title'] }}
                            <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $col['countClass'] }}">{{ $col['tasks']->count() }}</span>
                        </h3>
                        <div x-data="{ openDropDown: false }" class="relative">
                            <button @click="openDropDown = !openDropDown" class="text-gray-700 dark:text-gray-400">
                                <svg class="fill-current" width="24" height="24" viewBox="0 0 24 24"><path fill-rule="evenodd" clip-rule="evenodd" d="M5.99902 10.2451C6.96552 10.2451 7.74902 11.0286 7.74902 11.9951V12.0051C7.74902 12.9716 6.96552 13.7551 5.99902 13.7551C5.03253 13.7551 4.24902 12.9716 4.24902 12.0051V11.9951C4.24902 11.0286 5.03253 10.2451 5.99902 10.2451ZM17.999 10.2451C18.9655 10.2451 19.749 11.0286 19.749 11.9951V12.0051C19.749 12.9716 18.9655 13.7551 17.999 13.7551C17.0325 13.7551 16.249 12.9716 16.249 12.0051V11.9951C16.249 11.0286 17.0325 10.2451 17.999 10.2451ZM13.749 11.9951C13.749 11.0286 12.9655 10.2451 11.999 10.2451C11.0325 10.2451 10.249 11.0286 10.249 11.9951V12.0051C10.249 12.9716 11.0325 13.7551 11.999 13.7551C12.9655 13.7551 13.749 12.9716 13.749 12.0051V11.9951Z"/></svg>
                            </button>
                            <div x-show="openDropDown" @click.outside="openDropDown = false" class="absolute right-0 top-full z-40 w-[140px] space-y-1 rounded-2xl border border-gray-200 bg-white p-2 shadow-md dark:border-gray-800 dark:bg-gray-900" style="display: none;">
                                <button class="flex w-full px-3 py-2 font-medium text-left text-gray-500 rounded-lg text-xs hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/5">Edit</button>
                                <button wire:click="deleteTask(0)" class="flex w-full px-3 py-2 font-medium text-left text-gray-500 rounded-lg text-xs hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-white/5">Clear All</button>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4 kanban-column min-h-[100px]" data-column="{{ $col['status'] }}" @drop="handleDrop($event, '{{ $col['status'] }}')" @dragover.prevent="handleDragOver($event)" @dragenter.prevent="">
                        @forelse ($col['tasks'] as $task)
                            <div draggable="true" data-task-id="{{ $task->id }}" data-status="{{ $col['status'] }}"
                                @dragstart="handleDragStart($event, {{ $task->id }}, '{{ $col['status'] }}')"
                                @dragend="handleDragEnd($event)"
                                @dragover.prevent="handleDragOverTask($event)"
                                class="p-5 bg-white border border-gray-200 cursor-move task rounded-xl shadow-sm dark:border-gray-800 dark:bg-white/5 hover:shadow-md transition-all">
                                <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
                                    <div class="flex items-start w-full gap-4">
                                        <span class="text-gray-400 cursor-grab active:cursor-grabbing mt-0.5">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                                        </span>
                                        <div class="w-full">
                                            <div class="flex items-start gap-3">
                                                <input type="checkbox" class="mt-1 rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500" @change="toggleTaskComplete({{ $task->id }})" {{ $col['status'] === 'completed' ? 'checked' : '' }}>
                                                <div>
                                                    <p class="text-base text-gray-800 dark:text-white/90 {{ $col['status'] === 'completed' ? 'line-through text-gray-400' : '' }}">{{ $task->title }}</p>
                                                    @if ($task->description)
                                                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1 line-clamp-2">{{ $task->description }}</p>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex flex-col-reverse items-start justify-end w-full gap-3 xl:flex-row xl:items-center xl:gap-4">
                                        @if ($task->tag)
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium
                                                @if ($task->tag_color === 'brand') bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-400
                                                @elseif ($task->tag_color === 'gray') bg-gray-100 text-gray-700 dark:bg-white/5 dark:text-white/80
                                                @elseif ($task->tag_color === 'success') bg-green-50 text-green-700 dark:bg-green-500/15 dark:text-green-500
                                                @elseif ($task->tag_color === 'orange') bg-orange-50 text-orange-600 dark:bg-orange-500/15 dark:text-orange-400
                                                @else bg-gray-100 text-gray-700 dark:bg-white/5 dark:text-white/80 @endif">{{ $task->tag }}</span>
                                        @endif
                                        <div class="flex items-center justify-between w-full gap-4 xl:w-auto xl:justify-normal">
                                            <div class="flex items-center gap-3 text-sm text-gray-500 dark:text-gray-400">
                                                @if ($task->due_date)
                                                    <span class="flex items-center gap-1">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                                        <span>{{ $task->due_date->format('M d, Y') }}</span>
                                                    </span>
                                                @endif
                                                <span class="flex items-center gap-1">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                    <span class="capitalize">{{ $task->priority }}</span>
                                                </span>
                                            </div>
                                            <button wire:click="startEdit({{ $task->id }})" class="text-gray-400 hover:text-indigo-500 transition-colors" title="Edit">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            </button>
                                            <button wire:click="deleteTask({{ $task->id }})" class="text-gray-400 hover:text-red-500 transition-colors" title="Delete">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="p-8 text-center text-gray-400 border-2 border-dashed border-gray-200 rounded-xl dark:border-gray-700 dark:text-gray-500" @drop="handleDrop($event, '{{ $col['status'] }}')" @dragover.prevent>
                                Drop tasks here
                            </div>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Task Creation Modal --}}
    <div x-data="{ open: false }"
        x-show="open"
        @open-task-modal.window="open = true"
        @keydown.escape.window="open = false"
        class="fixed inset-0 z-[9999] flex items-center justify-center overflow-y-auto p-5"
        style="display: none;"
        x-init="$watch('open', val => { document.body.style.overflow = val ? 'hidden' : 'unset'; })">
        <div @click="open = false" class="fixed inset-0 h-full w-full bg-gray-400/50 backdrop-blur-sm" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"></div>
        <div @click.stop class="relative w-full rounded-3xl bg-white dark:bg-gray-900 max-w-[700px] shadow-2xl" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 transform scale-95" x-transition:enter-end="opacity-100 transform scale-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 transform scale-100" x-transition:leave-end="opacity-0 transform scale-95">
            <button @click="open = false" class="absolute right-3 top-3 z-10 flex h-9 w-9 items-center justify-center rounded-full bg-gray-100 text-gray-400 transition-colors hover:bg-gray-200 hover:text-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-white sm:right-6 sm:top-6 sm:h-11 sm:w-11">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path fill-rule="evenodd" clip-rule="evenodd" d="M6.04289 16.5413C5.65237 16.9318 5.65237 17.565 6.04289 17.9555C6.43342 18.346 7.06658 18.346 7.45711 17.9555L11.9987 13.4139L16.5408 17.956C16.9313 18.3466 17.5645 18.3466 17.955 17.956C18.3455 17.5655 18.3455 16.9323 17.955 16.5418L13.4129 11.9997L17.955 7.4576C18.3455 7.06707 18.3455 6.43391 17.955 6.04338C17.5645 5.65286 16.9313 5.65286 16.5408 6.04338L11.9987 10.5855L7.45711 6.0439C7.06658 5.65338 6.43342 5.65338 6.04289 6.0439C5.65237 6.43442 5.65237 7.06759 6.04289 7.45811L10.5845 11.9997L6.04289 16.5413Z" fill="currentColor"/></svg>
            </button>
            <div class="no-scrollbar relative w-full max-w-[700px] overflow-y-auto rounded-3xl bg-white p-6 dark:bg-gray-900 lg:p-11">
                <div class="px-2">
                    <h4 class="mb-2 text-2xl font-semibold text-gray-800 dark:text-white/90">Add a new task</h4>
                    <p class="mb-6 text-sm text-gray-500 dark:text-gray-400 lg:mb-7">Effortlessly manage your to-do list: add a new task</p>
                </div>
                <form wire:submit="createTask" class="flex flex-col">
                    <div class="custom-scrollbar max-h-[450px] overflow-y-auto px-2">
                        <div class="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Task Title *</label>
                                <input type="text" wire:model="newTitle" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-xs placeholder:text-gray-400 focus:border-indigo-300 focus:ring-3 focus:ring-indigo-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30" placeholder="Enter task title...">
                                @error('newTitle') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Due Date</label>
                                <input type="date" wire:model="newDueDate" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-xs placeholder:text-gray-400 focus:border-indigo-300 focus:ring-3 focus:ring-indigo-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Priority</label>
                                <select wire:model="newPriority" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-xs focus:border-indigo-300 focus:ring-3 focus:ring-indigo-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                                    <option value="low">Low</option>
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tag</label>
                                <select wire:model="newTag" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-xs focus:border-indigo-300 focus:ring-3 focus:ring-indigo-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                                    <option value="">None</option>
                                    <option value="Marketing">Marketing</option>
                                    <option value="Development">Development</option>
                                    <option value="Template">Template</option>
                                    <option value="Design">Design</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Assignee</label>
                                <select wire:model="newAssigneeId" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-xs focus:border-indigo-300 focus:ring-3 focus:ring-indigo-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                                    <option value="">Unassigned</option>
                                    @foreach ($users as $user)
                                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Description</label>
                                <textarea wire:model="newDescription" rows="4" class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-xs placeholder:text-gray-400 focus:border-indigo-300 focus:ring-3 focus:ring-indigo-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" placeholder="Optional description..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-col items-center gap-6 px-2 mt-6 sm:flex-row sm:justify-end">
                        <button @click="open = false" type="button" class="flex w-full justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 sm:w-auto">Cancel</button>
                        <button type="submit" @click="open = false" class="flex w-full justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-700 dark:bg-indigo-500 sm:w-auto">Create Task</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Edit Task Modal --}}
    <div x-data="{ open: false }"
        x-show="open"
        @open-edit-modal.window="open = true"
        @keydown.escape.window="open = false"
        class="fixed inset-0 z-[9999] flex items-center justify-center overflow-y-auto p-5"
        style="display: none;"
        x-init="$watch('open', val => { document.body.style.overflow = val ? 'hidden' : 'unset'; })">
        <div @click="open = false" class="fixed inset-0 h-full w-full bg-gray-400/50 backdrop-blur-sm" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"></div>
        <div @click.stop class="relative w-full rounded-3xl bg-white dark:bg-gray-900 max-w-[700px] shadow-2xl" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 transform scale-95" x-transition:enter-end="opacity-100 transform scale-100" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 transform scale-100" x-transition:leave-end="opacity-0 transform scale-95">
            <button @click="open = false" class="absolute right-3 top-3 z-10 flex h-9 w-9 items-center justify-center rounded-full bg-gray-100 text-gray-400 transition-colors hover:bg-gray-200 hover:text-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-white sm:right-6 sm:top-6 sm:h-11 sm:w-11">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path fill-rule="evenodd" clip-rule="evenodd" d="M6.04289 16.5413C5.65237 16.9318 5.65237 17.565 6.04289 17.9555C6.43342 18.346 7.06658 18.346 7.45711 17.9555L11.9987 13.4139L16.5408 17.956C16.9313 18.3466 17.5645 18.3466 17.955 17.956C18.3455 17.5655 18.3455 16.9323 17.955 16.5418L13.4129 11.9997L17.955 7.4576C18.3455 7.06707 18.3455 6.43391 17.955 6.04338C17.5645 5.65286 16.9313 5.65286 16.5408 6.04338L11.9987 10.5855L7.45711 6.0439C7.06658 5.65338 6.43342 5.65338 6.04289 6.0439C5.65237 6.43442 5.65237 7.06759 6.04289 7.45811L10.5845 11.9997L6.04289 16.5413Z" fill="currentColor"/></svg>
            </button>
            <div class="no-scrollbar relative w-full max-w-[700px] overflow-y-auto rounded-3xl bg-white p-6 dark:bg-gray-900 lg:p-11">
                <div class="px-2">
                    <h4 class="mb-2 text-2xl font-semibold text-gray-800 dark:text-white/90">Edit Task</h4>
                    <p class="mb-6 text-sm text-gray-500 dark:text-gray-400 lg:mb-7">Update task details below.</p>
                </div>
                <form wire:submit="updateTask" class="flex flex-col">
                    <div class="space-y-5 px-2">
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Task Title *</label>
                            <input type="text" wire:model="editTitle" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-xs placeholder:text-gray-400 focus:border-indigo-300 focus:ring-3 focus:ring-indigo-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                            @error('editTitle') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Status</label>
                                <select wire:model="editStatus" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-xs focus:border-indigo-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                                    <option value="todo">To Do</option>
                                    <option value="in_progress">In Progress</option>
                                    <option value="completed">Completed</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Priority</label>
                                <select wire:model="editPriority" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-xs focus:border-indigo-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                                    <option value="low">Low</option>
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Due Date</label>
                                <input type="date" wire:model="editDueDate" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-xs focus:border-indigo-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                            </div>
                            <div>
                                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Tag</label>
                                <select wire:model="editTag" class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 pr-11 text-sm text-gray-800 shadow-xs focus:border-indigo-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
                                    <option value="">None</option>
                                    <option value="Marketing">Marketing</option>
                                    <option value="Development">Development</option>
                                    <option value="Template">Template</option>
                                    <option value="Design">Design</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">Description</label>
                            <textarea wire:model="editDescription" rows="4" class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-xs placeholder:text-gray-400 focus:border-indigo-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"></textarea>
                        </div>
                    </div>
                    <div class="flex flex-col items-center gap-6 px-2 mt-6 sm:flex-row sm:justify-end">
                        <button @click="open = false; $wire.cancelEdit()" type="button" class="flex w-full justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 sm:w-auto">Cancel</button>
                        <button type="submit" @click="open = false" class="flex w-full justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-700 dark:bg-indigo-500 sm:w-auto">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function kanbanBoard() {
            return {
                draggedTaskId: null,
                sourceStatus: null,

                handleDragStart(event, taskId, status) {
                    this.draggedTaskId = taskId;
                    this.sourceStatus = status;
                    event.dataTransfer.effectAllowed = 'move';
                    event.target.closest('.task').classList.add('opacity-50');
                },

                handleDragEnd(event) {
                    event.target.closest('.task')?.classList.remove('opacity-50');
                    document.querySelectorAll('.border-t-2, .border-b-2').forEach(el => {
                        el.classList.remove('border-t-2', 'border-b-2', 'border-indigo-500');
                    });
                },

                handleDragOver(event) {
                    event.preventDefault();
                    event.dataTransfer.dropEffect = 'move';
                },

                handleDragOverTask(event) {
                    event.preventDefault();
                    event.stopPropagation();
                    if (!this.draggedTaskId) return;
                    document.querySelectorAll('.border-t-2, .border-b-2').forEach(el => {
                        el.classList.remove('border-t-2', 'border-b-2', 'border-indigo-500');
                    });
                    const rect = event.currentTarget.getBoundingClientRect();
                    const mid = rect.top + rect.height / 2;
                    event.currentTarget.classList.add(event.clientY < mid ? 'border-t-2' : 'border-b-2', 'border-indigo-500');
                },

                handleDrop(event, targetStatus) {
                    event.preventDefault();
                    event.stopPropagation();
                    if (!this.draggedTaskId) return;

                    document.querySelectorAll('.border-t-2, .border-b-2').forEach(el => {
                        el.classList.remove('border-t-2', 'border-b-2', 'border-indigo-500');
                    });

                    if (this.sourceStatus !== targetStatus) {
                        @this.updateStatus(this.draggedTaskId, targetStatus);
                    }
                    this.draggedTaskId = null;
                    this.sourceStatus = null;
                },

                toggleTaskComplete(taskId) {
                    @this.updateStatus(taskId, 'completed');
                }
            }
        }
    </script>
</div>
