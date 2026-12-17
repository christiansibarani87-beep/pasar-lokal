<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppMessage;
use App\Models\Order;
use App\Notifications\OrderNotification;
use App\Notifications\WelcomeNotification;
use App\Services\WhatsAppCloudService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
use Tests\TestHelpers;

class NotificationTest extends TestCase
{
    use RefreshDatabase, TestHelpers;

    private function place($buyer, $p, array $o = [])
    {
        return $this->actingAs($buyer)->post("/orders/{$p->id}", array_merge(
            ['nomor_hp' => '081234567890', 'jumlah' => 1, 'alamat' => 'Jl. Merdeka No. 1 Medan', 'kota_tujuan' => 'Medan', 'payment_method' => 'cod', 'whatsapp_opt_in' => 1], $o));
    }

    public function test_new_order_queues_whatsapp_only_for_opted_in_and_never_blocks(): void
    {
        Queue::fake([SendWhatsAppMessage::class]);
        Notification::fake();
        $seller = $this->makeSeller(['whatsapp_phone' => '081111111111', 'whatsapp_opt_in' => true]);
        $p = $this->makeProduct($seller);

        $this->place($this->makeBuyer(), $p)->assertRedirect('/orders');
        Queue::assertPushed(SendWhatsAppMessage::class, 2); // pembeli + penjual
        Queue::assertPushed(SendWhatsAppMessage::class, fn ($j) => $j->to === '081234567890' && str_contains($j->text, 'berhasil dibuat'));

        $this->place($this->makeBuyer(['email' => 'b2@example.com']), $p, ['whatsapp_opt_in' => 0]);
        Queue::assertPushed(SendWhatsAppMessage::class, 3); // hanya penjual (pembeli tidak opt-in)
    }

    public function test_email_is_sent_to_buyer_and_seller_and_can_be_disabled(): void
    {
        Queue::fake([SendWhatsAppMessage::class]);
        Notification::fake();
        $seller = $this->makeSeller();
        $buyer = $this->makeBuyer();
        $p = $this->makeProduct($seller);

        $this->place($buyer, $p, ['whatsapp_opt_in' => 0]);
        Notification::assertSentTo($buyer, OrderNotification::class, fn ($n) => $n->event === 'new_order' && $n->audience === 'buyer');
        Notification::assertSentTo($seller, OrderNotification::class, fn ($n) => $n->event === 'new_order_seller' && $n->audience === 'seller');

        config(['pasarlokal.notifications.email' => false]);
        Notification::fake();
        $this->place($buyer, $p);
        Notification::assertNothingSent();
    }

    public function test_status_changes_notify_buyer_by_email_and_cancel_by_buyer_notifies_seller(): void
    {
        Queue::fake([SendWhatsAppMessage::class]);
        Notification::fake();
        $seller = $this->makeSeller(); $buyer = $this->makeBuyer();
        $o = $this->makeOrder($buyer, $this->makeProduct($seller));

        $this->actingAs($seller)->patch("/orders/{$o->id}/status", ['status' => 'Diproses']);
        Notification::assertSentTo($buyer, OrderNotification::class, fn ($n) => $n->event === 'status');
        $this->actingAs($seller)->patch("/orders/{$o->id}/status", ['status' => 'Dikirim', 'resi' => 'R1']);
        Notification::assertSentTo($buyer, OrderNotification::class, fn ($n) => $n->event === 'shipped');
        $this->actingAs($seller)->patch("/orders/{$o->id}/status", ['status' => 'Selesai']);
        Notification::assertSentTo($buyer, OrderNotification::class, fn ($n) => $n->event === 'delivered');

        $o2 = $this->makeOrder($buyer, $o->product);
        $this->actingAs($buyer)->patch("/orders/{$o2->id}/cancel", ['alasan_batal' => 'Tidak jadi']);
        Notification::assertSentTo($seller, OrderNotification::class, fn ($n) => $n->event === 'cancelled' && $n->audience === 'seller' && $n->note === 'Tidak jadi');
    }

