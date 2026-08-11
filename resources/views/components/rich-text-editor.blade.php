<div class="rich-text-editor-wrapper">
    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ $label ?? 'Content' }}</label>
    
    <div 
        x-data="{
            content: '{{ $value ?? '' }}',
            isInitialized: false,
            editor: null,
            toolbarOptions: [
                ['bold', 'italic', 'underline', 'strike'],
                ['blockquote', 'code-block'],
                [{ 'header': 1 }, { 'header': 2 }],
                [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                [{ 'script': 'sub'}, { 'script': 'super' }],
                [{ 'indent': '-1'}, { 'indent': '+1' }],
                [{ 'direction': 'rtl' }],
                [{ 'size': ['small', false, 'large', 'huge'] }],
                [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
                [{ 'color': [] }, { 'background': [] }],
                [{ 'font': [] }],
                [{ 'align': [] }],
                ['clean'],
                ['link', 'image']
            ],
            initEditor() {
                if (this.isInitialized) return;
                
                // Check if Quill is loaded
                if (typeof Quill === 'undefined') {
                    // Load Quill CSS
                    const quillCss = document.createElement('link');
                    quillCss.rel = 'stylesheet';
                    quillCss.href = 'https://cdn.jsdelivr.net/npm/quill@2.0.0/dist/quill.snow.css';
                    document.head.appendChild(quillCss);
                    
                    // Load Quill JS
                    const quillScript = document.createElement('script');
                    quillScript.src = 'https://cdn.jsdelivr.net/npm/quill@2.0.0/dist/quill.min.js';
                    quillScript.onload = () => this.initQuill();
                    document.head.appendChild(quillScript);
                } else {
                    this.initQuill();
                }
            },
            initQuill() {
                const container = this.$refs.editor;
                this.editor = new Quill(container, {
                    theme: 'snow',
                    modules: {
                        toolbar: this.toolbarOptions
                    }
                });
                
                // Set initial content
                if (this.content) {
                    this.editor.root.innerHTML = this.content;
                }
                
                // Update Livewire model on content change
                this.editor.on('text-change', () => {
                    const content = this.editor.root.innerHTML;
                    this.content = content;
                    @if(isset($wireModel))
                        @this.set('{{ $wireModel }}', content);
                    @endif
                });
                
                // Handle image upload
                const toolbar = this.editor.getModule('toolbar');
                toolbar.addHandler('image', () => {
                    this.selectImage();
                });
                
                this.isInitialized = true;
            },
            selectImage() {
                const input = document.createElement('input');
                input.setAttribute('type', 'file');
                input.setAttribute('accept', 'image/*');
                input.click();
                
                input.onchange = async () => {
                    if (input.files && input.files[0]) {
                        const file = input.files[0];
                        await this.uploadImage(file);
                    }
                };
            },
            async uploadImage(file) {
                // Show loading indicator
                const loadingIndicator = this.$refs.loading;
                if (loadingIndicator) loadingIndicator.classList.remove('hidden');
                
                try {
                    const formData = new FormData();
                    formData.append('image', file);
                    formData.append('_token', '{{ csrf_token() }}');
                    
                    const response = await fetch('{{ route("editor.image-upload") }}', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const result = await response.json();
                    
                    if (result.success && result.url) {
                        // Insert image at cursor position
                        const range = this.editor.getSelection();
                        this.editor.insertEmbed(range.index, 'image', result.url);
                    } else {
                        console.error('Upload failed:', result.message);
                    }
                } catch (error) {
                    console.error('Upload error:', error);
                } finally {
                    // Hide loading indicator
                    if (loadingIndicator) loadingIndicator.classList.add('hidden');
                }
            }
        }"
        x-init="initEditor()"
        x-ref="editorWrapper"
        wire:ignore
    >
        <!-- Hidden textarea for Livewire binding -->
        <textarea 
            x-model="content"
            class="hidden"
            @if(isset($wireModel)) wire:model="{{ $wireModel }}" @endif
            @if(isset($name)) name="{{ $name }}" @endif
        ></textarea>
        
        <!-- Rich Text Editor Container -->
        <div x-ref="editor" class="quill-editor h-64 bg-white dark:bg-gray-800 rounded-lg border border-gray-300 dark:border-gray-600"></div>
        
        <!-- Loading indicator -->
        <div x-ref="loading" class="hidden mt-2 text-sm text-gray-500">Uploading image...</div>
        
        <!-- Error display -->
        @error($wireModel ?? 'content')
            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
        @enderror
        
        <!-- Instructions -->
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
            Rich text editor with formatting options and image upload
        </p>
    </div>
</div>

<style>
    .quill-editor .ql-container {
        border: none !important;
        font-family: inherit !important;
    }
    
    .quill-editor .ql-toolbar {
        border-top-left-radius: 0.5rem;
        border-top-right-radius: 0.5rem;
        border-color: #d1d5db !important;
        background-color: white !important;
    }
    
    .dark .quill-editor .ql-toolbar {
        border-color: #4b5563 !important;
        background-color: #374151 !important;
    }
    
    .quill-editor .ql-editor {
        min-height: 200px;
        color: #374151;
    }
    
    .dark .quill-editor .ql-editor {
        color: #d1d5db;
        background-color: #1f2937 !important;
    }
    
    .quill-editor .ql-snow {
        border-color: #d1d5db !important;
    }
    
    .dark .quill-editor .ql-snow {
        border-color: #4b5563 !important;
    }
</style>