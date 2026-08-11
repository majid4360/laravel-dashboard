<?php

namespace App\Livewire\Admin;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatus;
use App\Models\Product;
use App\Services\Orders\OrderService;
use App\Services\Payments\PaymentService;
use Livewire\Component;

class OrderDetail extends Component
{
    public ?Order $order = null;

    public string $activeTab = 'summary';

    // status / shipment
    public string $status = '';
    public string $shippingStatus = '';
    public string $trackingNumber = '';
    public string $trackingCarrier = '';
    public string $trackingUrl = '';
    public string $warehouse = '';
    public string $picker = '';
    public string $packingEmployee = '';
    public string $qualityChecker = '';
    public string $shipmentNumber = '';
    public string $driverName = '';
    public string $driverPhone = '';
    public string $vehicleNumber = '';
    public ?float $packageWeight = null;
    public string $packageDimensions = '';
    public ?float $deliveryCost = null;
    public string $shippingNotes = '';
    public ?string $shipmentDate = null;
    public ?string $estimatedDelivery = null;

    // notes
    public string $adminNotes = '';
    public string $noteBody = '';

    // payment / refund
    public float $refundAmount = 0;
    public string $refundMethod = 'manual';
    public string $refundReason = '';

    // items
    public array $itemQty = [];
    public ?int $addProductId = null;
    public int $addProductQty = 1;
    public string $productSearch = '';

