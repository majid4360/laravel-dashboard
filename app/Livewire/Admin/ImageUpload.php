<?php

namespace App\Livewire\Admin;

use App\Models\Image;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Component;
use Livewire\WithFileUploads;

class ImageUpload extends Component
{
    use WithFileUploads;

    public $uploads = [];
    public bool $processing = false;
    private int $uploadedCount = 0;

    protected $rules = [
        'uploads.*' => 'image|max:10240',
    ];

    protected $messages = [
        'uploads.*.image' => 'File must be an image.',
        'uploads.*.max' => 'Image must not exceed 10MB.',
    ];

    public function save()
    {
        $this->validate();
        $this->processing = true;

        $manager = new ImageManager(new Driver());

        foreach ($this->uploads as $upload) {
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

            Image::create([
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

            $this->uploadedCount++;
        }

        $count = $this->uploadedCount;
        $this->uploads = [];
        $this->uploadedCount = 0;
        $this->processing = false;

        session()->flash('message', "{$count} image(s) uploaded successfully.");
    }

    public function removeUpload($index)
    {
        array_splice($this->uploads, $index, 1);
    }

    public function render()
    {
        return view('livewire.admin.image-upload');
    }
}
