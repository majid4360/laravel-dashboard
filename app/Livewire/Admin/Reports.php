<?php

namespace App\Livewire\Admin;

use App\Services\Reports\ReportsService;
use Livewire\Component;

class Reports extends Component
{
    public string $period = 'this_month';
    public string $statusFilter = '';
    public string $granularity = 'daily';
    public ?string $fromDate = null;
    public ?string $toDate = null;

    public array $overview = [];
    public array $series = [];
    public array $trend = [];
    public array $statusBreakdown = [];
    public array $topProducts = [];
    public array $categories = [];
    public array $payments = [];
    public array $shipping = [];
    public array $customers = [];
    public array $inventory = [];
    public array $reviews = [];
    public array $coupons = [];
    public array $targetInfo = [];
    public array $finance = [];
    public array $traffic = [];
    public array $forecast = [];
    public array $expenses = [];

    public string $expenseName = '';
    public string $expenseCategory = '';
    public ?float $expenseAmount = null;
    public string $expenseDate = '';

    public function mount(): void
    {
        $this->load();
    }

    public function updatedPeriod(): void
    {
        if ($this->period === 'custom') {
            $this->fromDate ??= now()->subDays(29)->toDateString();
            $this->toDate ??= now()->toDateString();
        }
        $this->load();
    }

    public function updatedFromDate(): void
    {
        $this->load();
    }

    public function updatedToDate(): void
    {
        $this->load();
    }

    public function updatedStatusFilter(): void
    {
        $this->load();
    }

    public function updatedGranularity(): void
    {
        $this->load();
    }

    public function setPeriod(string $period): void
    {
        $this->period = $period;
        $this->load();
    }

    public function exportUrl(): string
    {
        return route('reports.export', [
            'period' => $this->period,
            'status' => $this->statusFilter,
            'from' => $this->period === 'custom' ? $this->fromDate : null,
            'to' => $this->period === 'custom' ? $this->toDate : null,
        ]);
    }

    public function load(): void
    {
        $service = app(ReportsService::class);
        $period = $this->period === 'custom'
            ? $service->period('custom', $this->fromDate ?: now()->subDays(29)->toDateString(), $this->toDate ?: now()->toDateString())
            : $service->period($this->period);

        $this->overview = $service->overview($period, $this->statusFilter);
        $this->series = $service->monthlySeries();
        $this->trend = $service->trend($period, $this->granularity);
        $this->statusBreakdown = $service->statusBreakdown($period)->toArray();
        $this->topProducts = $service->topProducts($period)->toArray();
        $this->categories = $service->categoryPerformance($period)->toArray();
        $this->payments = $service->paymentBreakdown($period)->toArray();
        $this->shipping = $service->shippingBreakdown($period)->toArray();
        $this->customers = $service->customerSummary($period);
        $this->inventory = $service->inventorySummary();
        $this->reviews = $service->reviewSummary();
        $this->coupons = $service->couponSummary();
        $this->targetInfo = $service->targetInfo();
        $this->finance = $service->financeStats($period);
        $this->traffic = $service->trafficStats($period);
        $this->forecast = $service->forecast();
        $this->expenses = \App\Models\Expense::whereBetween('expense_date', [$period['from'], $period['to']])
            ->orderByDesc('expense_date')->limit(20)->get()->toArray();

        $this->dispatch('reports-updated', period: $period['label']);
    }

    public function addExpense(): void
    {
        $this->validate([
            'expenseName' => 'required|string|max:255',
            'expenseAmount' => 'required|numeric|min:0.01',
            'expenseDate' => 'required|date',
            'expenseCategory' => 'nullable|string|max:100',
        ]);

        \App\Models\Expense::create([
            'name' => $this->expenseName,
            'category' => $this->expenseCategory ?: null,
            'amount' => $this->expenseAmount,
            'expense_date' => $this->expenseDate,
            'created_by' => auth()->id(),
        ]);

        $this->expenseName = '';
        $this->expenseAmount = null;
        $this->load();
        session()->flash('message', 'Expense recorded.');
    }

    public function deleteExpense(int $id): void
    {
        \App\Models\Expense::where('id', $id)->delete();
        $this->load();
        session()->flash('message', 'Expense deleted.');
    }

    public function render()
    {
        return view('livewire.admin.reports', [
            'periods' => ReportsService::PERIODS,
        ]);
    }
}
