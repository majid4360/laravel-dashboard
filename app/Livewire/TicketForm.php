<?php

namespace App\Livewire;

use App\Models\Image;
use App\Models\Ticket;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Livewire\Component;
use Livewire\WithFileUploads;

class TicketForm extends Component
{
    use WithFileUploads;

    public string $subject = '';
    public string $request = '';
    public string $email = '';
    public string $phone = '';
    public $upload = null;
    public ?int $product_id = null;
    public ?int $order_id = null;
    public string $priority = 'medium';

    protected $rules = [
        'subject' => 'required|string|max:255',
        'request' => 'required|string|min:10',
        'email' => 'required|email|max:255',
        'phone' => 'nullable|string|max:50',
        'upload' => 'nullable|image|max:10240',
        'priority' => 'required|in:low,medium,high,urgent',
    ];

    public function save()
    {
        $this->validate();

        $imagePath = null;
        if ($this->upload) {
            $manager = new ImageManager(new Driver());
            $hash = md5(uniqid());
            $img = $manager->decodePath($this->upload->getRealPath());
            $img->scaleDown(width: 800);
            $img->save(storage_path("app/public/tickets/{$hash}.webp"));
            $imagePath = "tickets/{$hash}.webp";
        }

        Ticket::create([
            'subject' => $this->subject,
            'request' => $this->request,
            'email' => $this->email,
            'phone' => $this->phone,
            'image' => $imagePath,
            'product_id' => $this->product_id,
            'order_id' => $this->order_id,
            'priority' => $this->priority,
        ]);

        $this->reset(['subject', 'request', 'email', 'phone', 'upload', 'product_id', 'order_id', 'priority']);
        session()->flash('success', 'Your ticket has been submitted. We will get back to you shortly.');
    }

    public function render()
    {
        return view('livewire.ticket-form');
    }
}
