<?php

namespace App\Livewire\Admin;

use App\Models\Image;
use App\Models\ProductInformationSection;
use App\Models\SizeGuide;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;

class ProductInfoBuilder extends Component
{
    use WithFileUploads;

    public ?int $productId = null;
    public array $builder = [];

    // image picker for media thumbnails
    public ?string $pickerTarget = null;
    public ?int $pickerSectionIndex = null;
    public ?int $pickerMediaIndex = null;
    public $pickerNewUploads = [];

    public const TYPES = [
        'specifications' => 'Specifications',
        'faq' => 'FAQ Accordion',
        'pros_cons' => 'Pros & Cons',
        'media' => 'Product Media',
        'ratings' => 'Rating Breakdown',
        'review_criteria' => 'Review Criteria',
        'downloads' => 'Downloads',
        'warranty' => 'Warranty',
        'package_contents' => 'Package Contents',
        'size_guide' => 'Size Guide',
        'similar_products' => 'Similar Products',
    ];

    public function mount(?int $productId = null): void
    {
        $this->productId = $productId;
        if ($productId) {
            $this->loadSections();
        }
    }

    private function loadSections(): void
    {
        $sections = ProductInformationSection::with('items', 'media')->where('product_id', $this->productId)->orderBy('sort_order')->get();
        $this->builder = $sections->map(function ($section) {
            return [
                'key' => 's' . $section->id,
                'id' => $section->id,
                'type' => $section->type,
                'title' => $section->title,
                'icon' => $section->icon,
                'sort_order' => $section->sort_order,
                'status' => $section->status,
                'settings' => $section->settings ?? [],
                'items' => $section->items->map(fn ($it) => ['id' => $it->id, 'key' => $it->key ?? '', 'value' => $it->value ?? '', 'data' => $it->data ?? []])->toArray(),
                'media' => $section->media->map(fn ($m) => ['id' => $m->id, 'type' => $m->type ?? 'image', 'title' => $m->title ?? '', 'description' => $m->description ?? '', 'url' => $m->url ?? '', 'file_path' => $m->file_path ?? '', 'thumbnail' => $m->thumbnail ?? ''])->toArray(),
            ];
        })->toArray();
        $this->builder = array_values($this->builder);
    }

    // --- Sections ---
    public function addSection(string $type): void
    {
        $key = 's' . uniqid();
        $this->builder[] = [
            'key' => $key,
            'id' => null,
            'type' => $type,
            'title' => self::TYPES[$type] ?? ucwords(str_replace('_', ' ', $type)),
            'icon' => null,
            'sort_order' => count($this->builder),
            'status' => 'active',
            'settings' => [],
            'items' => [],
            'media' => [],
        ];
        $idx = count($this->builder) - 1;
        if (in_array($type, ['specifications', 'faq', 'ratings', 'review_criteria'])) {
            $this->addItem($idx);
        } elseif ($type === 'package_contents') {
            $this->addItem($idx);
        } elseif ($type === 'pros_cons') {
            $this->builder[$idx]['items'][] = ['id' => null, 'key' => 'pros', 'value' => '', 'data' => []];
            $this->builder[$idx]['items'][] = ['id' => null, 'key' => 'cons', 'value' => '', 'data' => []];
        }
    }

    public function duplicateSection(int $index): void
    {
        $section = $this->builder[$index];
        $copy = $section;
        $copy['key'] = 's' . uniqid();
        $copy['id'] = null;
        $copy['title'] = $section['title'] . ' (copy)';
        $copy['items'] = array_map(fn ($i) => [...$i, 'id' => null], $section['items']);
        $copy['media'] = array_map(fn ($m) => [...$m, 'id' => null], $section['media']);
        $this->builder[] = $copy;
    }

    public function removeSection(int $index): void
    {
        unset($this->builder[$index]);
        $this->builder = array_values($this->builder);
    }

    public function moveSectionUp(int $index): void
    {
        if ($index > 0) {
            $tmp = $this->builder[$index];
            $this->builder[$index] = $this->builder[$index - 1];
            $this->builder[$index - 1] = $tmp;
        }
    }

    public function moveSectionDown(int $index): void
    {
        if ($index < count($this->builder) - 1) {
            $tmp = $this->builder[$index];
            $this->builder[$index] = $this->builder[$index + 1];
            $this->builder[$index + 1] = $tmp;
        }
    }

    public function toggleSection(int $index): void
    {
        $this->builder[$index]['status'] = $this->builder[$index]['status'] === 'active' ? 'hidden' : 'active';
    }

    // --- Items ---
    public function addItem(int $index): void
    {
        $type = $this->builder[$index]['type'];
        $data = ['id' => null, 'key' => '', 'value' => '', 'data' => []];
        if ($type === 'pros_cons') {
            $data['key'] = 'pros';
        }
        $this->builder[$index]['items'][] = $data;
    }

