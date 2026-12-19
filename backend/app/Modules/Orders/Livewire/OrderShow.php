<?php

namespace App\Modules\Orders\Livewire;

use App\Modules\Couriers\Models\Courier;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Services\OrderWorkflow;
use App\Shared\Livewire\Concerns\HasAbilities;
use App\Shared\Livewire\Concerns\Toasts;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/** One website order: route, price, history, and the dispatch actions its status allows. */
#[Title('Sifariş')]
class OrderShow extends Component
{
    use HasAbilities, Toasts, WithFileUploads;

    #[Locked]
    public int $orderId;

    public string $courierId = '';

    public string $note = '';

    public bool $showCancel = false;

    public string $receivedBy = '';

    /** @var TemporaryUploadedFile|null delivery photo */
    public $proof = null;

    public function mount(Order $order): void
    {
        $this->orderId = $order->id;
    }

    protected function abilities(): array
    {
        return ['dispatch' => 'website_order_dispatch', 'cancel' => 'website_order_cancel'];
    }

    private function order(): Order
    {
        return Order::findOrFail($this->orderId);
    }

    public function assign(OrderWorkflow $workflow): void
    {
        $this->authorizeAction('dispatch');
        $this->validate(['courierId' => ['required', 'integer', 'exists:delivery_men,id']], attributes: ['courierId' => 'Kuryer']);
        $workflow->assign($this->order(), Courier::with('user')->findOrFail((int) $this->courierId), auth()->user());
        $this->reset('courierId');
        $this->toast('Kuryer təyin edildi.');
    }

    public function unassign(OrderWorkflow $workflow): void
    {
        $this->authorizeAction('dispatch');
        $workflow->unassign($this->order(), auth()->user(), $this->note ?: null);
        $this->reset('note');
        $this->toast('Sifariş yenidən növbəyə qaytarıldı.');
    }

    public function pickUp(OrderWorkflow $workflow): void
    {
        $this->authorizeAction('dispatch');
        $workflow->pickUp($this->order(), auth()->user());
        $this->toast('Bağlama kuryerdədir.');
    }

    public function deliver(OrderWorkflow $workflow): void
    {
        $this->authorizeAction('dispatch');
        $this->validate([
            'receivedBy' => ['nullable', 'string', 'max:100'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
        ], ['proof.mimes' => 'Yalnız JPG, PNG və ya WEBP şəkil yükləmək olar.', 'proof.mimetypes' => 'Yalnız JPG, PNG və ya WEBP şəkil yükləmək olar.'],
            ['receivedBy' => 'Təhvil alan', 'proof' => 'Təhvil fotosu']);

        $workflow->deliver($this->order(), auth()->user(), $this->receivedBy ?: null, $this->proof);
        $this->reset('receivedBy', 'proof');
        $this->toast('Sifariş çatdırıldı.');
    }

    public function cancel(OrderWorkflow $workflow): void
    {
        $this->authorizeAction('cancel');
        $this->validate(['note' => ['required', 'string', 'max:500']], attributes: ['note' => 'Səbəb']);
        $workflow->cancelByStaff($this->order(), auth()->user(), $this->note);
        $this->reset('note', 'showCancel');
        $this->toast('Sifariş ləğv edildi.');
    }

    public function render()
    {
        $order = Order::with([
            'client', 'courier.user', 'events.courier.user', 'promoCode', 'rating',
            // the point each stop was priced from, so staff can check it on a map
            'stops' => fn ($q) => $q->select('order_stops.*')
                ->selectRaw('ST_Y(location::geometry) as lat, ST_X(location::geometry) as lng'),
        ])->findOrFail($this->orderId);

        return view('orders::order-show', [
            'order' => $order,
            'couriers' => $order->status === OrderStatus::Searching
                ? Courier::query()->with('user:id,name,mobile')->whereHas('user', fn ($u) => $u->where('status', true))->get()->sortBy('user.name')
                : collect(),
        ])->title("Sifariş #{$order->tracking_id}");
    }
}