    public function mount(int $id): void
    {
        $this->order = Order::with('customer', 'items', 'payments', 'refunds', 'timeline', 'notes')->findOrFail($id);

        $this->status = $this->order->status;
        $this->shippingStatus = $this->order->shipping_status ?? '';
        $this->trackingNumber = $this->order->tracking_number ?? '';
        $this->trackingCarrier = $this->order->tracking_carrier ?? '';
        $this->trackingUrl = $this->order->tracking_url ?? '';
        $this->warehouse = $this->order->warehouse ?? '';
        $this->picker = $this->order->picker ?? '';
        $this->packingEmployee = $this->order->packing_employee ?? '';
        $this->qualityChecker = $this->order->quality_checker ?? '';
        $this->shipmentNumber = $this->order->shipment_number ?? '';
        $this->driverName = $this->order->driver_name ?? '';
        $this->driverPhone = $this->order->driver_phone ?? '';
        $this->vehicleNumber = $this->order->vehicle_number ?? '';
        $this->packageWeight = $this->order->package_weight !== null ? (float) $this->order->package_weight : null;
        $this->packageDimensions = $this->order->package_dimensions ?? '';
        $this->deliveryCost = $this->order->delivery_cost !== null ? (float) $this->order->delivery_cost : null;
        $this->shippingNotes = $this->order->shipping_notes ?? '';
        $this->shipmentDate = $this->order->shipment_date?->toDateString();
        $this->estimatedDelivery = $this->order->estimated_delivery?->toDateString();
        $this->adminNotes = $this->order->admin_notes ?? '';
        $this->refundAmount = (float) $this->order->total;

        foreach ($this->order->items as $item) {
            $this->itemQty[$item->id] = (int) $item->quantity;
        }
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function updateStatus(OrderService $orders): void
    {
        $orders->transitionStatus($this->order, $this->status, auth()->user());
        $this->order->refresh();
        session()->flash('message', 'Order status updated.');
    }

    public function saveShipment(OrderService $orders): void
    {
        $orders->updateShipment($this->order, [
            'shipping_status' => $this->shippingStatus,
            'warehouse' => $this->warehouse,
            'picker' => $this->picker,
            'packing_employee' => $this->packingEmployee,
            'quality_checker' => $this->qualityChecker,
            'shipment_number' => $this->shipmentNumber,
            'driver_name' => $this->driverName,
            'driver_phone' => $this->driverPhone,
            'vehicle_number' => $this->vehicleNumber,
            'package_weight' => $this->packageWeight,
            'package_dimensions' => $this->packageDimensions,
            'delivery_cost' => $this->deliveryCost,
            'shipping_notes' => $this->shippingNotes,
            'tracking_number' => $this->trackingNumber,
            'tracking_carrier' => $this->trackingCarrier,
            'tracking_url' => $this->trackingUrl,
            'shipment_date' => $this->shipmentDate,
            'estimated_delivery' => $this->estimatedDelivery,
        ], auth()->user());
        $this->order->refresh();
        session()->flash('message', 'Shipment updated.');
    }

    public function saveAdminNotes(OrderService $orders): void
    {
        $this->order->update(['admin_notes' => $this->adminNotes]);
        $orders->addTimeline($this->order, 'order.note', 'Admin notes updated.', 'admin', auth()->id());
        session()->flash('message', 'Notes saved.');
    }

    public function addNote(OrderService $orders): void
    {
        $this->validate(['noteBody' => 'required|string|max:5000']);
        $orders->addNote($this->order, $this->noteBody, auth()->user());
        $this->noteBody = '';
        $this->order->refresh();
    }

    public function verifyPayment(PaymentService $payments): void
    {
        $payments->confirm($this->order, gateway: 'manual');
        $this->order->refresh();
        session()->flash('message', 'Payment verified.');
    }

    public function markPaid(PaymentService $payments): void
    {
        $payments->markPaid($this->order, auth()->user());
        $this->order->refresh();
        session()->flash('message', 'Order marked as paid.');
    }

    public function markUnpaid(PaymentService $payments): void
    {
        $payments->markUnpaid($this->order, auth()->user());
        $this->order->refresh();
        session()->flash('message', 'Order marked as unpaid.');
    }

    public function refund(OrderService $orders): void
    {
        $this->validate([
            'refundAmount' => 'required|numeric|min:0.01|max:' . (float) $this->order->total,
            'refundMethod' => 'required|in:manual,gateway,store_credit',
            'refundReason' => 'nullable|string|max:1000',
        ]);
        [$refund, $order] = $orders->refund($this->order, $this->refundAmount, $this->refundMethod, $this->refundReason, auth()->user());
        $this->order = $order;
        $this->order->refresh();
        session()->flash('message', "Refund of {$refund->amount} processed.");
    }

    public function changeItemQty(OrderService $orders, int $itemId): void
    {
        $qty = max(0, (int) ($this->itemQty[$itemId] ?? 0));
        $item = $this->order->items->firstWhere('id', $itemId);
        if (!$item) {
            return;
        }
        if ($qty <= 0) {
            $orders->removeItem($this->order, $item, auth()->user());
        } else {
            $orders->updateItemQty($this->order, $item, $qty, auth()->user());
        }
        $this->order->refresh();
        $this->itemQty[$itemId] = $qty;
        session()->flash('message', 'Order item updated.');
    }

    public function removeItem(OrderService $orders, int $itemId): void
    {
        $item = $this->order->items->firstWhere('id', $itemId);
        if ($item) {
            $orders->removeItem($this->order, $item, auth()->user());
        }
        $this->order->refresh();
        session()->flash('message', 'Item removed.');
    }

    public function addItem(OrderService $orders): void
    {
        $this->validate([
            'addProductId' => 'required|exists:products,id',
            'addProductQty' => 'required|integer|min:1',
        ]);
        $product = Product::find($this->addProductId);
        $orders->addItem($this->order, $product, $this->addProductQty, user: auth()->user());
        $this->addProductId = null;
        $this->addProductQty = 1;
        $this->order->refresh();
        session()->flash('message', 'Item added to order.');
    }

    public function updatedProductSearch(): void
    {
        $this->addProductId = null;
    }

    public function render()
    {
        $order = $this->order;
        $statuses = OrderStatus::orderBy('sort_order')->get();
        $paidAmount = $order->paidAmount();
        $refundedAmount = $order->refundedAmount();

        $products = $this->productSearch
            ? Product::with('meta')
                ->where('name', 'like', '%' . $this->productSearch . '%')
                ->orWhere('sku', 'like', '%' . $this->productSearch . '%')
                ->limit(15)->get()
            : collect();

        return view('livewire.admin.order-detail', compact('order', 'statuses', 'paidAmount', 'refundedAmount', 'products'));
    }
}
