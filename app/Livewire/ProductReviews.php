<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Review;
use App\Models\ReviewCriterion;
use App\Models\ReviewMedia;
use App\Models\ReviewReport;
use App\Models\ReviewVote;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class ProductReviews extends Component
{
    use WithFileUploads, WithPagination;

    public int $productId;
    public ?Product $product = null;

    // list state
    public string $sort = 'newest';
    public string $filterRating = '';
    public bool $showReport = false;
    public int $reportingReviewId = 0;
    public string $reportReason = '';
    public string $reportNotes = '';

    // form state
    public bool $showForm = false;
    public int $overallRating = 0;
    public string $title = '';
    public string $content = '';
    public string $recommendation = 'recommend';
    public array $criteriaRatings = [];
    public array $criteria = [];
    public array $pros = [];
    public array $cons = [];
    public array $media = [];
    public bool $verifiedPurchase = false;
    public ?string $orderNumber = null;

    public const RECOMMENDATIONS = [
        'recommend' => 'I Recommend This Product',
        'not_recommend' => 'I Do Not Recommend This Product',
        'neutral' => 'Neutral / No Opinion',
    ];

    protected function rules(): array
    {
        return [
            'overallRating' => 'required|integer|min:1|max:5',
            'title' => 'required|string|max:255',
            'content' => 'required|string|min:10|max:3000',
            'media.*' => 'nullable|file|max:10240',
        ];
    }

    public function mount(int $productId): void
    {
        $this->productId = $productId;
        $this->product = Product::with('categories')->find($productId);
        $this->loadCriteria();
        $this->addPro();
        $this->addCon();
    }

    private function loadCriteria(): void
    {
        $categoryIds = $this->product?->categories->pluck('id') ?? collect();

        $criteria = ReviewCriterion::query()
            ->where('status', 'active')
            ->where(function ($q) use ($categoryIds) {
                $q->whereNull('category_id')
                    ->orWhereIn('category_id', $categoryIds);
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $this->criteria = $criteria->map(fn ($c) => [
            'id' => $c->id,
            'name' => $c->name,
            'scale' => $c->scale,
            'type' => $c->type,
            'is_required' => (bool) $c->is_required,
        ])->toArray();

        $this->criteriaRatings = [];
        foreach ($this->criteria as $c) {
            $this->criteriaRatings[$c['id']] = $c['scale'] === 'percent' ? 50 : ($c['scale'] === '10' ? 5 : 3);
        }
    }

    // --- Pros / Cons ---
    public function addPro(): void
    {
        $this->pros[] = '';
    }

    public function removePro(int $index): void
    {
        unset($this->pros[$index]);
        $this->pros = array_values($this->pros);
    }

    public function addCon(): void
    {
        $this->cons[] = '';
    }

    public function removeCon(int $index): void
    {
        unset($this->cons[$index]);
        $this->cons = array_values($this->cons);
    }

    public function movePro(int $index, int $dir): void
    {
        $newIndex = $index + $dir;
        if (isset($this->pros[$newIndex])) {
            $tmp = $this->pros[$index];
            $this->pros[$index] = $this->pros[$newIndex];
            $this->pros[$newIndex] = $tmp;
        }
    }

    public function moveCon(int $index, int $dir): void
    {
        $newIndex = $index + $dir;
        if (isset($this->cons[$newIndex])) {
            $tmp = $this->cons[$index];
            $this->cons[$index] = $this->cons[$newIndex];
            $this->cons[$newIndex] = $tmp;
        }
    }

    // --- Media ---
    public function removeMedia(int $index): void
    {
        unset($this->media[$index]);
        $this->media = array_values($this->media);
    }

    // --- Submit ---
    public function submit(): void
    {
        $this->validate();

        $pros = array_values(array_filter($this->pros, fn ($p) => trim($p) !== ''));
        $cons = array_values(array_filter($this->cons, fn ($c) => trim($c) !== ''));
        $media = array_values(array_filter($this->media));

        // anti-spam basic checks
        $content = strtolower($this->content);
        $blockedWords = ['viagra', 'casino', 'buy now cheap', 'http://', 'https://'];
        if (collect($blockedWords)->contains(fn ($w) => str_contains($content, $w))) {
            $this->addError('content', 'Your review contains content that is not allowed.');
            return;
        }

        $customer = auth()->check()
            ? Customer::where('email', auth()->user()->email)->first()
            : null;

        // purchase verification
        $verified = false;
        $order = null;
        if ($customer) {
            $order = $customer->orders()
                ->whereHas('items', fn ($q) => $q->where('product_id', $this->productId))
                ->latest()
                ->first();
            $verified = (bool) $order;
        }

        $review = Review::create([
            'product_id' => $this->productId,
            'customer_id' => $customer?->id,
            'order_id' => $order?->id,
            'rating' => $this->overallRating,
            'title' => $this->title,
            'content' => $this->content,
            'comment' => $this->content,
            'recommendation' => $this->recommendation,
            'verified_purchase' => $verified,
            'status' => 'pending',
            'approved' => false,
        ]);

        foreach ($this->criteriaRatings as $criteriaId => $rating) {
            if ($rating !== null) {
                $review->criteriaRatings()->create([
                    'criteria_id' => $criteriaId,
                    'rating' => (float) $rating,
                ]);
            }
        }

        foreach ($pros as $i => $text) {
            $review->pros()->create(['text' => $text, 'sort_order' => $i]);
        }
        foreach ($cons as $i => $text) {
            $review->cons()->create(['text' => $text, 'sort_order' => $i]);
        }

        foreach ($media as $i => $upload) {
            $hash = md5(uniqid() . $upload->getClientOriginalName());
            $isVideo = str_starts_with($upload->getMimeType(), 'video/');
            $ext = $isVideo ? 'mp4' : 'webp';
            $path = $upload->storeAs("reviews/{$this->productId}", "{$hash}.{$ext}", 'public');
            $review->media()->create([
                'file_path' => $path,
                'media_type' => $isVideo ? 'video' : 'image',
                'sort_order' => $i,
                'approved' => false,
            ]);
        }

        $this->resetForm();
        session()->flash('productReviewMessage', 'Thank you! Your review has been submitted and is awaiting moderation.');
    }

    private function resetForm(): void
    {
        $this->showForm = false;
        $this->overallRating = 0;
        $this->title = '';
        $this->content = '';
        $this->recommendation = 'recommend';
        $this->pros = [];
        $this->cons = [];
        $this->media = [];
        $this->criteriaRatings = [];
        $this->addPro();
        $this->addCon();
        $this->resetPage();
    }

    // --- Votes ---
    public function vote(int $reviewId, bool $helpful): void
    {
        $existing = ReviewVote::where('review_id', $reviewId)
            ->when(auth()->check(), fn ($q) => $q->where('user_id', auth()->id()))
            ->when(!auth()->check(), fn ($q) => $q->where('ip', request()->ip()))
            ->first();

        if ($existing) {
            return;
        }

        ReviewVote::create([
            'review_id' => $reviewId,
            'user_id' => auth()->id(),
            'ip' => request()->ip(),
            'is_helpful' => $helpful,
        ]);

        $review = Review::find($reviewId);
        if ($review) {
            if ($helpful) {
                $review->increment('helpful_count');
            } else {
                $review->increment('not_helpful_count');
            }
        }
    }

    // --- Report ---
    public function openReport(int $reviewId): void
    {
        $this->reportingReviewId = $reviewId;
        $this->showReport = true;
        $this->reportReason = '';
        $this->reportNotes = '';
    }

    public function closeReport(): void
    {
        $this->showReport = false;
        $this->reportingReviewId = 0;
    }

    public function submitReport(): void
    {
        $this->validate(['reportReason' => 'required|string|max:100']);

        ReviewReport::create([
            'review_id' => $this->reportingReviewId,
            'user_id' => auth()->id(),
            'reason' => $this->reportReason,
            'notes' => $this->reportNotes,
            'status' => 'open',
        ]);

        $this->closeReport();
        session()->flash('productReviewMessage', 'Thank you. This review has been reported for review.');
    }

    public function render()
    {
        $product = $this->product;

        $query = $product->reviews()
            ->where('status', 'approved')
            ->with('customer', 'pros', 'cons', 'approvedMedia');

        switch ($this->sort) {
            case 'rating_desc': $query->orderByDesc('rating'); break;
            case 'rating_asc': $query->orderBy('rating'); break;
            case 'helpful': $query->orderByDesc('helpful_count'); break;
            case 'oldest': $query->orderBy('created_at'); break;
            default: $query->orderByDesc('created_at'); break;
        }

        if ($this->filterRating) {
            $query->where('rating', $this->filterRating);
        }

        $reviews = $query->paginate(5, pageName: 'reviewsPage');

        $allApproved = $product->reviews()->where('status', 'approved');
        $reviewsCount = (clone $allApproved)->count();
        $avgRating = $reviewsCount ? round((clone $allApproved)->avg('rating'), 1) : 0;

        $ratingDistribution = collect(range(1, 5))->mapWithKeys(function ($star) use ($allApproved, $reviewsCount) {
            $count = (clone $allApproved)->where('rating', $star)->count();
            return [$star => $reviewsCount ? round($count / $reviewsCount * 100) : 0];
        });

        // recommendation percentage
        $recCount = (clone $allApproved)->where('recommendation', 'recommend')->count();
        $recommendPercent = $reviewsCount ? round($recCount / $reviewsCount * 100) : 0;

        // criteria breakdown (average per criterion across approved reviews)
        $criteriaBreakdown = collect($this->criteria)->map(function ($c) use ($product) {
            $avg = $product->reviews()
                ->where('status', 'approved')
                ->whereHas('criteriaRatings', fn ($q) => $q->where('criteria_id', $c['id']))
                ->withAvg(['criteriaRatings as c_avg' => fn ($q) => $q->where('criteria_id', $c['id'])], 'rating')
                ->value('c_avg');

            return [
                'id' => $c['id'],
                'name' => $c['name'],
                'scale' => $c['scale'],
                'avg' => $avg ? round((float) $avg, 1) : null,
            ];
        });

        // user's votes to mark already-voted reviews
        $votedReviewIds = ReviewVote::whereHas('review', fn ($q) => $q->where('product_id', $product->id))
            ->where(function ($q) {
                $q->where('user_id', auth()->id());
                if (!auth()->check()) {
                    $q->orWhere('ip', request()->ip());
                }
            })
            ->pluck('review_id');

        return view('livewire.product-reviews', [
            'product' => $product,
            'reviews' => $reviews,
            'reviewsCount' => $reviewsCount,
            'avgRating' => $avgRating,
            'ratingDistribution' => $ratingDistribution,
            'recommendPercent' => $recommendPercent,
            'criteriaBreakdown' => $criteriaBreakdown,
            'votedReviewIds' => $votedReviewIds,
            'recommendations' => self::RECOMMENDATIONS,
            'reportReasons' => [
                'spam' => 'Spam',
                'offensive' => 'Offensive',
                'fake' => 'Fake Review',
                'duplicate' => 'Duplicate',
                'incorrect' => 'Incorrect Information',
            ],
        ]);
    }
}
