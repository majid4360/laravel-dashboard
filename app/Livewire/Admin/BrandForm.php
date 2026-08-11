<?php

namespace App\Livewire\Admin;

use App\Models\Brand;
use App\Models\Image;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class BrandForm extends Component
{
    use WithFileUploads, WithPagination;

    public ?Brand $brand = null;
    public string $name = '';
    public string $slug = '';
    public ?int $parent_id = null;
    public string $description = '';
    public ?string $logo = null;
    public bool $is_visible = true;

    // image picker
    public ?string $pickerTarget = null;
    public $pickerNewUploads = [];
    public ?string $pickerSelected = null;
    public ?int $pickerPage = 1;

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:brands,slug,' . ($this->brand?->id ?? 'NULL') . ',id',
            'parent_id' => 'nullable|exists:brands,id',
            'description' => 'nullable|string|max:5000',
            'is_visible' => 'boolean',
        ];
    }

    public function mount(?int $id = null): void
    {
        if ($id) {
            $this->brand = Brand::findOrFail($id);
            $this->name = $this->brand->name;
            $this->slug = $this->brand->slug;
            $this->parent_id = $this->brand->parent_id;
            $this->description = $this->brand->description ?? '';
            $this->logo = $this->brand->logo;
            $this->is_visible = $this->brand->is_visible;
        }
    }

    public function updatedName(): void
    {
        if (!$this->brand) {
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
            'logo' => $this->logo,
            'is_visible' => $this->is_visible,
        ];

        if ($this->brand) {
            $this->brand->update($data);
            session()->flash('message', 'Brand updated successfully.');
        } else {
            Brand::create($data);
            session()->flash('message', 'Brand created successfully.');
            $this->reset(['name', 'slug', 'parent_id', 'description', 'logo']);
        }
    }

    public function selectImage(string $path): void
    {
        $this->logo = $path;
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
        $brands = Brand::with('parent')->orderBy('name')->get();
        $pickerImages = Image::latest()->paginate(20, pageName: 'pickerPage');
        return view('livewire.admin.brand-form', compact('brands', 'pickerImages'));
    }
}
