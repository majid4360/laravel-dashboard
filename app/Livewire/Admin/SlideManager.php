<?php

namespace App\Livewire\Admin;

use App\Models\Image;
use App\Models\Slide;
use App\Models\Slider;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class SlideManager extends Component
{
    use WithFileUploads, WithPagination;

    public Slider $slider;
    public ?Slide $editing = null;
    public ?string $image = null;
    public $upload = null;
    public string $title = '';
    public string $description = '';
    public string $link = '';
    public string $status = 'active';

    // image picker
    public ?string $pickerTarget = null;
    public $pickerNewUploads = [];
    public ?string $pickerSelected = null;
    public ?int $pickerPage = 1;

    protected function rules(): array
    {
        return [
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:5000',
            'link' => 'nullable|string|max:500',
            'status' => 'required|in:active,inactive',
        ];
    }

    public function mount(int $sliderId): void
    {
        $this->slider = Slider::findOrFail($sliderId);
    }

    public function createNew(): void
    {
        $this->cancel();
        $this->editing = new Slide();
    }

    public function edit(int $id): void
    {
        $this->editing = Slide::findOrFail($id);
        $this->image = $this->editing->image;
        $this->title = $this->editing->title ?? '';
        $this->description = $this->editing->description ?? '';
        $this->link = $this->editing->link ?? '';
        $this->status = $this->editing->status;
    }

    public function cancel(): void
    {
        $this->editing = null;
        $this->image = null;
        $this->upload = null;
        $this->title = '';
        $this->description = '';
        $this->link = '';
        $this->status = 'active';
    }

    public function save(): void
    {
        $this->validate();

        if ($this->upload) {
            $this->validate(['upload' => 'image|max:10240']);
            $manager = new ImageManager(new Driver());
            $hash = md5(uniqid());
            $img = $manager->decodePath($this->upload->getRealPath());
            $img->scaleDown(width: 1200);
            $img->save(storage_path("app/public/slides/{$hash}.webp"));
            $this->image = "slides/{$hash}.webp";
            $this->upload = null;
        }

        $data = [
            'image' => $this->image,
            'title' => $this->title,
            'description' => $this->description,
            'link' => $this->link,
            'status' => $this->status,
        ];

        if ($this->editing && $this->editing->exists) {
            $this->editing->update($data);
            session()->flash('message', 'Slide updated.');
        } else {
            $maxOrder = Slide::where('slider_id', $this->slider->id)->max('sort_order') ?? 0;
            $data['slider_id'] = $this->slider->id;
            $data['sort_order'] = $maxOrder + 1;
            Slide::create($data);
            session()->flash('message', 'Slide created.');
        }

        $this->cancel();
    }

    public function deleteSlide(int $id): void
    {
        Slide::findOrFail($id)->delete();
        session()->flash('message', 'Slide deleted.');
    }

    public function moveUp(int $id): void
    {
        $slide = Slide::findOrFail($id);
        $prev = Slide::where('slider_id', $this->slider->id)
            ->where('sort_order', '<', $slide->sort_order)
            ->orderByDesc('sort_order')->first();
        if ($prev) {
            $tmp = $slide->sort_order;
            $slide->update(['sort_order' => $prev->sort_order]);
            $prev->update(['sort_order' => $tmp]);
        }
    }

    public function moveDown(int $id): void
    {
        $slide = Slide::findOrFail($id);
        $next = Slide::where('slider_id', $this->slider->id)
            ->where('sort_order', '>', $slide->sort_order)
            ->orderBy('sort_order')->first();
        if ($next) {
            $tmp = $slide->sort_order;
            $slide->update(['sort_order' => $next->sort_order]);
            $next->update(['sort_order' => $tmp]);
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
            $hash = md5(uniqid() . $upload->getClientOriginalName());
            $img = $manager->decodePath($upload->getRealPath());
            $img->save(storage_path("app/public/images/{$hash}.webp"));
            $sizes = ['small' => 150, 'medium' => 400, 'large' => 800];
            foreach ($sizes as $label => $maxDim) {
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
        $slides = Slide::where('slider_id', $this->slider->id)->orderBy('sort_order')->get();
        $pickerImages = Image::latest()->paginate(20, pageName: 'pickerPage');
        return view('livewire.admin.slide-manager', compact('slides', 'pickerImages'));
    }
}
