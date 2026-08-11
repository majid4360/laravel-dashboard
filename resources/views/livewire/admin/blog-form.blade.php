<div>
    @if (session()->has('message'))
        <div class="mb-4 p-3 bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 text-sm rounded-lg">{{ session('message') }}</div>
    @endif

    <form wire:submit="save">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $post ? 'Edit Post' : 'Add Post' }}</h1>
            <div class="flex items-center gap-3">
                <select wire:model="status" class="px-3 py-2 pr-8 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200">
                    <option value="draft">Draft</option>
                    <option value="published">Published</option>
                </select>
                <button type="submit" class="px-5 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600 transition-colors">Save</button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Title *</label>
                        <input type="text" wire:model="title" class="w-full px-3 py-2 text-lg border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500" placeholder="Post title...">
                        @error('title') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Slug</label>
                        <input type="text" wire:model="slug" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500">
                        @error('slug') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div wire:ignore>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Content</label>
                        <textarea
                            id="tinymce-editor"
                            class="w-full border border-gray-300 dark:border-gray-600 rounded-lg"
                            rows="16"
                        >{{ $content }}</textarea>
                    </div>

                    <script src="{{ asset('tinymce/tinymce.min.js') }}"></script>
                    <script>
                        document.addEventListener('DOMContentLoaded', function () {
                            if (typeof tinymce !== 'undefined') {
                                const initEditor = () => {
                                    if (tinymce.get('tinymce-editor')) {
                                        tinymce.get('tinymce-editor').destroy();
                                    }
                                    tinymce.init({
                                        selector: '#tinymce-editor',
                                        license_key: 'gpl',
                                        height: 460,
                                        menubar: true,
                                        plugins: 'advlist autolink lists link image charmap preview anchor searchreplace visualblocks code fullscreen insertdatetime media table help wordcount',
                                        toolbar: 'undo redo | blocks | bold italic underline strikethrough | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image media | code fullscreen | removeformat help',
                                        toolbar_mode: 'sliding',
                                        skin: localStorage.getItem('theme') === 'dark' ? 'oxide-dark' : 'oxide',
                                        content_css: localStorage.getItem('theme') === 'dark' ? 'dark' : 'default',
                                        images_upload_handler: function (blobInfo, progress) {
                                            return new Promise(function (resolve, reject) {
                                                const formData = new FormData();
                                                formData.append('file', blobInfo.blob(), blobInfo.filename());
                                                formData.append('_token', document.querySelector('meta[name=csrf-token]')?.content || '');
                                                fetch('/upload-editor-image', { method: 'POST', body: formData })
                                                    .then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
                                                    .then(d => { if (d.url) resolve(d.url); else reject('Upload failed'); })
                                                    .catch(e => reject(e.message || 'Upload error'));
                                            });
                                        },
                                        setup: function (editor) {
                                            editor.on('change keyup setcontent', function () {
                                                @this.set('content', editor.getContent());
                                            });
                                        }
                                    });
                                };

                                initEditor();

                                document.addEventListener('theme-changed', function () {
                                    if (tinymce.get('tinymce-editor')) {
                                        tinymce.get('tinymce-editor').destroy();
                                        setTimeout(initEditor, 100);
                                    }
                                });
                            }
                        });

                        document.addEventListener('livewire:navigating', function () {
                            if (tinymce.get('tinymce-editor')) {
                                tinymce.get('tinymce-editor').destroy();
                            }
                        });
                    </script>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Excerpt</label>
                        <textarea wire:model="excerpt" rows="3" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-indigo-500" placeholder="Short summary..."></textarea>
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                    <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300">SEO & Meta</h3>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">SEO Title</label>
                        <input type="text" wire:model="seoTitle" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 dark:text-gray-200" placeholder="Meta title...">
                    </div>
                    <div>
                        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                            <input type="checkbox" wire:model="allowComments" value="1" {{ $allowComments === '1' ? 'checked' : '' }} class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
                            Allow comments
                        </label>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-900 rounded-xl shadow-sm dark:shadow-2xl border border-gray-200 dark:border-gray-800 p-6 space-y-4">
                    <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300">Featured Image</h3>
                    <div class="flex flex-col items-start gap-3">
                        @if ($featuredImage)
                            <div class="relative w-full">
                                <img src="{{ Storage::url($featuredImage) }}" class="w-full h-36 object-cover rounded-lg border border-gray-200 dark:border-gray-700">
                                <button type="button" wire:click="$set('featuredImage', null)" class="absolute top-1 right-1 w-6 h-6 bg-red-500 text-white rounded-full text-xs hover:bg-red-600 flex items-center justify-center">&times;</button>
                            </div>
                        @endif
                        <button type="button" wire:click="$set('pickerTarget', 'featured')" class="w-full px-4 py-2 border border-dashed border-gray-300 dark:border-gray-600 rounded-lg text-sm text-gray-500 dark:text-gray-400 hover:border-indigo-400 hover:text-indigo-600 transition-colors text-center">
                            {{ $featuredImage ? 'Change Image' : 'Set Featured Image' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    @if ($post?->id)
        <div class="mt-8">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100 mb-4">SEO Settings</h2>
            <livewire:admin.seo-panel :seoableType="'App\Models\Post'" :seoableId="$post->id" wire:key="seo-panel-post-{{ $post->id }}" />
        </div>
    @endif

    {{-- Image Picker Modal --}}
    @if ($pickerTarget)
        <div class="fixed inset-0 z-[200] flex items-center justify-center bg-black/60 p-4" wire:key="blog-picker">
            <div class="bg-white dark:bg-gray-900 rounded-xl shadow-2xl border border-gray-200 dark:border-gray-800 w-full max-w-3xl max-h-[80vh] flex flex-col">
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-800">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Select Featured Image</h3>
                    <button type="button" wire:click="$set('pickerTarget', null)" class="p-1 text-gray-400 hover:text-gray-600">&times;</button>
                </div>
                <div class="flex-1 overflow-y-auto p-6">
                    <div x-data="{ dragging: false }" x-on:dragover.prevent="dragging = true" x-on:dragleave.prevent="dragging = false"
                        x-on:drop.prevent="
                            dragging = false;
                            let dt = new DataTransfer();
                            for (let f of $event.dataTransfer.files) { if (f.type.startsWith('image/')) dt.items.add(f); }
                            $refs.blogPickerInput.files = dt.files;
                            $refs.blogPickerInput.dispatchEvent(new Event('change', { bubbles: true }));
                        " class="mb-6">
                        <div x-show="dragging" class="mb-2 p-4 bg-indigo-500/10 border-2 border-dashed border-indigo-400 rounded-lg text-center text-sm font-semibold text-indigo-600 dark:text-indigo-400 pointer-events-none" style="display: none;">Drop images here</div>
                        <div class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-4 text-center hover:border-indigo-400 dark:hover:border-indigo-500 transition-colors cursor-pointer" @click="$refs.blogPickerInput.click()">
                            <svg class="mx-auto w-8 h-8 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                            <p class="mt-2 text-sm text-gray-600"><span class="font-medium text-indigo-600">Browse files</span> or drag & drop</p>
                            <input x-ref="blogPickerInput" type="file" multiple accept="image/*" class="hidden" wire:model.live="pickerNewUploads">
                        </div>
                    </div>
                    @if ($pickerNewUploads)
                        <div class="mb-4 flex flex-wrap gap-2 items-center">
                            @foreach ($pickerNewUploads as $upload)
                                <img src="{{ $upload->temporaryUrl() }}" class="w-14 h-14 object-cover rounded border border-gray-200">
                            @endforeach
                            <button wire:click="pickerUpload" wire:loading.attr="disabled" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700 disabled:opacity-50">
                                <span wire:loading.remove>Upload & Select</span>
                                <span wire:loading>Uploading...</span>
                            </button>
                        </div>
                    @endif
                    @if ($pickerImages->count())
                        <div class="grid grid-cols-3 sm:grid-cols-4 gap-3">
                            @foreach ($pickerImages as $image)
                                <button type="button" wire:click="selectImage('{{ $image->path }}')" class="relative group focus:outline-none">
                                    <img src="{{ $image->smallUrl() ?? Storage::url($image->path) }}" class="w-full h-20 object-cover rounded-lg border-2 border-gray-200 group-hover:border-indigo-400 transition-colors">
                                </button>
                            @endforeach
                        </div>
                        <div class="mt-4">{{ $pickerImages->links(data: ['scrollTo' => false]) }}</div>
                    @else
                        <p class="text-sm text-gray-500 text-center py-8">No images yet. Upload some above.</p>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
