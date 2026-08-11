<?php

namespace App\Livewire\Admin;

use App\Models\Image;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithPagination;

class ImageGallery extends Component
{
    use WithPagination;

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

    public function render()
    {
        $images = Image::latest()->paginate(24);
        return view('livewire.admin.image-gallery', ['images' => $images]);
    }
}
