<?php

namespace App\Livewire\Admin;

use App\Models\Image;
use App\Models\Story;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class StoryManager extends Component
{
    use WithFileUploads, WithPagination;

    public ?Story $editing = null;
    public string $name = '';
    public string $description = '';
    public ?string $image = null;
    public $upload = null;
    public string $link = '';
    public bool $show_on_desktop = true;
    public bool $show_on_mobile = true;
    public string $status = 'active';

    // image picker
    public ?string $pickerTarget = null;
    public $pickerNewUploads = [];
    public ?string $pickerSelected = null;
    public ?int $pickerPage = 1;

    protected $rules = [
        'name' => 'required|string|max:255',
        'description' => 'nullable|string|max:5000',
        'link' => 'nullable|string|max:500',
        'show_on_desktop' => 'boolean',
        'show_on_mobile' => 'boolean',
        'status' => 'required|in:active,inactive',
    ];

    public function createNew(): void
    {
        $this->cancel();
        $this->editing = new Story();
    }

    public function edit(int $id): void
    {
        $this->editing = Story::findOrFail($id);
        $this->name = $this->editing->name;
        $this->description = $this->editing->description ?? '';
        $this->image = $this->editing->image;
        $this->link = $this->editing->link ?? '';
        $this->show_on_desktop = $this->editing->show_on_desktop;
        $this->show_on_mobile = $this->editing->show_on_mobile;
        $this->status = $this->editing->status;
    }

    public function cancel(): void
    {
        $this->editing = null;
        $this->name = '';
        $this->description = '';
        $this->image = null;
        $this->upload = null;
        $this->link = '';
        $this->show_on_desktop = true;
        $this->show_on_mobile = true;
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
            $img->scaleDown(width: 400, height: 600);
            $img->save(storage_path("app/public/stories/{$hash}.webp"));
            $this->image = "stories/{$hash}.webp";
            $this->upload = null;
        }

        $data = [
            'name' => $this->name,
            'description' => $this->description,
            'image' => $this->image,
            'link' => $this->link,
            'show_on_desktop' => $this->show_on_desktop,
            'show_on_mobile' => $this->show_on_mobile,
            'status' => $this->status,
        ];

        if ($this->editing && $this->editing->exists) {
            $this->editing->update($data);
            session()->flash('message', 'Story updated.');
        } else {
            $maxOrder = Story::max('sort_order') ?? 0;
            $data['sort_order'] = $maxOrder + 1;
            Story::create($data);
            session()->flash('message', 'Story created.');
        }

        $this->cancel();
    }

    public function delete(int $id): void
    {
        Story::findOrFail($id)->delete();
        session()->flash('message', 'Story deleted.');
    }

    public function moveUp(int $id): void
    {
        $story = Story::findOrFail($id);
        $prev = Story::where('sort_order', '<', $story->sort_order)->orderByDesc('sort_order')->first();
        if ($prev) {
            $tmp = $story->sort_order;
            $story->update(['sort_order' => $prev->sort_order]);
            $prev->update(['sort_order' => $tmp]);
        }
    }

    public function moveDown(int $id): void
    {
        $story = Story::findOrFail($id);
        $next = Story::where('sort_order', '>', $story->sort_order)->orderBy('sort_order')->first();
        if ($next) {
            $tmp = $story->sort_order;
            $story->update(['sort_order' => $next->sort_order]);
            $next->update(['sort_order' => $tmp]);
        }
    }

    public function selectImage(string $path): void
    {
        $this->image = $path;
        $this->upload = null;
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
        $stories = Story::latest()->paginate(15);
        $pickerImages = Image::latest()->paginate(20, pageName: 'pickerPage');
        return view('livewire.admin.story-manager', compact('stories', 'pickerImages'));
    }
}
