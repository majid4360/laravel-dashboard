<?php

namespace App\Livewire\Admin;

use App\Models\Review;
use App\Models\ReviewReport;
use Livewire\Component;
use Livewire\WithPagination;

class ReviewManager extends Component
{
    use WithPagination;

    public string $filterStatus = '';
    public string $filterVerified = '';
    public string $search = '';
    public array $selected = [];
    public bool $selectAll = false;
    public ?int $viewingId = null;
    public ?int $editingId = null;
    public string $reply = '';
    public ?int $reportingId = null;

    public const STATUSES = [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'spam' => 'Spam',
        'hidden' => 'Hidden',
        'flagged' => 'Flagged',
    ];

    public function setStatus(int $id, string $status): void
    {
        Review::findOrFail($id)->update(['status' => $status]);
        session()->flash('message', 'Review status updated.');
    }

    public function toggleFeature(int $id): void
    {
        $review = Review::findOrFail($id);
        $review->update(['featured' => !$review->featured]);
    }

    public function toggleApprovedMedia(int $mediaId): void
    {
        $media = \App\Models\ReviewMedia::findOrFail($mediaId);
        $media->update(['approved' => !$media->approved]);
    }

    public function view(int $id): void
    {
        $this->viewingId = $id;
        $this->editingId = null;
    }

    public function closeView(): void
    {
        $this->viewingId = null;
    }

    public function editReply(int $id): void
    {
        $review = Review::findOrFail($id);
        $this->editingId = $id;
        $this->reply = $review->reply ?? '';
    }

    public function cancelReply(): void
    {
        $this->editingId = null;
        $this->reply = '';
    }

    public function saveReply(): void
    {
        Review::findOrFail($this->editingId)->update(['reply' => $this->reply]);
        $this->cancelReply();
        session()->flash('message', 'Reply saved.');
    }

    public function resolveReport(int $reportId, string $status): void
    {
        ReviewReport::findOrFail($reportId)->update(['status' => $status]);
    }

    public function delete(int $id): void
    {
        Review::findOrFail($id)->delete();
        if ($this->viewingId === $id) {
            $this->viewingId = null;
        }
        session()->flash('message', 'Review deleted.');
    }

    public function toggleSelect(int $id): void
    {
        $this->selected[$id] = !($this->selected[$id] ?? false);
    }

    public function toggleSelectAll(): void
    {
        $ids = $this->reviews()->pluck('reviews.id');
        if ($this->selectAll) {
            $this->selected = [];
            $this->selectAll = false;
        } else {
            $this->selected = $ids->mapWithKeys(fn ($id) => [$id => true])->toArray();
            $this->selectAll = true;
        }
    }

    public function bulkStatus(string $status): void
    {
        $ids = array_keys(array_filter($this->selected ?? []));
        if (count($ids)) {
            Review::whereIn('id', $ids)->update(['status' => $status]);
            $this->selected = [];
            $this->selectAll = false;
            session()->flash('message', count($ids) . ' review(s) updated to ' . self::STATUSES[$status] . '.');
        }
    }

    public function bulkDelete(): void
    {
        $ids = array_keys(array_filter($this->selected ?? []));
        if (count($ids)) {
            Review::whereIn('id', $ids)->delete();
            $this->selected = [];
            $this->selectAll = false;
            session()->flash('message', count($ids) . ' review(s) deleted.');
        }
    }

    private function reviews()
    {
        return Review::with('product', 'customer', 'media', 'pros', 'cons', 'reports', 'openReports')
            ->when($this->filterStatus, fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterVerified !== '', fn ($q) => $q->where('verified_purchase', $this->filterVerified === '1'))
            ->when($this->search, fn ($q) => $q->where(function ($sq) {
                $sq->where('title', 'like', '%' . $this->search . '%')
                    ->orWhere('comment', 'like', '%' . $this->search . '%')
                    ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', '%' . $this->search . '%'))
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', '%' . $this->search . '%'));
            }))
            ->latest();
    }

    public function render()
    {
        $reviews = $this->reviews()->paginate(15);

        $counts = collect(self::STATUSES)->mapWithKeys(fn ($label, $status) => [
            $status => Review::where('status', $status)->count(),
        ]);

        $viewing = $this->viewingId ? Review::with('product', 'customer', 'criteriaRatings.criteria', 'pros', 'cons', 'media', 'reports', 'order')
            ->find($this->viewingId) : null;

        $pendingCount = Review::where('status', 'pending')->count();
        $openReports = ReviewReport::where('status', 'open')->count();

        return view('livewire.admin.review-manager', [
            'reviews' => $reviews,
            'counts' => $counts,
            'viewing' => $viewing,
            'statuses' => self::STATUSES,
            'pendingCount' => $pendingCount,
            'openReports' => $openReports,
        ]);
    }
}
