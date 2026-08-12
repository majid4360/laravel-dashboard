<?php

namespace App\Livewire\Admin;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Image;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeTerm;
use App\Models\ProductVariation;
use App\Models\Tag;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class ProductForm extends Component
{
    use WithFileUploads, WithPagination;

    protected string $paginationTheme = 'tailwind';

    public ?Product $product = null;
    public string $activeTab = 'general';

    // Product fields
    public string $name = '';
    public string $slug = '';
    public string $type = 'simple';
    public string $sku = '';
    public string $description = '';
    public string $short_description = '';
    public string $status = 'published';
    public string $visibility = 'catalog';
    public bool $featured = false;
    public ?string $main_image = null;
    public array $gallery = [];
    public ?int $brand_id = null;

    // Meta fields
    public ?string $regular_price = null;
    public ?string $sale_price = null;
    public ?string $sale_price_from = null;
    public ?string $sale_price_to = null;
    public bool $manage_stock = false;
    public string $stock_status = 'instock';
    public ?string $stock_quantity = null;
    public ?string $low_stock_amount = null;
    public bool $sold_individually = false;
    public string $tax_status = 'taxable';
    public ?string $tax_class = null;
    public ?string $weight = null;
    public ?string $length = null;
    public ?string $width = null;
    public ?string $height = null;
    public ?string $purchase_note = null;

    // Relations
    public array $selectedCategories = [];
    public array $selectedTags = [];
    public string $newTagName = '';

    // Attributes & Variations
    public array $attributeSelections = []; // [{attribute_id, term_ids: [], visible, for_variations}]
    public array $variations = [];
    public bool $generateVariations = false;

    // inline add brand / category
    public bool $showAddBrand = false;
    public string $newBrandName = '';
    public bool $showAddCategory = false;
    public string $newCategoryName = '';
    public ?int $newCategoryParentId = null;

    // Downloads
    public array $downloadables = [];

    // image library picker
    public ?string $pickerTarget = null;
    public ?int $pickerPage = 1;
    public $pickerNewUploads = [];
    public ?string $pickerSelected = null;
    public ?int $variationPickerIndex = null;

    // saved summary modal
    // saved modal state is managed via session flash — see save() method
    public array $savedSummary = [];

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:products,slug,' . ($this->product?->id ?? 'NULL') . ',id',
            'type' => 'required|in:simple,variable,grouped,external,downloadable',
            'sku' => 'nullable|string|max:100|unique:products,sku,' . ($this->product?->id ?? 'NULL') . ',id',
            'status' => 'required|in:draft,published',
            'regular_price' => 'nullable|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0',
            'stock_quantity' => 'nullable|numeric|min:0',
            'weight' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'height' => 'nullable|numeric|min:0',
        ];
    }

    public function mount(?int $id = null): void
    {
        if ($id) {
            $this->product = Product::with(['meta', 'categories', 'tags', 'attributeTerms', 'variations', 'downloadables'])->findOrFail($id);
            $this->fillFromProduct();
        }
    }

    private function fillFromProduct(): void
    {
        $p = $this->product;
        $this->name = $p->name;
        $this->slug = $p->slug;
        $this->type = $p->type;
        $this->sku = $p->sku ?? '';
        $this->description = $p->description ?? '';
        $this->short_description = $p->short_description ?? '';
        $this->status = $p->status;
        $this->visibility = $p->visibility;
        $this->featured = $p->featured;
        $this->main_image = $p->main_image;
        $this->gallery = $p->gallery_images ?? [];
        $this->brand_id = $p->brand_id;
        $this->selectedCategories = $p->categories->pluck('id')->map(fn($v) => (string) $v)->toArray();
        $this->selectedTags = $p->tags->pluck('id')->map(fn($v) => (string) $v)->toArray();

        if ($p->meta) {
            $m = $p->meta;
            $this->regular_price = $m->regular_price !== null ? (string) $m->regular_price : null;
            $this->sale_price = $m->sale_price !== null ? (string) $m->sale_price : null;
            $this->sale_price_from = $m->sale_price_from?->format('Y-m-d\TH:i');
            $this->sale_price_to = $m->sale_price_to?->format('Y-m-d\TH:i');
            $this->manage_stock = $m->manage_stock;
            $this->stock_status = $m->stock_status;
            $this->stock_quantity = $m->stock_quantity !== null ? (string) $m->stock_quantity : null;
            $this->low_stock_amount = $m->low_stock_amount !== null ? (string) $m->low_stock_amount : null;
            $this->sold_individually = $m->sold_individually;
            $this->tax_status = $m->tax_status;
            $this->tax_class = $m->tax_class;
            $this->weight = $m->weight !== null ? (string) $m->weight : null;
            $this->length = $m->length !== null ? (string) $m->length : null;
            $this->width = $m->width !== null ? (string) $m->width : null;
            $this->height = $m->height !== null ? (string) $m->height : null;
            $this->purchase_note = $m->purchase_note;
        }

        $this->downloadables = $p->downloadables->map(fn($d) => [
            'id' => $d->id,
            'file_name' => $d->file_name,
            'file_url' => $d->file_url,
            'download_limit' => (string) $d->download_limit,
            'download_expiry' => (string) $d->download_expiry,
        ])->toArray();

        // Load attribute selections
        foreach ($p->attributeTerms->groupBy('pivot.product_attribute_id') as $attrId => $terms) {
            $first = $terms->first();
            $this->attributeSelections[] = [
                'attribute_id' => (string) $attrId,
                'term_ids' => $terms->pluck('id')->map(fn($v) => (string) $v)->toArray(),
                'visible' => $first->pivot->is_visible_on_product_page,
                'for_variations' => $first->pivot->is_used_for_variations,
            ];
        }

        $this->variations = $p->variations->map(fn($v) => [
            'id' => $v->id,
            'sku' => $v->sku ?? '',
            'regular_price' => $v->regular_price !== null ? (string) $v->regular_price : '',
            'sale_price' => $v->sale_price !== null ? (string) $v->sale_price : '',
            'stock_quantity' => $v->stock_quantity !== null ? (string) $v->stock_quantity : '',
            'stock_status' => $v->stock_status,
            'main_image' => $v->main_image,
            'attributes' => $v->attributes ?? [],
            'is_default' => $v->is_default,
        ])->toArray();
    }

    public function updatedName(): void
    {
        if (!$this->product) {
            $this->slug = Str::slug($this->name);
        }
    }

    public function openImagePicker(string $target): void
    {
        $this->pickerTarget = $target;
        $this->pickerSelected = null;
        $this->pickerNewUploads = [];
    }

    public function openVariationImagePicker(int $index): void
    {
        $this->variationPickerIndex = $index;
        $this->pickerTarget = 'variation';
        $this->pickerSelected = null;
        $this->pickerNewUploads = [];
    }

    public function selectImage(string $path): void
    {
        if ($this->pickerTarget === 'main') {
            $this->main_image = $path;
        } elseif ($this->pickerTarget === 'gallery') {
            $this->gallery[] = $path;
        } elseif ($this->pickerTarget === 'variation' && $this->variationPickerIndex !== null) {
            $this->variations[$this->variationPickerIndex]['main_image'] = $path;
        }
        $this->pickerTarget = null;
        $this->pickerSelected = null;
        $this->pickerNewUploads = [];
        $this->variationPickerIndex = null;
    }

    public function pickerSelect(string $path): void
    {
        $this->pickerSelected = $path;
    }

    public function pickerUpload(): void
    {
        $this->validate(['pickerNewUploads.*' => 'image|max:51200']);

        $manager = new ImageManager(new Driver());
        $paths = [];

        foreach ($this->pickerNewUploads as $upload) {
            $originalName = $upload->getClientOriginalName();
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

            $image = Image::create([
                'original_name' => $originalName,
                'filename' => "{$hash}.{$extension}",
                'path' => "{$basePath}.{$extension}",
                'small_path' => $savedPaths['small'] ?? null,
                'medium_path' => $savedPaths['medium'] ?? null,
                'large_path' => $savedPaths['large'] ?? null,
                'size' => $upload->getSize(),
                'mime_type' => 'image/webp',
                'user_id' => \Illuminate\Support\Facades\Auth::id(),
            ]);

            $paths[] = $image->path;
        }

        $this->pickerNewUploads = [];

        if (!empty($paths)) {
            if ($this->pickerTarget === 'gallery') {
                foreach ($paths as $path) {
                    $this->gallery[] = $path;
                }
                $this->pickerSelected = end($paths);
                $this->pickerTarget = null;
            } else {
                $this->pickerSelected = $paths[0];
                $this->selectImage($paths[0]);
            }
        }
    }

    public function removeGalleryImage(int $index): void
    {
        unset($this->gallery[$index]);
        $this->gallery = array_values($this->gallery);
    }

    public function addTag(): void
    {
        if (!$this->newTagName) return;
        $tag = Tag::firstOrCreate(['name' => $this->newTagName], ['slug' => Str::slug($this->newTagName)]);
        if (!in_array((string) $tag->id, $this->selectedTags)) {
            $this->selectedTags[] = (string) $tag->id;
        }
        $this->newTagName = '';
    }

    public function toggleShowAddBrand(): void
    {
        $this->showAddBrand = !$this->showAddBrand;
        $this->newBrandName = '';
    }

    public function addBrandInline(): void
    {
        if (!trim($this->newBrandName)) return;
        $brand = Brand::create(['name' => trim($this->newBrandName)]);
        $this->brand_id = $brand->id;
        $this->showAddBrand = false;
        $this->newBrandName = '';
    }

    public function toggleShowAddCategory(): void
    {
        $this->showAddCategory = !$this->showAddCategory;
        $this->newCategoryName = '';
        $this->newCategoryParentId = null;
    }

    public function addCategoryInline(): void
    {
        if (!trim($this->newCategoryName)) return;
        $category = Category::create([
            'name' => trim($this->newCategoryName),
            'parent_id' => $this->newCategoryParentId ?: null,
        ]);
        $this->selectedCategories[] = (string) $category->id;
        $this->showAddCategory = false;
        $this->newCategoryName = '';
        $this->newCategoryParentId = null;
    }

    public function addDownloadable(): void
    {
        $this->downloadables[] = [
            'file_name' => '',
            'file_url' => '',
            'download_limit' => '0',
            'download_expiry' => '0',
        ];
    }

    public function removeDownloadable(int $index): void
    {
        unset($this->downloadables[$index]);
        $this->downloadables = array_values($this->downloadables);
    }

    public function toggleTag(int $tagId): void
    {
        $id = (string) $tagId;
        if (in_array($id, $this->selectedTags)) {
            $this->selectedTags = array_values(array_filter($this->selectedTags, fn($v) => $v !== $id));
        } else {
            $this->selectedTags[] = $id;
        }
    }

    public function selectAttribute(int $index, string $attributeId): void
    {
        $this->attributeSelections[$index]['attribute_id'] = $attributeId;
        $this->attributeSelections[$index]['term_ids'] = [];
    }

    public function toggleAttrTerm(int $selectionIndex, int $termId): void
    {
        $id = (string) $termId;
        $terms = &$this->attributeSelections[$selectionIndex]['term_ids'];
        if (in_array($id, $terms)) {
            $terms = array_values(array_filter($terms, fn($v) => $v !== $id));
        } else {
            $terms[] = $id;
        }
    }

    public function addAttributeSelection(): void
    {
        $this->attributeSelections[] = [
            'attribute_id' => '',
            'term_ids' => [],
            'visible' => true,
            'for_variations' => false,
        ];
    }

    public function removeAttributeSelection(int $index): void
    {
        unset($this->attributeSelections[$index]);
        $this->attributeSelections = array_values($this->attributeSelections);
    }

    #[On('attribute-manager-updated')]
    public function refreshAttributeOptions(): void
    {
        // AttributeManager created/edited/deleted attributes or terms —
        // re-render so the "Assign Attributes" dropdown + term list stay fresh.
    }

    public function generateVariationsFromAttributes(): void
    {
        $this->generateVariations = true;
        $selectedAttrs = collect($this->attributeSelections)
            ->filter(fn($s) => $s['for_variations'] && $s['attribute_id'] && count($s['term_ids']));

        if ($selectedAttrs->isEmpty()) return;

        $termSets = $selectedAttrs->map(function ($sel) {
            $attr = ProductAttribute::find($sel['attribute_id'], ['*']);
            $terms = ProductAttributeTerm::whereIn('id', $sel['term_ids'], 'and', false)->get();
            return [
                'attr_name' => $attr?->name ?? 'unknown',
                'terms' => $terms->map(fn($t) => ['id' => (string) $t->id, 'name' => $t->name])->toArray(),
            ];
        });

        $combinations = $this->cartesianProduct($termSets->toArray());

        $this->variations = collect($combinations)->map(fn($combo) => [
            'id' => null,
            'sku' => '',
            'regular_price' => '',
            'sale_price' => '',
            'stock_quantity' => '',
            'stock_status' => 'instock',
            'main_image' => null,
            'attributes' => collect($combo)->mapWithKeys(fn($item) => [$item['attr_name'] => $item['name']])->toArray(),
            'is_default' => false,
        ])->toArray();
    }

    private function cartesianProduct(array $sets): array
    {
        if (empty($sets)) return [[]];
        $set = array_shift($sets);
        $rest = $this->cartesianProduct($sets);
        $result = [];
        foreach ($set['terms'] as $term) {
            foreach ($rest as $combo) {
                $result[] = array_merge([['attr_name' => $set['attr_name'], 'name' => $term['name'], 'id' => $term['id']]], $combo);
            }
        }
        return $result;
    }

    public function save()
    {
        $this->validate();

        $data = [
            'type' => $this->type,
            'sku' => $this->sku ?: null,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'short_description' => $this->short_description,
            'status' => $this->status,
            'visibility' => $this->visibility,
            'featured' => $this->featured,
            'main_image' => $this->main_image,
            'gallery_images' => $this->gallery,
            'brand_id' => $this->brand_id ?: null,
            'user_id' => \Illuminate\Support\Facades\Auth::id(),
        ];

        if ($this->product) {
            $oldPrice = $this->product->meta?->regular_price;
            $oldSale = $this->product->meta?->sale_price;
            $oldStatus = $this->product->status;
            $wasPublished = $oldStatus === 'published';
            $this->product->update($data);
        } else {
            $this->product = Product::create($data);
            $oldPrice = null;
            $oldSale = null;
            $wasPublished = false;
        }

        // Save meta
        $this->product->meta()->updateOrCreate(
            ['product_id' => $this->product->id],
            [
                'regular_price' => $this->regular_price !== '' ? $this->regular_price : null,
                'sale_price' => $this->sale_price !== '' ? $this->sale_price : null,
                'sale_price_from' => $this->sale_price_from ?: null,
                'sale_price_to' => $this->sale_price_to ?: null,
                'manage_stock' => $this->manage_stock,
                'stock_status' => $this->stock_status,
                'stock_quantity' => $this->stock_quantity !== '' ? $this->stock_quantity : null,
                'low_stock_amount' => $this->low_stock_amount !== '' ? $this->low_stock_amount : null,
                'sold_individually' => $this->sold_individually,
                'tax_status' => $this->tax_status,
                'tax_class' => $this->tax_class ?: null,
                'weight' => $this->weight !== '' ? $this->weight : null,
                'length' => $this->length !== '' ? $this->length : null,
                'width' => $this->width !== '' ? $this->width : null,
                'height' => $this->height !== '' ? $this->height : null,
                'purchase_note' => $this->purchase_note,
            ]
        );

        // Sync categories
        $this->product->categories()->sync($this->selectedCategories);

        // Trigger push notifications for product events
        try {
            $newPrice = $this->regular_price !== '' ? (float) $this->regular_price : null;
            $newSale = $this->sale_price !== '' ? (float) $this->sale_price : null;
            $effective = $newSale ?? $newPrice;
            $oldEffective = $oldSale ?? $oldPrice;

            $pushData = [
                'product_id' => $this->product->id,
                'product_name' => $this->product->name,
                'product_slug' => $this->product->slug,
                'url' => route('shop.product', $this->product->slug),
                'price' => $newPrice,
                'sale_price' => $newSale,
                'new_price' => $effective,
                'old_price' => $oldEffective,
                'image' => $this->main_image ? \Illuminate\Support\Facades\Storage::url($this->main_image) : null,
            ];

            $push = app(\App\Services\Push\PushService::class);

            // New product published (or draft → published transition)
            $isNew = $this->product->wasRecentlyCreated;
            $justPublished = $this->status === 'published' && ($isNew || $oldStatus !== 'published');
            if ($justPublished) {
                $push->trigger('product.created', $pushData);
            }

            // Price changed
            if ($oldEffective !== null && $effective !== null && $oldEffective != $effective) {
                if ($effective < $oldEffective) {
                    $push->trigger('product.price_decreased', $pushData);
                } else {
                    $push->trigger('product.price_increased', $pushData);
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Push notification trigger failed: ' . $e->getMessage());
        }

        // Sync tags
        $this->product->tags()->sync($this->selectedTags);

        // Sync attribute map
        $this->product->attributeMap()->delete();
        foreach ($this->attributeSelections as $sel) {
            if (!$sel['attribute_id']) continue;
            foreach ($sel['term_ids'] as $termId) {
                $this->product->attributeMap()->create([
                    'product_attribute_id' => $sel['attribute_id'],
                    'product_attribute_term_id' => $termId,
                    'is_visible_on_product_page' => $sel['visible'] ?? true,
                    'is_used_for_variations' => $sel['for_variations'] ?? false,
                ]);
            }
        }

        // Save variations
        if ($this->type === 'variable') {
            $existingIds = $this->product->variations()->pluck('id')->toArray();
            $keptIds = [];
            foreach ($this->variations as $v) {
                if ($v['id']) {
                    $keptIds[] = $v['id'];
                    $variation = ProductVariation::find($v['id'], ['*']);
                    if ($variation) {
                        $variation->update([
                            'sku' => $v['sku'] ?: null,
                            'regular_price' => $v['regular_price'] !== '' ? $v['regular_price'] : null,
                            'sale_price' => $v['sale_price'] !== '' ? $v['sale_price'] : null,
                            'stock_quantity' => $v['stock_quantity'] !== '' ? $v['stock_quantity'] : null,
                            'stock_status' => $v['stock_status'],
                            'main_image' => $v['main_image'] ?? null,
                            'attributes' => $v['attributes'],
                            'is_default' => $v['is_default'] ?? false,
                        ]);
                    }
                } else {
                    $variation = $this->product->variations()->create([
                        'sku' => $v['sku'] ?: null,
                        'regular_price' => $v['regular_price'] !== '' ? $v['regular_price'] : null,
                        'sale_price' => $v['sale_price'] !== '' ? $v['sale_price'] : null,
                        'stock_quantity' => $v['stock_quantity'] !== '' ? $v['stock_quantity'] : null,
                        'stock_status' => $v['stock_status'],
                        'main_image' => $v['main_image'] ?? null,
                        'attributes' => $v['attributes'],
                        'is_default' => $v['is_default'] ?? false,
                    ]);
                    $keptIds[] = $variation->id;
                }
            }
            $toDelete = array_diff($existingIds, $keptIds);
            ProductVariation::whereIn('id', $toDelete, 'and', false)->delete();
        }

        // Save downloadables
        $this->product->downloadables()->delete();
        foreach ($this->downloadables as $d) {
            if ($d['file_name'] || $d['file_url']) {
                $this->product->downloadables()->create([
                    'file_name' => $d['file_name'],
                    'file_url' => $d['file_url'],
                    'download_limit' => (int) ($d['download_limit'] ?? 0),
                    'download_expiry' => (int) ($d['download_expiry'] ?? 0),
                ]);
            }
        }

        $action = $this->product->wasRecentlyCreated ? 'product_created' : 'product_updated';
        $label = $this->product->wasRecentlyCreated ? 'Created' : 'Updated';
        \Illuminate\Support\Facades\Auth::user()?->logActivity($action, "{$label} product: {$this->product->name}");

        $this->syncSeoFromProduct();

        $this->savedSummary = [
            'id' => $this->product->id,
            'name' => $this->product->name,
            'sku' => $this->product->sku,
            'type' => $this->product->type,
            'status' => $this->product->status,
            'price' => $this->regular_price,
            'stock_status' => $this->stock_status,
            'variations_count' => count($this->variations),
            'categories' => Category::whereIn('id', $this->selectedCategories, 'and', false)->pluck('name')->join(', '),
            'is_new' => $this->product->wasRecentlyCreated,
        ];
        // Flash auto-clears after the next request — no stale state
        session()->flash('show_saved_modal', true);
    }

    /**
     * Auto-fill the SEO meta from the general product fields when no
     * custom SEO values have been entered yet.
     */
    private function syncSeoFromProduct(): void
    {
        $seo = $this->product->seo();

        $categoryNames = $this->selectedCategories
            ? Category::whereIn('id', $this->selectedCategories, 'and', false)->pluck('name')->join(', ')
            : '';

        $brandName = Brand::find($this->brand_id, ['*'])?->name;

        $service = app(\App\Services\Seo\SeoService::class);

        $updates = [];

        if (empty($seo->title)) {
            $titleTemplate = \App\Models\SeoSetting::get('product_title_template', 'Buy {product_name} Online {separator} {site_name}');
            $updates['title'] = $service->renderTemplate($titleTemplate, [
                'product_name' => $this->product->name,
                'category' => $categoryNames ?: '',
                'brand' => $brandName ?: '',
                'price' => $this->regular_price !== '' && $this->regular_price !== null ? '$' . $this->regular_price : '',
            ]);
        }

        if (empty($seo->description)) {
            $description = $this->short_description ?: $this->description;
            $updates['description'] = trim(mb_substr(strip_tags((string) $description), 0, 160));
        }

        if (empty($seo->focus_keywords)) {
            $keywords = array_filter([$this->product->name]);
            $updates['focus_keywords'] = array_values($keywords);
        }

        if (empty($seo->canonical_url)) {
            $updates['canonical_url'] = route('shop.product', $this->product->slug);
        }

        if (empty($seo->og_image) && $this->main_image) {
            $updates['og_image'] = \Illuminate\Support\Facades\Storage::url($this->main_image);
        }
        if (empty($seo->twitter_image) && $this->main_image) {
            $updates['twitter_image'] = \Illuminate\Support\Facades\Storage::url($this->main_image);
        }

        if (count($updates)) {
            $seo->update($updates);
        }

        // Recalculate the score with the filled data
        $score = $service->calculateScore(
            $seo->title,
            $seo->description,
            $seo->focus_keywords ?? [],
            $this->description ?? '',
            $this->product->slug,
        );
        $seo->update(['score' => $score['score']]);
    }

    public function render()
    {
        $brands = Brand::where('is_visible', true)->orderBy('name')->get();
        $categories = Category::with('children')->whereNull('parent_id')->orderBy('name')->get();
        $tags = Tag::orderBy('name')->get();
        $attributes = ProductAttribute::with('terms')->orderBy('name')->get();
        $pickerImages = Image::latest('created_at')->paginate(20, ['*'], 'pickerPage');

        return view('livewire.admin.product-form', [
            'brands' => $brands,
            'categories' => $categories,
            'tags' => $tags,
            'attributes' => $attributes,
            'pickerImages' => $pickerImages,
        ]);
    }
}
