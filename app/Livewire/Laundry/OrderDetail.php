<?php

namespace App\Livewire\Laundry;

use App\Models\LaundryOrder;
use App\Support\LaundryWhatsapp;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.user')]
#[Title('Order Detail - Laundry - Inventory Pro')]
class OrderDetail extends Component
{
    use WithFileUploads;

    public LaundryOrder $order;
    public $photoAfter;
    public ?string $whatsappRedirectUrl = null;
    public ?string $whatsappRedirectLabel = null;

    public function mount($id)
    {
        $this->order = LaundryOrder::with(['items.service', 'promo'])
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        if (session()->has('whatsapp_url')) {
            $this->whatsappRedirectUrl   = session('whatsapp_url');
            $this->whatsappRedirectLabel = session('whatsapp_label', 'Kirim Notifikasi WhatsApp');
        }
    }

    public function updateStatus($newStatus)
    {
        if (in_array($newStatus, ['pending', 'processing', 'ready', 'completed', 'cancelled'])) {
            $this->order->update(['status' => $newStatus]);
            $this->order->refresh();
            $this->order->load(['items.service', 'promo']);
            session()->flash('message', "Order status updated to $newStatus.");

            if ($newStatus === 'ready') {
                $this->triggerWhatsapp(LaundryWhatsapp::TYPE_READY, 'Kirim Pesan WA: Pesanan Siap Dijemput');
            } elseif ($newStatus === 'completed') {
                $this->triggerWhatsapp(LaundryWhatsapp::TYPE_COMPLETED, 'Kirim Pesan WA: Terima Kasih');
            }
        }
    }

    public function updatePaymentStatus($newStatus)
    {
        if (in_array($newStatus, ['paid', 'unpaid'])) {
            $this->order->update(['payment_status' => $newStatus]);
            $this->order->refresh();
            $this->order->load(['items.service', 'promo']);
            session()->flash('message', "Payment status updated to $newStatus.");

            if ($newStatus === 'paid') {
                $this->triggerWhatsapp(LaundryWhatsapp::TYPE_PAID, 'Kirim Pesan WA: Pembayaran Diterima (LUNAS)');
            }
        }
    }

    private function triggerWhatsapp(string $type, string $label): void
    {
        $url = LaundryWhatsapp::buildUrl($this->order, $type);
        if (!$url) {
            return;
        }

        $this->whatsappRedirectUrl   = $url;
        $this->whatsappRedirectLabel = $label;
        $this->dispatch('open-whatsapp', url: $url);
    }

    public function dismissWhatsappBanner(): void
    {
        $this->whatsappRedirectUrl   = null;
        $this->whatsappRedirectLabel = null;
    }

    public function uploadPhotoAfter()
    {
        $this->validate([
            'photoAfter' => 'required|image|max:5120',
        ]);

        $path = $this->photoAfter->store('laundry/orders/after', 'public');
        $this->order->update(['photo_after' => $path]);
        $this->photoAfter = null;

        session()->flash('message', 'After condition photo uploaded successfully.');
    }

    public function getWhatsappLink(): string
    {
        return LaundryWhatsapp::buildUrl($this->order, LaundryWhatsapp::TYPE_DEFAULT) ?? '#';
    }

    public function deleteOrder()
    {
        $this->order->delete();
        session()->flash('status_message', 'Order ' . $this->order->order_code . ' deleted successfully.');
        return redirect()->route('laundry.dashboard');
    }

    public function render()
    {
        return view('livewire.laundry.order-detail');
    }
}
