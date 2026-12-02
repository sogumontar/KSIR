<?php

namespace Tests\Feature;

use App\Livewire\Laundry\EditOrder;
use App\Livewire\Laundry\OrderDetail;
use App\Models\LaundryOrder;
use App\Models\LaundryOrderItem;
use App\Models\LaundryPromo;
use App\Models\LaundryService;
use App\Models\LaundryStoreContributor;
use App\Models\User;
use App\Support\LaundryWhatsapp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LaundryWhatsappNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function makeOwner(): User
    {
        return User::factory()->create([
            'is_admin'     => false,
            'menu_laundry' => true,
        ]);
    }

    private function makeOrderWithPromo(User $owner, ?LaundryPromo $promo = null, float $discount = 0, bool $hasFreeItem = false): LaundryOrder
    {
        $service = LaundryService::create([
            'user_id'    => $owner->id,
            'name'       => 'Deep Cleaning',
            'short_code' => 'SHOES',
            'price'      => 50000,
            'is_active'  => true,
        ]);

        $subtotal = $hasFreeItem ? 100000 : 50000;
        $total    = max(0, $subtotal - $discount);

        $order = LaundryOrder::create([
            'user_id'          => $owner->id,
            'customer_name'    => 'Budi',
            'customer_phone'   => '081234567890',
            'payment_status'   => 'unpaid',
            'delivery_type'    => 'pickup',
            'status'           => 'pending',
            'subtotal'         => $subtotal,
            'discount_amount'  => $discount,
            'total_amount'     => $total,
            'laundry_promo_id' => $promo?->id,
        ]);

        LaundryOrderItem::create([
            'laundry_order_id'      => $order->id,
            'laundry_service_id'    => $service->id,
            'service_name_snapshot' => 'Deep Cleaning',
            'treatment'             => 'Nike AF1',
            'date_in'               => now()->toDateString(),
            'date_estimated_done'   => now()->addDays(2)->toDateString(),
            'price_snapshot'        => 50000,
            'qty'                   => 1,
            'is_free'               => false,
        ]);

        if ($hasFreeItem) {
            LaundryOrderItem::create([
                'laundry_order_id'      => $order->id,
                'laundry_service_id'    => $service->id,
                'service_name_snapshot' => 'Deep Cleaning',
                'treatment'             => 'Vans Old Skool',
                'date_in'               => now()->toDateString(),
                'date_estimated_done'   => now()->addDays(2)->toDateString(),
                'price_snapshot'        => 50000,
                'qty'                   => 1,
                'is_free'               => true,
            ]);
        }

        return $order->fresh(['items.service', 'promo']);
    }

    public function test_marking_order_as_paid_dispatches_whatsapp_event_with_paid_message(): void
    {
        $owner = $this->makeOwner();
        $order = $this->makeOrderWithPromo($owner);

        $component = Livewire::actingAs($owner)
            ->test(OrderDetail::class, ['id' => $order->id])
            ->call('updatePaymentStatus', 'paid')
            ->assertDispatched('open-whatsapp');

        $url = $component->get('whatsappRedirectUrl');
        $this->assertNotNull($url);
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $url);

        $decoded = rawurldecode(explode('?text=', $url, 2)[1]);
        $this->assertStringContainsString('sudah kami terima (LUNAS)', $decoded);
        $this->assertStringContainsString('Status Pembayaran: *LUNAS*', $decoded);
    }

    public function test_updating_status_to_ready_dispatches_whatsapp_pickup_message(): void
    {
        $owner = $this->makeOwner();
        $order = $this->makeOrderWithPromo($owner);

        $component = Livewire::actingAs($owner)
            ->test(OrderDetail::class, ['id' => $order->id])
            ->call('updateStatus', 'ready')
            ->assertDispatched('open-whatsapp');

        $url = $component->get('whatsappRedirectUrl');
        $decoded = rawurldecode(explode('?text=', $url, 2)[1]);
        $this->assertStringContainsString('sudah selesai dikerjakan dan sudah bisa dijemput/diambil', $decoded);
        $this->assertStringContainsString('READY (SIAP DIJEMPUT)', $decoded);
    }

    public function test_updating_status_to_completed_dispatches_whatsapp_thank_you_message(): void
    {
        $owner = $this->makeOwner();
        $order = $this->makeOrderWithPromo($owner);

        $component = Livewire::actingAs($owner)
            ->test(OrderDetail::class, ['id' => $order->id])
            ->call('updateStatus', 'completed')
            ->assertDispatched('open-whatsapp');

        $url = $component->get('whatsappRedirectUrl');
        $decoded = rawurldecode(explode('?text=', $url, 2)[1]);
        $this->assertStringContainsString('Terima kasih banyak sudah menggunakan layanan kami!', $decoded);
        $this->assertStringContainsString('COMPLETED (SELESAI)', $decoded);
    }

    public function test_updating_status_to_processing_does_not_dispatch_whatsapp(): void
    {
        $owner = $this->makeOwner();
        $order = $this->makeOrderWithPromo($owner);

        Livewire::actingAs($owner)
            ->test(OrderDetail::class, ['id' => $order->id])
            ->call('updateStatus', 'processing')
            ->assertNotDispatched('open-whatsapp');
    }

    public function test_percentage_promo_shows_strikethrough_price_and_promo_info(): void
    {
        $owner = $this->makeOwner();
        $promo = LaundryPromo::create([
            'user_id'          => $owner->id,
            'name'             => 'Grand Opening',
            'type'             => 'percentage',
            'discount_percent' => 20,
            'is_active'        => true,
        ]);

        $order   = $this->makeOrderWithPromo($owner, $promo, 10000);
        $message = LaundryWhatsapp::buildMessage($order, LaundryWhatsapp::TYPE_PAID);

        $this->assertStringContainsString('~Rp 50.000~ *Rp 40.000*', $message);
        $this->assertStringContainsString('Promo: *Grand Opening* (Diskon 20% / Hemat Rp 10.000)', $message);
        $this->assertStringContainsString('Total Tagihan: ~Rp 50.000~ *Rp 40.000*', $message);
    }

    public function test_accumulative_promo_shows_strikethrough_free_item_and_promo_info(): void
    {
        $owner = $this->makeOwner();
        $promo = LaundryPromo::create([
            'user_id'       => $owner->id,
            'name'          => 'Beli 1 Gratis 1',
            'type'          => 'accumulative',
            'buy_quantity'  => 2,
            'free_quantity' => 1,
            'is_active'     => true,
        ]);

        $order   = $this->makeOrderWithPromo($owner, $promo, 50000, true);
        $message = LaundryWhatsapp::buildMessage($order, LaundryWhatsapp::TYPE_READY);

        $this->assertStringContainsString('~Rp 50.000~ *GRATIS*', $message);
        $this->assertStringContainsString('Promo: *Beli 1 Gratis 1* (Beli 2 Gratis 1 / Hemat Rp 50.000)', $message);
        $this->assertStringContainsString('Total Tagihan: ~Rp 100.000~ *Rp 50.000*', $message);
    }

    public function test_contributor_quick_updates_in_edit_order_dispatch_whatsapp(): void
    {
        $owner       = $this->makeOwner();
        $contributor = $this->makeOwner();
        LaundryStoreContributor::create([
            'owner_user_id'       => $owner->id,
            'contributor_user_id' => $contributor->id,
            'status'              => 'accepted',
        ]);

        $order = $this->makeOrderWithPromo($owner);

        Livewire::actingAs($contributor)
            ->test(EditOrder::class, ['id' => $order->id])
            ->set('paymentStatus', 'paid')
            ->call('quickUpdatePayment')
            ->assertDispatched('open-whatsapp');

        Livewire::actingAs($contributor)
            ->test(EditOrder::class, ['id' => $order->id])
            ->set('orderStatus', 'ready')
            ->call('quickUpdateStatus')
            ->assertDispatched('open-whatsapp');

        Livewire::actingAs($contributor)
            ->test(EditOrder::class, ['id' => $order->id])
            ->set('orderStatus', 'completed')
            ->call('quickUpdateStatus')
            ->assertDispatched('open-whatsapp');
    }
}
