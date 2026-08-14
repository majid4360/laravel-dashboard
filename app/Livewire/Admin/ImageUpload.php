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
    public array $uploadErrors = [];
    private int $uploadedCount = 0;

    protected $rules = [
        'uploads.*' => 'image|max:51200',
    ];

    protected $messages = [
        'uploads.*.image' => 'File must be an image.',
        'uploads.*.max' => 'Image must not exceed 10MB.',
    ];

    public function save()
    {
        $this->uploadErrors = [];
        $validated = $this->validate();
        $this->processing = true;

        $manager = new ImageManager(new Driver());

        foreach ($validated['uploads'] as $upload) {
            $originalName = $upload->getClientOriginalName();
            try {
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
            } catch (\Throwable $e) {
                $this->uploadErrors[] = "{$originalName}: {$e->getMessage()}";
            }
        }

        $count = $this->uploadedCount;
        $this->uploads = [];
        $this->uploadedCount = 0;
        $this->processing = false;

        if ($count > 0) {
            session()->flash('message', "{$count} image(s) uploaded successfully.");
            $this->dispatch('images-uploaded');
        }
        if ($this->uploadErrors) {
            session()->flash('upload-errors', $this->uploadErrors);
        }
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