    public function test_mail_content_has_order_number_product_status_and_reason(): void
    {
        $buyer = $this->makeBuyer(['name' => 'Budi']);
        $o = $this->makeOrder($buyer, $this->makeProduct($this->makeSeller(), ['nama_produk' => 'Kopi Gayo']), [
            'varian' => 'Pedas · 250 gr', 'jumlah' => 2, 'total_harga' => 100000, 'ongkir' => 15000,
            'status' => 'Dibatalkan', 'alasan_batal' => 'Salah alamat', 'dibatalkan_oleh' => 'pembeli', 'payment_status' => 'refund_pending',
        ]);

        $cancelled = (new OrderNotification($o->id, 'cancelled', 'Salah alamat'))->toMail($buyer);
        $text = $cancelled->subject.' '.implode(' ', array_map(fn ($l) => is_string($l) ? $l : '', $cancelled->introLines));
        $this->assertStringContainsString("#{$o->id}", $text);
        $this->assertStringContainsString('Kopi Gayo (Pedas · 250 gr)', $text);
        $this->assertStringContainsString('Salah alamat', $text);
        $this->assertStringContainsString('pengembalian dana', $text);

        $new = (new OrderNotification($o->id, 'new_order'))->toMail($buyer);
        $this->assertStringContainsString('Rp 115.000', implode(' ', $new->introLines)); // barang + ongkir
        $this->assertSame('Halo, Budi!', $new->greeting);
    }

    public function test_welcome_email_on_registration(): void
    {
        Notification::fake();
        $this->post('/register', ['name' => 'Baru', 'email' => 'baru@example.com', 'role' => 'seller', 'password' => 'password123', 'password_confirmation' => 'password123'])->assertRedirect();
        $user = \App\Models\User::where('email', 'baru@example.com')->firstOrFail();
        Notification::assertSentTo($user, WelcomeNotification::class);
        $mail = (new WelcomeNotification())->toMail($user);
        $this->assertStringContainsString('toko', implode(' ', $mail->introLines));
    }

    public function test_whatsapp_job_prefers_freeform_then_template_then_retries(): void
    {
        config(['services.whatsapp.token' => 't', 'services.whatsapp.phone_number_id' => '1', 'services.whatsapp.allow_freeform' => true]);
        $wa = app(WhatsAppCloudService::class);

        // 1) pesan biasa berhasil -> satu panggilan
        $this->fakeHttp(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'a']]], 200)]);
        (new SendWhatsAppMessage('081234567890', 'halo', 'tmpl', ['x']))->handle($wa);
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => ($r['type'] ?? null) === 'text');

        // 2) pesan biasa ditolak (di luar 24 jam) -> jatuh ke template
        $this->fakeHttp(function ($request) {
            return ($request['type'] ?? null) === 'text' ? Http::response(['error' => 'window'], 400) : Http::response(['messages' => [['id' => 'b']]], 200);
        });
        (new SendWhatsAppMessage('081234567890', 'halo', 'tmpl', ['x']))->handle($wa);
        Http::assertSentCount(2);
        Http::assertSent(fn ($r) => ($r['type'] ?? null) === 'template' && $r['template']['name'] === 'tmpl');

        // 3) semuanya gagal -> exception agar queue melakukan retry
        $this->fakeHttp(['graph.facebook.com/*' => Http::response(['error' => 'x'], 500)]);
        $this->expectException(\RuntimeException::class);
        (new SendWhatsAppMessage('081234567890', 'halo', null, []))->handle($wa);
    }

    public function test_whatsapp_job_skips_quietly_when_unconfigured_and_declares_retry_policy(): void
    {
        config(['services.whatsapp.token' => null]);
        $this->fakeHttp();
        (new SendWhatsAppMessage('081234567890', 'halo'))->handle(app(WhatsAppCloudService::class));
        Http::assertNothingSent();

        $job = new SendWhatsAppMessage('081234567890', 'halo');
        $this->assertSame(4, $job->tries);
        $this->assertSame([30, 120, 600], $job->backoff());
        $this->assertInstanceOf(\Illuminate\Contracts\Queue\ShouldQueue::class, $job);
        $this->assertTrue($job->afterCommit);
    }

    public function test_order_succeeds_even_if_notification_infrastructure_explodes(): void
    {
        config(['services.whatsapp.token' => 't', 'services.whatsapp.phone_number_id' => '1']);
        $this->fakeHttp(fn () => throw new \RuntimeException('network down'));
        $p = $this->makeProduct($this->makeSeller(['whatsapp_phone' => '0811', 'whatsapp_opt_in' => true]), ['stok' => 5]);

        $this->place($this->makeBuyer(), $p)->assertRedirect('/orders')->assertSessionHas('success');
        $this->assertSame(1, Order::count());
        $this->assertSame(4, $p->fresh()->stok);
    }
}
