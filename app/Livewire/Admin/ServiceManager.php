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

class ServiceManager extends Component
{
    use WithFileUploads, WithPagination;

    public string $search = '';
    public ?int $expandedCategory = null;

    // add-service state (per category)
    public array $serviceForm = [];

    public ?string $pickerTarget = null;
    public ?int $pickerServiceIndex = null;
    public $pickerNewUploads = [];
    public ?int $pickerPage = 1;

    protected $queryString = ['search'];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    protected $rules = [
        'serviceForm.name' => 'required|string|max:255',
        'serviceForm.fee' => 'nullable|numeric|min:0',
        'serviceForm.description' => 'nullable|string|max:5000',
    ];

    public function toggleExpand(int $categoryId): void
    {
        $this->expandedCategory = $this->expandedCategory === $categoryId ? null : $categoryId;
    }

    public function prepareAddService(int $categoryId): void
    {
        $this->serviceForm = [
            'category_id' => $categoryId,
            'name' => '',
            'fee' => '0',
            'image' => null,
            'description' => '',
        ];
        $this->expandedCategory = $categoryId;
    }

    public function addService(): void
    {
        $this->validate();

        $categoryId = (int) ($this->serviceForm['category_id'] ?? 0);
        $name = $this->serviceForm['name'] ?? '';
        $fee = ($this->serviceForm['fee'] ?? '') !== '' ? $this->serviceForm['fee'] : 0;
        $image = $this->serviceForm['image'] ?? null;
        $description = $this->serviceForm['description'] ?? '';

        $maxOrder = Service::where('service_category_id', $categoryId)->max('sort_order') ?? 0;
        Service::create([
            'service_category_id' => $categoryId,
            'name' => $name,
            'fee' => $fee,
            'image' => $image,
            'description' => $description,
            'sort_order' => $maxOrder + 1,
        ]);
        $this->serviceForm = [];
        session()->flash('message', 'Service added.');
    }

    public function deleteService(int $id): void
    {
        Service::findOrFail($id)->delete();
        session()->flash('message', 'Service deleted.');
    }

    public function deleteCategory(int $id): void
    {
        ServiceCategory::findOrFail($id)->delete();
        session()->flash('message', 'Category deleted.');
    }

    public function openServiceImagePicker(): void
    {
        $this->pickerTarget = 'service';
        $this->pickerNewUploads = [];
    }

    public function selectImage(string $path): void
    {
        if ($this->pickerTarget === 'service') {
            $this->serviceForm['image'] = $path;
        }
        $this->pickerTarget = null;
        $this->pickerNewUploads = [];
    }

    public function pickerUpload(): void
    {
        $this->validate(['pickerNewUploads.*' => 'image|max:10240']);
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
        $categories = ServiceCategory::with('services')
            ->where('name', 'like', '%' . $this->search . '%')
            ->orderBy('sort_order')
            ->paginate(10);

        $pickerImages = Image::latest()->paginate(20, pageName: 'pickerPage');
        return view('livewire.admin.service-manager', compact('categories', 'pickerImages'));
    }
}
