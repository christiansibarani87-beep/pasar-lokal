<?php

namespace Tests\Feature;

use App\Jobs\CancelMidtransTransaction;
use App\Models\Order;
use App\Models\WebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;
use Tests\TestHelpers;

class PaymentTest extends TestCase
{
    use RefreshDatabase, TestHelpers;

    private const KEY = 'SB-Mid-server-test';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.midtrans.server_key' => self::KEY, 'services.midtrans.is_production' => false]);
        Cache::flush();
    }

    private function fakeSnap(): void
    {
        $this->fakeHttp(['app.sandbox.midtrans.com/*' => Http::response(['token' => 'tok-1', 'redirect_url' => 'https://pay.test/snap/abc'], 201), '*' => Http::response([], 200)]);
    }

    /** Payload notifikasi Midtrans yang bertanda tangan benar. */
    private function notif(string $ref, string $status, string $gross, array $extra = []): array
    {
        $statusCode = in_array($status, ['pending'], true) ? '201' : '200';
        $n = array_merge(['order_id' => $ref, 'transaction_status' => $status, 'status_code' => $statusCode, 'gross_amount' => $gross,
            'transaction_id' => 'tx-'.$ref, 'payment_type' => 'bank_transfer', 'fraud_status' => 'accept'], $extra);
        $n['signature_key'] = hash('sha512', $n['order_id'].$n['status_code'].$n['gross_amount'].self::KEY);

        return $n;
    }

    private function paidSetup(): array
    {
        $s = $this->makeSeller(); $b = $this->makeBuyer();
        $p = $this->makeProduct($s, ['stok' => 8, 'harga' => 50000]);
        $o = $this->makeOrder($b, $p, ['jumlah' => 2, 'total_harga' => 100000, 'ongkir' => 15000]);
        $p->decrement('stok', 2);

        return [$s, $b, $p, $o];
    }

    public function test_buyer_initiates_payment_and_link_is_reused(): void
    {
        $this->fakeSnap();
        [, $b, , $o] = $this->paidSetup();

        $res = $this->actingAs($b)->post("/orders/{$o->id}/pay");
        $res->assertRedirect('https://pay.test/snap/abc');
        $o->refresh();
        $this->assertSame('pending', $o->payment_status);
        $this->assertMatchesRegularExpression('/^PL-'.$o->id.'-[A-Z0-9]{8}$/', $o->payment_reference);

        // request ke Midtrans: basic auth server key, nominal = barang + ongkir, item cocok
        Http::assertSent(function ($r) use ($o) {
            return str_contains($r->url(), 'app.sandbox.midtrans.com/snap/v1/transactions')
                && $r->hasHeader('Authorization', 'Basic '.base64_encode(self::KEY.':'))
                && $r['transaction_details']['gross_amount'] === 115000
                && $r['transaction_details']['order_id'] === $o->payment_reference
                && collect($r['item_details'])->sum(fn ($i) => $i['price'] * $i['quantity']) === 115000;
        });

        // klik lagi: tautan lama dipakai ulang, tidak membuat transaksi baru
        $ref = $o->payment_reference;
        $this->actingAs($b)->post("/orders/{$o->id}/pay")->assertRedirect('https://pay.test/snap/abc');
        Http::assertSentCount(1);
        $this->assertSame($ref, $o->fresh()->payment_reference);
    }

    public function test_only_owner_buyer_can_pay_and_not_when_unpayable(): void
    {
        $this->fakeSnap();
        [$s, $b, , $o] = $this->paidSetup();
        $this->actingAs($this->makeBuyer(['email' => 'x@example.com']))->post("/orders/{$o->id}/pay")->assertForbidden();
        $this->actingAs($s)->post("/orders/{$o->id}/pay")->assertForbidden();

        $o->update(['status' => 'Dibatalkan']);
        $this->actingAs($b)->post("/orders/{$o->id}/pay")->assertSessionHas('error');
        $o->update(['status' => 'Menunggu', 'payment_status' => 'paid']);
        $this->actingAs($b)->post("/orders/{$o->id}/pay")->assertSessionHas('error');
        Http::assertNothingSent();
    }

    public function test_payment_disabled_or_gateway_error_is_reported_cleanly(): void
    {
        [, $b, , $o] = $this->paidSetup();
        config(['services.midtrans.server_key' => null]);
        $this->actingAs($b)->post("/orders/{$o->id}/pay")->assertSessionHas('error');

        config(['services.midtrans.server_key' => self::KEY]);
        $this->fakeHttp(['*' => Http::response(['error_messages' => ['x']], 400)]);
        $this->actingAs($b)->post("/orders/{$o->id}/pay")->assertSessionHas('error');
        $this->assertSame('unpaid', $o->fresh()->payment_status);

        $this->fakeHttp(fn () => throw new \RuntimeException('down'));
        $this->actingAs($b)->post("/orders/{$o->id}/pay")->assertSessionHas('error');
    }

    public function test_api_pay_endpoint_returns_envelope(): void
    {
        $this->fakeSnap();
        [, $b, , $o] = $this->paidSetup();
        Sanctum::actingAs($b);
        $this->postJson("/api/orders/{$o->id}/pay")->assertOk()->assertJsonPath('data.redirect_url', 'https://pay.test/snap/abc');
    }

    public function test_webhook_rejects_bad_signature_and_unconfigured(): void
    {
        [, , , $o] = $this->paidSetup();
        $o->update(['payment_reference' => 'PL-1-ABCDEFGH', 'payment_status' => 'pending']);
        $n = $this->notif('PL-1-ABCDEFGH', 'settlement', '115000.00');

        $bad = $n; $bad['signature_key'] = 'palsu';
        $this->postJson('/api/webhooks/midtrans', $bad)->assertStatus(403)->assertJsonPath('success', false);
        $tampered = $n; $tampered['gross_amount'] = '1.00'; // signature tidak cocok dengan nominal baru
        $this->postJson('/api/webhooks/midtrans', $tampered)->assertStatus(403);
        $noSig = $n; unset($noSig['signature_key']);
        $this->postJson('/api/webhooks/midtrans', $noSig)->assertStatus(403);
        $this->assertSame('pending', $o->fresh()->payment_status);

        config(['services.midtrans.server_key' => '']);
        $this->postJson('/api/webhooks/midtrans', $n)->assertStatus(503);
    }

    public function test_settlement_marks_paid_and_is_idempotent(): void
    {
        $this->fakeHttp();
        [, , , $o] = $this->paidSetup();
        $o->update(['payment_reference' => 'PL-9-AAAAAAAA', 'payment_status' => 'pending']);
        $n = $this->notif('PL-9-AAAAAAAA', 'settlement', '115000.00');

        $this->postJson('/api/webhooks/midtrans', $n)->assertOk()->assertJsonPath('data.result', 'updated');
        $o->refresh();
        $this->assertSame('paid', $o->payment_status);
        $this->assertSame('bank_transfer', $o->payment_method);
        $paidAt = $o->paid_at;
        $this->assertNotNull($paidAt);

        // pengiriman ganda: tidak diproses ulang
        $this->travel(5)->minutes();
        $this->postJson('/api/webhooks/midtrans', $n)->assertOk()->assertJsonPath('data.result', 'duplicate');
        $this->assertEquals($paidAt, $o->fresh()->paid_at);
        $this->assertSame(1, WebhookEvent::where('provider', 'midtrans')->count());
    }

    public function test_out_of_order_pending_after_settlement_is_ignored(): void
    {
        $this->fakeHttp();
        [, , , $o] = $this->paidSetup();
        $o->update(['payment_reference' => 'PL-9-BBBBBBBB', 'payment_status' => 'pending']);
        $this->postJson('/api/webhooks/midtrans', $this->notif('PL-9-BBBBBBBB', 'settlement', '115000.00'))->assertOk();
        $this->postJson('/api/webhooks/midtrans', $this->notif('PL-9-BBBBBBBB', 'pending', '115000.00'))->assertOk()->assertJsonPath('data.result', 'ignored');
        $this->assertSame('paid', $o->fresh()->payment_status);
    }

    public function test_amount_mismatch_is_not_applied(): void
    {
        $this->fakeHttp();
        [, , , $o] = $this->paidSetup();
        $o->update(['payment_reference' => 'PL-9-CCCCCCCC', 'payment_status' => 'pending']);
        $this->postJson('/api/webhooks/midtrans', $this->notif('PL-9-CCCCCCCC', 'settlement', '1000.00'))->assertOk()->assertJsonPath('data.result', 'ignored');
        $this->assertSame('pending', $o->fresh()->payment_status);
    }

    public function test_card_capture_challenge_stays_pending_unknown_order_ignored(): void
    {
        $this->fakeHttp();
        [, , , $o] = $this->paidSetup();
        $o->update(['payment_reference' => 'PL-9-DDDDDDDD', 'payment_status' => 'unpaid']);
        $this->postJson('/api/webhooks/midtrans', $this->notif('PL-9-DDDDDDDD', 'capture', '115000.00', ['fraud_status' => 'challenge']))->assertOk();
        $this->assertSame('pending', $o->fresh()->payment_status);
        $this->postJson('/api/webhooks/midtrans', $this->notif('payment_notif_test_xyz', 'settlement', '1.00'))->assertOk()->assertJsonPath('data.result', 'ignored');
    }

    public function test_expiry_cancels_waiting_order_and_restocks(): void
    {
        $this->fakeHttp();
        [, , $p, $o] = $this->paidSetup();
        $this->assertSame(6, $p->fresh()->stok);
        $o->update(['payment_reference' => 'PL-9-EEEEEEEE', 'payment_status' => 'pending']);

        $this->postJson('/api/webhooks/midtrans', $this->notif('PL-9-EEEEEEEE', 'expire', '115000.00'))->assertOk()->assertJsonPath('data.result', 'updated');
        $o->refresh();
        $this->assertSame('expired', $o->payment_status);
        $this->assertSame('Dibatalkan', $o->status);
        $this->assertSame('sistem', $o->dibatalkan_oleh);
        $this->assertSame('Pembayaran kedaluwarsa', $o->alasan_batal);
        $this->assertSame(8, $p->fresh()->stok);
    }

    public function test_expiry_does_not_cancel_order_already_processed_or_deny_does_not_cancel(): void
    {
        $this->fakeHttp();
        [, , $p, $o] = $this->paidSetup();
        $o->update(['payment_reference' => 'PL-9-FFFFFFFF', 'payment_status' => 'pending']);
        $this->postJson('/api/webhooks/midtrans', $this->notif('PL-9-FFFFFFFF', 'deny', '115000.00'))->assertOk();
        $o->refresh();
        $this->assertSame('failed', $o->payment_status);
        $this->assertSame('Menunggu', $o->status);         // masih bisa coba bayar lagi
        $this->assertSame(6, $p->fresh()->stok);

        $o2 = $this->makeOrder($this->makeBuyer(['email' => 'q@example.com']), $p, ['status' => 'Diproses', 'total_harga' => 50000, 'payment_reference' => 'PL-9-GGGGGGGG', 'payment_status' => 'pending']);
        $this->postJson('/api/webhooks/midtrans', $this->notif('PL-9-GGGGGGGG', 'expire', '50000.00'))->assertOk();
        $this->assertSame('Diproses', $o2->fresh()->status); // sudah diproses penjual: tidak dibatalkan otomatis
    }

    public function test_old_attempt_failure_does_not_override_new_attempt_but_old_payment_is_honoured(): void
    {
        $this->fakeHttp();
        [, , , $o] = $this->paidSetup();
        $new = 'PL-'.$o->id.'-NEWNEWNE';
        $old = 'PL-'.$o->id.'-OLDOLDOL';
        $o->update(['payment_reference' => $new, 'payment_status' => 'pending']);

        // kedaluwarsa dari percobaan lama: diabaikan (pesanan tidak dibatalkan)
        $this->postJson('/api/webhooks/midtrans', $this->notif($old, 'expire', '115000.00'))->assertOk()->assertJsonPath('data.result', 'ignored');
        $this->assertSame('pending', $o->fresh()->payment_status);
        $this->assertSame('Menunggu', $o->fresh()->status);

        // pembeli ternyata membayar lewat tautan lama: dana tidak boleh hilang
        $this->postJson('/api/webhooks/midtrans', $this->notif($old, 'settlement', '115000.00'))->assertOk()->assertJsonPath('data.result', 'updated');
        $this->assertSame('paid', $o->fresh()->payment_status);
        $this->assertSame($old, $o->fresh()->payment_reference);
    }

    public function test_payment_after_cancellation_becomes_refund_pending(): void
    {
        $this->fakeHttp();
        [, $b, , $o] = $this->paidSetup();
        $o->update(['payment_reference' => 'PL-9-HHHHHHHH', 'payment_status' => 'pending', 'status' => 'Dibatalkan', 'dibatalkan_oleh' => 'pembeli', 'alasan_batal' => 'x']);
        $this->postJson('/api/webhooks/midtrans', $this->notif('PL-9-HHHHHHHH', 'settlement', '115000.00'))->assertOk();
        $this->assertSame('refund_pending', $o->fresh()->payment_status);
    }

    public function test_cancelling_paid_order_flags_refund_and_pending_triggers_gateway_cancel(): void
    {
        Queue::fake();
        [$s, $b, , $o] = $this->paidSetup();
        $o->update(['payment_status' => 'paid', 'paid_at' => now()]);
        $this->actingAs($s)->patch("/orders/{$o->id}/status", ['status' => 'Dibatalkan', 'alasan_batal' => 'Stok rusak']);
        $this->assertSame('refund_pending', $o->fresh()->payment_status);
        Queue::assertNotPushed(CancelMidtransTransaction::class);

        $o2 = $this->makeOrder($b, $o->product, ['payment_reference' => 'PL-5-ZZZZZZZZ', 'payment_status' => 'pending', 'payment_url' => 'https://pay.test/x']);
        $this->actingAs($b)->patch("/orders/{$o2->id}/cancel", ['alasan_batal' => 'Tidak jadi']);
        Queue::assertPushed(CancelMidtransTransaction::class, fn ($j) => $j->reference === 'PL-5-ZZZZZZZZ');
    }

    public function test_gateway_cancel_job_calls_midtrans(): void
    {
        $this->fakeHttp(['api.sandbox.midtrans.com/*' => Http::response(['status_code' => '200'], 200)]);
        (new CancelMidtransTransaction('PL-5-ZZZZZZZZ'))->handle(app(\App\Services\MidtransService::class));
        Http::assertSent(fn ($r) => str_contains($r->url(), 'api.sandbox.midtrans.com/v2/PL-5-ZZZZZZZZ/cancel'));
    }

    public function test_seller_cannot_process_unpaid_order_when_payment_required(): void
    {
        config(['pasarlokal.payment.required_before_processing' => true]);
        [$s, , , $o] = $this->paidSetup();
        $this->actingAs($s)->patch("/orders/{$o->id}/status", ['status' => 'Diproses'])->assertSessionHas('error');
        $this->assertSame('Menunggu', $o->fresh()->status);
        $o->update(['payment_status' => 'paid']);
        $this->actingAs($s)->patch("/orders/{$o->id}/status", ['status' => 'Diproses'])->assertSessionHas('success');
    }

    public function test_signature_helper_is_timing_safe_and_correct(): void
    {
        $svc = app(\App\Services\MidtransService::class);
        $n = $this->notif('A-1', 'settlement', '100000.00');
        $this->assertTrue($svc->verifySignature($n));
        $n['order_id'] = 'A-2';
        $this->assertFalse($svc->verifySignature($n));
        $this->assertFalse($svc->verifySignature([]));
    }
}
