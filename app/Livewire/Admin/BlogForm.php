<?php

namespace App\Livewire\Admin;

use App\Models\Image;
use App\Models\Post;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class BlogForm extends Component
{
    use WithFileUploads, WithPagination;

    public ?Post $post = null;
    public string $title = '';
    public string $slug = '';
    public string $content = '';
    public string $excerpt = '';
    public string $status = 'draft';

    // meta
    public ?string $featuredImage = null;
    public ?string $seoTitle = null;
    public string $allowComments = '1';

    // image picker
    public ?string $pickerTarget = null;
    public $pickerNewUploads = [];
    public ?string $pickerSelected = null;
    public ?int $pickerPage = 1;

    protected function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:posts,slug,' . ($this->post?->id ?? 'NULL') . ',id',
            'content' => 'nullable|string',
            'excerpt' => 'nullable|string|max:500',
            'status' => 'required|in:draft,published',
            'seoTitle' => 'nullable|string|max:255',
        ];
    }

    public function mount(?int $id = null): void
    {
        if ($id) {
            $this->post = Post::with('meta')->findOrFail($id);
            $this->title = $this->post->title;
            $this->slug = $this->post->slug;
            $this->content = $this->post->content ?? '';
            $this->excerpt = $this->post->excerpt ?? '';
            $this->status = $this->post->status;
            $this->featuredImage = $this->post->getMeta('_featured_image_url');
            $this->seoTitle = $this->post->getMeta('_seo_title');
            $this->allowComments = $this->post->getMeta('_allow_comments', '1');
        }
    }

    public function updatedTitle(): void
    {
        if (!$this->post) {
            $this->slug = Str::slug($this->title);
        }
    }

    public function save()
    {
        $this->validate();

        $data = [
            'title' => $this->title,
            'slug' => $this->slug,
            'content' => $this->content,
            'excerpt' => $this->excerpt,
            'status' => $this->status,
            'user_id' => auth()->id(),
        ];

        if ($this->status === 'published' && !$this->post?->published_at) {
            $data['published_at'] = now();
        }

        if ($this->post) {
            $this->post->update($data);
        } else {
            $this->post = Post::create($data);
        }

        $this->post->setMeta('_featured_image_url', $this->featuredImage);
        $this->post->setMeta('_seo_title', $this->seoTitle);
        $this->post->setMeta('_allow_comments', $this->allowComments);

        $action = $this->post->wasRecentlyCreated ? 'post_created' : 'post_updated';
        $label = $this->post->wasRecentlyCreated ? 'Created' : 'Updated';
        auth()->user()?->logActivity($action, "{$label} post: {$this->post->title}");

        session()->flash('message', 'Post saved successfully.');
    }

    public function selectImage(string $path): void
    {
        if ($this->pickerTarget === 'featured') {
            $this->featuredImage = $path;
        }
        $this->pickerTarget = null;
        $this->pickerSelected = null;
        $this->pickerNewUploads = [];
    }

    public function pickerUpload(): void
    {
        $this->validate(['pickerNewUploads.*' => 'image|max:51200']);

        $manager = new ImageManager(new Driver());

        foreach ($this->pickerNewUploads as $upload) {
            $originalName = $upload->getClientOriginalName();
            $filename = pathinfo($originalName, PATHINFO_FILENAME);
            $hash = md5(uniqid() . $filename);
            $basePath = "images/{$hash}.webp";

            $img = $manager->decodePath($upload->getRealPath());
            $img->save(storage_path("app/public/{$basePath}"));

            $sizes = ['small' => 150, 'medium' => 400, 'large' => 800];
            foreach ($sizes as $label => $maxDim) {
                $resized = $manager->decodePath($upload->getRealPath());
                $resized->scaleDown(width: $maxDim, height: $maxDim);
                $resized->save(storage_path("app/public/images/{$hash}_{$label}.webp"));
            }

            $image = Image::create([
                'original_name' => $originalName,
                'filename' => "{$hash}.webp",
                'path' => $basePath,
                'size' => $upload->getSize(),
                'mime_type' => 'image/webp',
                'user_id' => auth()->id(),
            ]);

            $this->selectImage($image->path);
        }

        $this->pickerNewUploads = [];
    }

    public function render()
    {
        $pickerImages = Image::latest()->paginate(20, pageName: 'pickerPage');
        return view('livewire.admin.blog-form', compact('pickerImages'));
    }
}
