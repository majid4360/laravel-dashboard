<?php

namespace App\Livewire\Admin;

use App\Models\Image;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeTerm;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class AttributeManager extends Component
{
    use WithFileUploads;

    // form state
    public ?int $editingId = null;
    public string $name = '';
    public string $slug = '';
    public string $type = 'select';
    public bool $is_taxonomy = true;

    // terms editing state
    public array $terms = []; // [{id, name, color, image, label, sort_order}]

    // image picker
    public ?string $pickerTarget = null;
    public ?int $pickerTermIndex = null;
    public $pickerNewUploads = [];

    public function createNew(): void
    {
        $this->resetForm();
        $this->editingId = -1;
    }

    public function edit(int $id): void
    {
        $attr = ProductAttribute::with('terms')->findOrFail($id);
        $this->editingId = $id;
        $this->name = $attr->name;
        $this->slug = $attr->slug;
        $this->type = $attr->type;
        $this->is_taxonomy = $attr->is_taxonomy;
        $this->terms = $attr->terms->sortBy('sort_order')->values()->map(fn ($t, $i) => [
            'id' => $t->id,
            'name' => $t->name,
            'color' => $t->color ?? '',
            'image' => $t->image ?? '',
            'label' => $t->label ?? '',
            'sort_order' => $i,
        ])->toArray();
    }

    public function cancel(): void
    {
        $this->editingId = null;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->name = '';
        $this->slug = '';
        $this->type = 'select';
        $this->is_taxonomy = true;
        $this->terms = [];
    }

    public function updatedType(): void
    {
        // keep terms compatible
    }

    // --- Terms (dynamic) ---
    public function addTerm(): void
    {
        $this->terms[] = ['id' => null, 'name' => '', 'color' => '#6366f1', 'image' => '', 'label' => '', 'sort_order' => count($this->terms)];
    }

    public function removeTerm(int $index): void
    {
        $term = $this->terms[$index] ?? null;
        if ($term && !empty($term['id'])) {
            ProductAttributeTerm::find($term['id'], ['*'])?->delete();
        }
        unset($this->terms[$index]);
        $this->terms = array_values($this->terms);
        $this->dispatch('attribute-manager-updated');
    }

    public function moveTermUp(int $index): void
    {
        if ($index > 0) {
            $tmp = $this->terms[$index];
            $this->terms[$index] = $this->terms[$index - 1];
            $this->terms[$index - 1] = $tmp;
        }
    }

    public function moveTermDown(int $index): void
    {
        if ($index < count($this->terms) - 1) {
            $tmp = $this->terms[$index];
            $this->terms[$index] = $this->terms[$index + 1];
            $this->terms[$index + 1] = $tmp;
        }
    }

    // image picker for image-type terms
    public function openTermImagePicker(int $termIndex): void
    {
        $this->pickerTarget = 'term_image';
        $this->pickerTermIndex = $termIndex;
        $this->pickerNewUploads = [];
    }

    public function pickExistingImage(string $path): void
    {
        if ($this->pickerTarget === 'term_image' && $this->pickerTermIndex !== null) {
            $this->terms[$this->pickerTermIndex]['image'] = $path;
        }
        $this->pickerTarget = null;
        $this->pickerTermIndex = null;
    }

    public function pickerUpload(): void
    {
        $this->validate(['pickerNewUploads.*' => 'image|max:51200']);
        $manager = new \Intervention\Image\ImageManager(new \Intervention\Image\Drivers\Gd\Driver());
        foreach ($this->pickerNewUploads as $upload) {
            $hash = md5(uniqid() . $upload->getClientOriginalName());
            $img = $manager->decodePath($upload->getRealPath());
            $img->save(storage_path("app/public/images/{$hash}.webp"));
            foreach (['small' => 150, 'medium' => 400, 'large' => 800] as $label => $maxDim) {
                $r = $manager->decodePath($upload->getRealPath());
                $r->scaleDown(width: $maxDim, height: $maxDim);
                $r->save(storage_path("app/public/images/{$hash}_{$label}.webp"));
            }
            Image::create([
                'original_name' => $upload->getClientOriginalName(),
                'filename' => "{$hash}.webp",
                'path' => "images/{$hash}.webp",
                'size' => $upload->getSize(),
                'mime_type' => 'image/webp',
                'user_id' => \Illuminate\Support\Facades\Auth::id(),
            ]);
            $this->pickExistingImage("images/{$hash}.webp");
        }
        $this->pickerNewUploads = [];
    }

    // --- Save attribute + terms ---
    public function save(): void
    {
        $this->validate(['name' => 'required|string|max:255']);

        if ($this->editingId === -1) {
            $attr = ProductAttribute::create([
                'name' => $this->name,
                'slug' => $this->slug ?: Str::slug($this->name),
                'type' => $this->type,
                'is_taxonomy' => $this->is_taxonomy,
            ]);
        } else {
            $attr = ProductAttribute::findOrFail($this->editingId);
            $attr->update([
                'name' => $this->name,
                'slug' => $this->slug ?: Str::slug($this->name),
                'type' => $this->type,
                'is_taxonomy' => $this->is_taxonomy,
            ]);
        }

        foreach ($this->terms as $i => $term) {
            if (empty(trim($term['name'] ?? ''))) continue;
            $data = [
                'name' => $term['name'],
                'color' => $term['color'] ?? null,
                'image' => $term['image'] ?? null,
                'label' => $term['label'] ?? null,
                'sort_order' => $i,
            ];
            if (!empty($term['id'])) {
                ProductAttributeTerm::find($term['id'], ['*'])?->update($data);
            } else {
                $attr->terms()->create($data);
            }
        }

        $this->cancel();
        session()->flash('message', 'Attribute saved.');
        $this->dispatch('attribute-manager-updated');
    }

    public function delete(int $id): void
    {
        ProductAttribute::findOrFail($id)->delete();
        session()->flash('message', 'Attribute deleted.');
        $this->dispatch('attribute-manager-updated');
    }

    public function render()
    {
        $attributes = ProductAttribute::withCount('terms')->orderBy('name')->get();
        $pickerImages = Image::latest('created_at')->paginate(20, ['*'], 'attrPickerPage');
        return view('livewire.admin.attribute-manager', compact('attributes', 'pickerImages'));
    }
}
