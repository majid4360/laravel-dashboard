<?php

namespace App\Livewire\Admin;

use App\Models\Image;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class ImagePicker extends Component
{
    use WithFileUploads, WithPagination;

    public ?string $selected = null;
    public $newUploads = [];

    protected $rules = [
        'newUploads.*' => 'image|max:10240',
    ];

    public function upload()
    {
        $this->validate();

        $manager = new ImageManager(new Driver());
        $lastPath = null;

        foreach ($this->newUploads as $upload) {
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

            $lastPath = $image->path;
        }

        $this->newUploads = [];

        if ($lastPath) {
            $this->selected = $lastPath;
            $this->js("window.dispatchEvent(new CustomEvent('image-selected', { detail: { path: '{$lastPath}' } }))");
        }
    }

    public function selectImage(string $path): void
    {
        $this->selected = $path;
    }

    public function render()
    {
        $images = Image::latest()->paginate(20);
        return view('livewire.admin.image-picker', ['images' => $images]);
    }
}
