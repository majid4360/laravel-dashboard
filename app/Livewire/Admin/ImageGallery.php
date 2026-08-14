<?php

namespace App\Livewire\Admin;

use App\Models\Image;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\WithPagination;

class ImageGallery extends Component
{
    use WithPagination;

    #[On('images-uploaded')]
    public function refreshGallery(): void
    {
        //
    }

    public array $selected = [];
    public $confirmingDelete = null;
    public $previewImage = null;

    public function viewImage($id)
    {
        $this->previewImage = Image::findOrFail($id);
    }

    public function closePreview()
    {
        $this->previewImage = null;
    }

    public function confirmDelete($id)
    {
        $this->confirmingDelete = $id;
    }

    public function cancelDelete()
    {
        $this->confirmingDelete = null;
    }

    public function delete($id)
    {
        $image = Image::findOrFail($id);

        Storage::disk('public')->delete($image->path);
        foreach (['small_path', 'medium_path', 'large_path'] as $field) {
            if ($image->$field) {
                Storage::disk('public')->delete($image->$field);
            }
        }

        $image->delete();
        $this->confirmingDelete = null;
        $this->dispatch('image-deleted');
        session()->flash('message', 'Image deleted.');
    }

    public function toggleSelect($id): void
    {
        if (in_array($id, $this->selected)) {
            $this->selected = array_values(array_diff($this->selected, [$id]));
        } else {
            $this->selected[] = $id;
        }
    }

    public function selectAll(): void
    {
        $ids = Image::latest()->paginate(24)->pluck('id')->toArray();
        $this->selected = $this->selected === $ids ? [] : $ids;
    }

    public function deleteSelected(): void
    {
        $images = Image::whereIn('id', $this->selected)->get();
        foreach ($images as $image) {
            Storage::disk('public')->delete($image->path);
            foreach (['small_path', 'medium_path', 'large_path'] as $field) {
                if ($image->$field) {
                    Storage::disk('public')->delete($image->$field);
                }
            }
            $image->delete();
        }
        $count = $images->count();
        $this->selected = [];
        session()->flash('message', "{$count} image" . ($count !== 1 ? 's' : '') . " deleted.");
    }

    public function render()
    {
        $images = Image::latest()->paginate(24);
        return view('livewire.admin.image-gallery', ['images' => $images]);
    }
}
