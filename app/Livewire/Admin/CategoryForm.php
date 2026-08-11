<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use App\Models\Image;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class CategoryForm extends Component
{
    use WithFileUploads, WithPagination;

    public ?Category $category = null;
    public string $name = '';
    public string $slug = '';
    public ?int $parent_id = null;
    public string $description = '';
    public ?string $image = null;

    // image picker
    public ?string $pickerTarget = null;
    public $pickerNewUploads = [];
    public ?string $pickerSelected = null;
    public ?int $pickerPage = 1;

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:categories,slug,' . ($this->category?->id ?? 'NULL') . ',id',
            'parent_id' => 'nullable|exists:categories,id',
            'description' => 'nullable|string|max:5000',
        ];
    }

    public function mount(?int $id = null): void
    {
        if ($id) {
            $this->category = Category::findOrFail($id);
            $this->name = $this->category->name;
            $this->slug = $this->category->slug;
            $this->parent_id = $this->category->parent_id;
            $this->description = $this->category->description ?? '';
            $this->image = $this->category->image;
        }
    }

    public function updatedName(): void
    {
        if (!$this->category) {
            $this->slug = Str::slug($this->name);
        }
    }

    public function save()
    {
        $this->validate();

        $data = [
            'name' => $this->name,
            'slug' => $this->slug,
            'parent_id' => $this->parent_id ?: null,
            'description' => $this->description,
            'image' => $this->image,
        ];

        if ($this->category) {
            $this->category->update($data);
            session()->flash('message', 'Category updated successfully.');
        } else {
            Category::create($data);
            session()->flash('message', 'Category created successfully.');
            $this->reset(['name', 'slug', 'parent_id', 'description', 'image']);
        }
    }

    public function selectImage(string $path): void
    {
        $this->image = $path;
        $this->pickerTarget = null;
        $this->pickerSelected = null;
        $this->pickerNewUploads = [];
    }

    public function pickerUpload(): void
    {
        $this->validate(['pickerNewUploads.*' => 'image|max:10240']);

        $manager = new ImageManager(new Driver());

        foreach ($this->pickerNewUploads as $upload) {
            $originalName = $upload->getClientOriginalName();
            $filename = pathinfo($originalName, PATHINFO_FILENAME);
            $hash = md5(uniqid() . $filename);
            $extension = 'webp';
            $basePath = "images/{$hash}";
            $fullPath = storage_path("app/public/{$basePath}.{$extension}");

            $img = $manager->decodePath($upload->getRealPath());
            $img->save($fullPath);

            $sizes = ['small' => 150, 'medium' => 400, 'large' => 800];
            $savedPaths = [];

            foreach ($sizes as $label => $maxDim) {
                $resized = $manager->decodePath($upload->getRealPath());
                $resized->scaleDown(width: $maxDim, height: $maxDim);
                $resizedPath = "images/{$hash}_{$label}.{$extension}";
                $resized->save(storage_path("app/public/{$resizedPath}"));
                $savedPaths[$label] = $resizedPath;
            }

            $image = Image::create([
                'original_name' => $originalName,
                'filename' => "{$hash}.{$extension}",
                'path' => "{$basePath}.{$extension}",
                'small_path' => $savedPaths['small'] ?? null,
                'medium_path' => $savedPaths['medium'] ?? null,
                'large_path' => $savedPaths['large'] ?? null,
                'size' => $upload->getSize(),
                'mime_type' => 'image/webp',
                'user_id' => auth()->id(),
            ]);

            $this->selectImage($image->path);
        }

        $this->pickerNewUploads = [];
    }

    public function render()
    {
        $categories = Category::with('parent')->whereNull('parent_id')->orWhere('id', $this->parent_id)->orderBy('name')->get();
        $allCategories = Category::with('parent')->orderBy('name')->get();
        $pickerImages = Image::latest()->paginate(20, pageName: 'pickerPage');
        return view('livewire.admin.category-form', compact('categories', 'allCategories', 'pickerImages'));
    }
}
