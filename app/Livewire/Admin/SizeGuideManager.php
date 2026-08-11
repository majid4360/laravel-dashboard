<?php

namespace App\Livewire\Admin;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Image;
use App\Models\SizeGuide;
use App\Models\SizeGuideColumn;
use App\Models\SizeGuideImage;
use App\Models\SizeGuideRow;
use App\Models\SizeGuideValue;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class SizeGuideManager extends Component
{
    use WithFileUploads, WithPagination;

    // list
    public string $search = '';
    public string $filterStatus = '';
    public string $filterGender = '';
    public ?int $previewId = null;

    // form
    public ?int $editingId = null;
    public string $name = '';
    public string $description = '';
    public ?int $brand_id = null;
    public string $gender = 'unisex';
    public string $region = 'international';
    public string $default_unit = 'cm';
    public string $fit_type = 'regular';
    public string $stretch_level = 'none';
    public string $model_information = '';
    public string $fabric_notes = '';
    public string $shrinkage_notes = '';
    public string $washing_notes = '';
    public string $measurement_instructions = '';
    public string $status = 'draft';
    public int $sort_order = 0;
    public array $selectedCategories = [];

    // dynamic grid
    public array $columns = [];
    public array $rows = [];
    public array $values = [];

    // images
    public array $images = [];
    public ?string $pickerTarget = null;
    public $pickerNewUploads = [];

    protected $rules = [
        'name' => 'required|string|max:255',
        'description' => 'nullable|string',
        'gender' => 'required|in:unisex,men,women,kids,girls,boys',
        'region' => 'required|in:international,us,eu,uk,asia,australia',
        'default_unit' => 'required|in:cm,in,mm',
        'status' => 'required|in:active,draft',
    ];

    public function createNew(): void
    {
        $this->resetForm();
        $this->editingId = -1;
        // seed default columns & rows
        $this->columns = [
            ['key' => 'c1', 'name' => 'Size', 'unit' => null, 'description' => ''],
            ['key' => 'c2', 'name' => 'Chest', 'unit' => 'cm', 'description' => ''],
            ['key' => 'c3', 'name' => 'Waist', 'unit' => 'cm', 'description' => ''],
            ['key' => 'c4', 'name' => 'Hip', 'unit' => 'cm', 'description' => ''],
        ];
        $this->rows = collect(['XS', 'S', 'M', 'L', 'XL'])->map(fn ($l, $i) => ['key' => 'r' . ($i + 1), 'label' => $l])->toArray();
        $this->values = [];
        foreach ($this->rows as $r) {
            foreach ($this->columns as $c) {
                $this->values[$r['key']][$c['key']] = '';
            }
        }
    }

    public function edit(int $id): void
    {
        $guide = SizeGuide::with('categories', 'columns', 'rows', 'images')->findOrFail($id);
        $this->editingId = $id;
        $this->name = $guide->name;
        $this->description = $guide->description ?? '';
        $this->brand_id = $guide->brand_id;
        $this->gender = $guide->gender;
        $this->region = $guide->region;
        $this->default_unit = $guide->default_unit;
        $this->fit_type = $guide->fit_type ?? 'regular';
        $this->stretch_level = $guide->stretch_level ?? 'none';
        $this->model_information = $guide->model_information ?? '';
        $this->fabric_notes = $guide->fabric_notes ?? '';
        $this->shrinkage_notes = $guide->shrinkage_notes ?? '';
        $this->washing_notes = $guide->washing_notes ?? '';
        $this->measurement_instructions = $guide->measurement_instructions ?? '';
        $this->status = $guide->status;
        $this->sort_order = $guide->sort_order;
        $this->selectedCategories = $guide->categories->pluck('id')->map(fn ($v) => (string) $v)->toArray();

        $this->columns = $guide->columns->map(fn ($c) => ['key' => 'c' . $c->id, 'name' => $c->name, 'unit' => $c->unit, 'description' => $c->description ?? ''])->toArray();
        $this->rows = $guide->rows->map(fn ($r) => ['key' => 'r' . $r->id, 'label' => $r->label])->toArray();
        $this->values = [];
        foreach ($guide->rows as $row) {
            foreach ($guide->columns as $col) {
                $value = SizeGuideValue::where('row_id', $row->id)->where('column_id', $col->id)->first();
                $this->values['r' . $row->id]['c' . $col->id] = $value?->value ?? '';
            }
        }

        $this->images = $guide->images->pluck('image')->toArray();
    }

    public function resetForm(): void
    {
        $this->name = '';
        $this->description = '';
        $this->brand_id = null;
        $this->gender = 'unisex';
        $this->region = 'international';
        $this->default_unit = 'cm';
        $this->fit_type = 'regular';
        $this->stretch_level = 'none';
        $this->model_information = '';
        $this->fabric_notes = '';
        $this->shrinkage_notes = '';
        $this->washing_notes = '';
        $this->measurement_instructions = '';
        $this->status = 'draft';
        $this->sort_order = 0;
        $this->selectedCategories = [];
        $this->columns = [];
        $this->rows = [];
        $this->values = [];
        $this->images = [];
    }

    public function cancel(): void
    {
        $this->editingId = null;
        $this->previewId = null;
        $this->resetForm();
    }

    public function toggleCategory(int $categoryId): void
    {
        $id = (string) $categoryId;
        if (in_array($id, $this->selectedCategories)) {
            $this->selectedCategories = array_values(array_filter($this->selectedCategories, fn ($v) => $v !== $id));
        } else {
            $this->selectedCategories[] = $id;
        }
    }

    // --- Dynamic columns ---
    public function addColumn(): void
    {
        $key = 'c' . uniqid();
        $this->columns[] = ['key' => $key, 'name' => 'New', 'unit' => $this->default_unit, 'description' => ''];
        foreach ($this->rows as $r) {
            $this->values[$r['key']][$key] = '';
        }
    }

    public function removeColumn(int $index): void
    {
        $col = $this->columns[$index] ?? null;
        if (!$col) return;
        foreach ($this->rows as $r) {
            unset($this->values[$r['key']][$col['key']]);
        }
        unset($this->columns[$index]);
        $this->columns = array_values($this->columns);
    }

    public function moveColumnUp(int $index): void
    {
        if ($index > 0) {
            $tmp = $this->columns[$index];
            $this->columns[$index] = $this->columns[$index - 1];
            $this->columns[$index - 1] = $tmp;
        }
    }

    public function moveColumnDown(int $index): void
    {
        if ($index < count($this->columns) - 1) {
            $tmp = $this->columns[$index];
            $this->columns[$index] = $this->columns[$index + 1];
            $this->columns[$index + 1] = $tmp;
        }
    }

    // --- Dynamic rows ---
    public function addRow(): void
    {
        $key = 'r' . uniqid();
        $this->rows[] = ['key' => $key, 'label' => 'New Size'];
        foreach ($this->columns as $c) {
            $this->values[$key][$c['key']] = '';
        }
    }

    public function duplicateRow(int $index): void
    {
        $row = $this->rows[$index] ?? null;
        if (!$row) return;
        $key = 'r' . uniqid();
        $this->rows[] = ['key' => $key, 'label' => $row['label'] . ' (copy)'];
        foreach ($this->columns as $c) {
            $this->values[$key][$c['key']] = $this->values[$row['key']][$c['key']] ?? '';
        }
    }

    public function removeRow(int $index): void
    {
        $row = $this->rows[$index] ?? null;
        if (!$row) return;
        unset($this->values[$row['key']]);
        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);
    }

    public function moveRowUp(int $index): void
    {
        if ($index > 0) {
            $tmp = $this->rows[$index];
            $this->rows[$index] = $this->rows[$index - 1];
            $this->rows[$index - 1] = $tmp;
        }
    }

    public function moveRowDown(int $index): void
    {
        if ($index < count($this->rows) - 1) {
            $tmp = $this->rows[$index];
            $this->rows[$index] = $this->rows[$index + 1];
            $this->rows[$index + 1] = $tmp;
        }
    }

    // --- Images ---
    public function addImageFromPicker(): void
    {
        $this->pickerTarget = 'image';
        $this->pickerNewUploads = [];
    }

    public function removeImage(int $index): void
    {
        unset($this->images[$index]);
        $this->images = array_values($this->images);
    }

    public function selectImage(string $path): void
    {
        if ($this->pickerTarget === 'image') {
            $this->images[] = $path;
        }
        $this->pickerTarget = null;
        $this->pickerNewUploads = [];
    }

    public function pickerUpload(): void
    {
        $this->validate(['pickerNewUploads.*' => 'image|max:10240']);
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
                'user_id' => auth()->id(),
            ]);
            $this->selectImage("images/{$hash}.webp");
        }
        $this->pickerNewUploads = [];
    }

    // --- Save ---
    public function save(): void
    {
        $this->validate();
        if (count($this->rows) === 0) {
            $this->addError('rows', 'At least one size row is required.');
            return;
        }
        if (count($this->columns) === 0) {
            $this->addError('columns', 'At least one measurement column is required.');
            return;
        }

        $data = [
            'name' => $this->name,
            'description' => $this->description,
            'brand_id' => $this->brand_id ?: null,
            'gender' => $this->gender,
            'region' => $this->region,
            'default_unit' => $this->default_unit,
            'fit_type' => $this->fit_type,
            'stretch_level' => $this->stretch_level,
            'model_information' => $this->model_information,
            'fabric_notes' => $this->fabric_notes,
            'shrinkage_notes' => $this->shrinkage_notes,
            'washing_notes' => $this->washing_notes,
            'measurement_instructions' => $this->measurement_instructions,
            'status' => $this->status,
            'sort_order' => $this->sort_order,
        ];

        if ($this->editingId === -1) {
            $guide = SizeGuide::create($data);
        } else {
            $guide = SizeGuide::findOrFail($this->editingId);
            $guide->update($data);
        }

        $guide->categories()->sync($this->selectedCategories);

        // Rebuild columns
        $guide->columns()->delete();
        $colKeyMap = [];
        foreach ($this->columns as $c) {
            $col = $guide->columns()->create([
                'name' => $c['name'] ?: 'Size',
                'unit' => $c['unit'] ?: $this->default_unit,
                'description' => $c['description'] ?? '',
                'sort_order' => array_search($c, $this->columns, true),
            ]);
            $colKeyMap[$c['key']] = $col->id;
        }

        // Rebuild rows
        $guide->rows()->delete();
        $rowKeyMap = [];
        foreach ($this->rows as $r) {
            $row = $guide->rows()->create([
                'label' => $r['label'],
                'sort_order' => array_search($r, $this->rows, true),
            ]);
            $rowKeyMap[$r['key']] = $row->id;
        }

        // Rebuild values
        foreach ($this->rows as $r) {
            foreach ($this->columns as $c) {
                SizeGuideValue::create([
                    'row_id' => $rowKeyMap[$r['key']],
                    'column_id' => $colKeyMap[$c['key']],
                    'value' => $this->values[$r['key']][$c['key']] ?? '',
                ]);
            }
        }

        // Images
        $guide->images()->delete();
        foreach ($this->images as $i => $img) {
            $guide->images()->create(['image' => $img, 'sort_order' => $i]);
        }

        auth()->user()?->logActivity('size_guide_saved', "Saved size guide: {$guide->name}");
        session()->flash('message', 'Size guide saved.');
        $this->editingId = $guide->id;
    }

    // --- Duplicate ---
    public function duplicate(int $id): void
    {
        $guide = SizeGuide::with('categories', 'columns', 'rows', 'images')->findOrFail($id);
        $copy = SizeGuide::create([
            'name' => $guide->name . ' (Copy)',
            'description' => $guide->description,
            'brand_id' => $guide->brand_id,
            'gender' => $guide->gender,
            'region' => $guide->region,
            'default_unit' => $guide->default_unit,
            'fit_type' => $guide->fit_type,
            'stretch_level' => $guide->stretch_level,
            'model_information' => $guide->model_information,
            'fabric_notes' => $guide->fabric_notes,
            'shrinkage_notes' => $guide->shrinkage_notes,
            'washing_notes' => $guide->washing_notes,
            'measurement_instructions' => $guide->measurement_instructions,
            'status' => 'draft',
            'sort_order' => $guide->sort_order,
        ]);
        $copy->categories()->sync($guide->categories->pluck('id'));
        $colMap = [];
        foreach ($guide->columns as $col) {
            $newCol = $copy->columns()->create(['name' => $col->name, 'unit' => $col->unit, 'description' => $col->description, 'sort_order' => $col->sort_order]);
            $colMap[$col->id] = $newCol->id;
        }
        $rowMap = [];
        foreach ($guide->rows as $row) {
            $newRow = $copy->rows()->create(['label' => $row->label, 'sort_order' => $row->sort_order]);
            $rowMap[$row->id] = $newRow->id;
        }
        foreach ($guide->rows as $row) {
            foreach ($guide->columns as $col) {
                $val = SizeGuideValue::where('row_id', $row->id)->where('column_id', $col->id)->first();
                SizeGuideValue::create(['row_id' => $rowMap[$row->id], 'column_id' => $colMap[$col->id], 'value' => $val?->value ?? '']);
            }
        }
        foreach ($guide->images as $i => $img) {
            $copy->images()->create(['image' => $img->image, 'sort_order' => $i]);
        }
        session()->flash('message', 'Size guide duplicated.');
    }

    public function delete(int $id): void
    {
        SizeGuide::findOrFail($id)->delete();
        session()->flash('message', 'Size guide deleted.');
    }

    // --- Preview ---
    public function preview(int $id): void
    {
        $this->previewId = $id;
    }

    public function closePreview(): void
    {
        $this->previewId = null;
    }

    public function render()
    {
        $guides = SizeGuide::with('categories', 'brand')->withCount('rows')
            ->when($this->search, fn ($q) => $q->where('name', 'like', '%' . $this->search . '%'))
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterGender, fn ($q) => $q->where('gender', $this->filterGender))
            ->latest()->paginate(10);

        $categories = Category::with('parent')->orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();
        $preview = $this->previewId ? SizeGuide::with('categories', 'columns', 'rows.values', 'images')->find($this->previewId) : null;

        return view('livewire.admin.size-guide-manager', compact('guides', 'categories', 'brands', 'preview'));
    }
}
