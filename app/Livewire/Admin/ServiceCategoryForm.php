<?php

namespace App\Livewire\Admin;

use App\Models\Image;
use App\Models\Service;
use App\Models\ServiceCategory;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class ServiceCategoryForm extends Component
{
    use WithFileUploads, WithPagination;

    public ?ServiceCategory $category = null;
    public string $name = '';
    public string $description = '';
    public ?string $image = null;
    public $upload = null;
    public bool $is_active = true;

    // add-service form (for this category)
    public array $serviceForm = [];
    public ?int $editingServiceId = null;

    public ?string $pickerTarget = null;
    public $pickerNewUploads = [];
    public ?int $pickerPage = 1;
    public ?int $categoryId = null;

    protected $rules = [
        'name' => 'required|string|max:255',
        'description' => 'nullable|string|max:5000',
        'is_active' => 'boolean',
    ];

    protected $serviceRules = [
        'serviceForm.name' => 'required|string|max:255',
        'serviceForm.fee' => 'nullable|numeric|min:0',
        'serviceForm.description' => 'nullable|string|max:5000',
    ];

    public function mount(?int $id = null): void
    {
        $this->categoryId = $id;
        if ($id) {
            $this->category = ServiceCategory::findOrFail($id);
            $this->name = $this->category->name;
            $this->description = $this->category->description ?? '';
            $this->image = $this->category->image;
            $this->is_active = $this->category->is_active;
        }
    }

    public function save(): void
    {
        $this->validate();

        if ($this->upload) {
            $this->validate(['upload' => 'image|max:51200']);
            $manager = new ImageManager(new Driver());
            $hash = md5(uniqid());
            $img = $manager->decodePath($this->upload->getRealPath());
            $img->scaleDown(width: 600);
            $img->save(storage_path("app/public/service-categories/{$hash}.webp"));
            $this->image = "service-categories/{$hash}.webp";
            $this->upload = null;
        }

        $data = [
            'name' => $this->name,
            'description' => $this->description,
            'image' => $this->image,
            'is_active' => $this->is_active,
        ];

        if ($this->categoryId) {
            ServiceCategory::findOrFail($this->categoryId)->update($data);
            session()->flash('message', 'Service category updated.');
        } else {
            $maxOrder = ServiceCategory::max('sort_order') ?? 0;
            $data['sort_order'] = $maxOrder + 1;
            $this->category = ServiceCategory::create($data);
            session()->flash('message', 'Service category created.');
            $this->redirectRoute('services.categories.edit', $this->category->id);
        }
    }

    // --- Service management ---
    public function prepareAddService(): void
    {
        $this->serviceForm = [
            'name' => '',
            'fee' => '0',
            'image' => null,
            'description' => '',
        ];
        $this->editingServiceId = null;
    }

    public function editService(int $id): void
    {
        $service = Service::findOrFail($id);
        $this->editingServiceId = $service->id;
        $this->serviceForm = [
            'name' => $service->name,
            'fee' => (string) $service->fee,
            'image' => $service->image,
            'description' => $service->description ?? '',
        ];
    }

    public function cancelServiceForm(): void
    {
        $this->serviceForm = [];
        $this->editingServiceId = null;
    }

    public function addService(): void
    {
        $this->validate($this->serviceRules);

        $name = $this->serviceForm['name'] ?? '';
        $fee = ($this->serviceForm['fee'] ?? '') !== '' ? $this->serviceForm['fee'] : 0;
        $image = $this->serviceForm['image'] ?? null;
        $description = $this->serviceForm['description'] ?? '';

        if ($this->editingServiceId) {
            $service = Service::findOrFail($this->editingServiceId);
            $service->update([
                'name' => $name,
                'fee' => $fee,
                'image' => $image,
                'description' => $description,
            ]);
            session()->flash('message', 'Service updated.');
        } else {
            $category = ServiceCategory::findOrFail($this->categoryId);
            $maxOrder = Service::where('service_category_id', $category->id)->max('sort_order') ?? 0;
            Service::create([
                'service_category_id' => $category->id,
                'name' => $name,
                'fee' => $fee,
                'image' => $image,
                'description' => $description,
                'sort_order' => $maxOrder + 1,
            ]);
            session()->flash('message', 'Service added.');
        }

        $this->cancelServiceForm();
    }

    public function deleteService(int $id): void
    {
        Service::findOrFail($id)->delete();
        session()->flash('message', 'Service deleted.');
    }

    // --- Image picker ---
    public function openServiceImagePicker(): void
    {
        $this->pickerTarget = 'service';
        $this->pickerNewUploads = [];
    }

    public function selectImage(string $path): void
    {
        if ($this->pickerTarget === 'service') {
            $this->serviceForm['image'] = $path;
        } else {
            $this->image = $path;
            $this->upload = null;
        }
        $this->pickerTarget = null;
        $this->pickerNewUploads = [];
    }

    public function pickerUpload(): void
    {
        $this->validate(['pickerNewUploads.*' => 'image|max:51200']);
        $manager = new ImageManager(new Driver());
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
                'user_id' => auth()->id(),
            ]);
            $this->selectImage("images/{$hash}.webp");
        }
        $this->pickerNewUploads = [];
    }

    public function render()
    {
        $services = $this->categoryId ? Service::where('service_category_id', $this->categoryId)->orderBy('sort_order')->get() : collect();
        $pickerImages = Image::latest()->paginate(20, pageName: 'pickerPage');
        return view('livewire.admin.service-category-form', compact('services', 'pickerImages'));
    }
}