    public function duplicateItem(int $index, int $itemIndex): void
    {
        $this->builder[$index]['items'][] = [...$this->builder[$index]['items'][$itemIndex], 'id' => null];
    }

    public function removeItem(int $index, int $itemIndex): void
    {
        unset($this->builder[$index]['items'][$itemIndex]);
        $this->builder[$index]['items'] = array_values($this->builder[$index]['items']);
    }

    public function moveItemUp(int $index, int $itemIndex): void
    {
        if ($itemIndex > 0) {
            $tmp = $this->builder[$index]['items'][$itemIndex];
            $this->builder[$index]['items'][$itemIndex] = $this->builder[$index]['items'][$itemIndex - 1];
            $this->builder[$index]['items'][$itemIndex - 1] = $tmp;
        }
    }

    public function moveItemDown(int $index, int $itemIndex): void
    {
        if ($itemIndex < count($this->builder[$index]['items']) - 1) {
            $tmp = $this->builder[$index]['items'][$itemIndex];
            $this->builder[$index]['items'][$itemIndex] = $this->builder[$index]['items'][$itemIndex + 1];
            $this->builder[$index]['items'][$itemIndex + 1] = $tmp;
        }
    }

    // --- Media ---
    public function addMedia(int $index): void
    {
        $this->builder[$index]['media'][] = ['id' => null, 'type' => 'youtube', 'title' => '', 'description' => '', 'url' => '', 'file_path' => '', 'thumbnail' => ''];
    }

    public function removeMedia(int $index, int $mediaIndex): void
    {
        unset($this->builder[$index]['media'][$mediaIndex]);
        $this->builder[$index]['media'] = array_values($this->builder[$index]['media']);
    }

    public function openThumbnailPicker(int $sectionIndex, int $mediaIndex): void
    {
        $this->pickerTarget = 'thumbnail';
        $this->pickerSectionIndex = $sectionIndex;
        $this->pickerMediaIndex = $mediaIndex;
        $this->pickerNewUploads = [];
    }

    private function applyThumbnail(int $sectionIndex, int $mediaIndex, string $path): void
    {
        if (isset($this->builder[$sectionIndex]['media'][$mediaIndex])) {
            $this->builder[$sectionIndex]['media'][$mediaIndex]['thumbnail'] = $path;
        }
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
            if ($this->pickerTarget === 'thumbnail') {
                $this->applyThumbnail($this->pickerSectionIndex, $this->pickerMediaIndex, "images/{$hash}.webp");
            }
        }
        $this->pickerNewUploads = [];
        $this->pickerTarget = null;
    }

    public function pickExistingImage(string $path): void
    {
        $sectionIndex = $this->pickerSectionIndex;
        $mediaIndex = $this->pickerMediaIndex;
        if ($sectionIndex !== null && $mediaIndex !== null) {
            $this->builder[$sectionIndex]['media'][$mediaIndex]['thumbnail'] = $path;
        }
        $this->pickerTarget = null;
        $this->pickerMediaIndex = null;
    }

    // --- Save ---
    public function save(): void
    {
        if (!$this->productId) return;

        DB::transaction(function () {
            ProductInformationSection::where('product_id', '=', $this->productId, 'and')->delete();

            foreach ($this->builder as $si => $section) {
                if (empty(trim($section['title'] ?? ''))) continue;
                $item = ProductInformationSection::create([
                    'product_id' => $this->productId,
                    'type' => $section['type'],
                    'title' => $section['title'],
                    'icon' => $section['icon'] ?? null,
                    'sort_order' => $si,
                    'status' => $section['status'],
                    'settings' => $section['settings'] ?? [],
                ]);

                foreach ($section['items'] as $ii => $it) {
                    $item->items()->create([
                        'key' => $it['key'] ?? '',
                        'value' => $it['value'] ?? '',
                        'data' => $it['data'] ?? [],
                        'sort_order' => $ii,
                    ]);
                }

                foreach ($section['media'] as $mi => $m) {
                    $item->media()->create([
                        'type' => $m['type'] ?? 'image',
                        'title' => $m['title'] ?? '',
                        'description' => $m['description'] ?? '',
                        'url' => $m['url'] ?? '',
                        'file_path' => $m['file_path'] ?? '',
                        'thumbnail' => $m['thumbnail'] ?? '',
                        'sort_order' => $mi,
                    ]);
                }
            }
        });

        session()->flash('message', 'Product content builder saved.');
    }

    public function render()
    {
        $sizeGuides = SizeGuide::where('status', '=', 'active', 'and')->orderBy('name')->get();
        return view('livewire.admin.product-info-builder', ['sizeGuides' => $sizeGuides, 'typeLabels' => self::TYPES]);
    }
}