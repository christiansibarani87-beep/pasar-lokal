<?php

namespace Tests\Unit;

use App\Http\Responses\ApiResponse;
use App\Models\Order;
use App\Services\GeoService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class OrderRulesTest extends TestCase
{
    private function order(string $status): Order
    {
        return (new Order())->forceFill(['status' => $status]);
    }

    public function test_transition_table_has_no_exit_from_terminal_states(): void
    {
        $this->assertSame([], Order::TRANSITIONS['Selesai']);
        $this->assertSame([], Order::TRANSITIONS['Dibatalkan']);
        foreach (Order::STATUSES as $s) {
            $this->assertArrayHasKey($s, Order::TRANSITIONS, "status $s harus punya aturan transisi");
        }
    }

    #[DataProvider('transitions')]
    public function test_allowed_and_forbidden_transitions(string $from, string $to, bool $allowed): void
    {
        $this->assertSame($allowed, $this->order($from)->canTransitionTo($to));
    }

    public static function transitions(): array
    {
        return [
            'menunggu->diproses' => ['Menunggu', 'Diproses', true],
            'menunggu->dibatalkan' => ['Menunggu', 'Dibatalkan', true],
            'menunggu->dikirim (lompat)' => ['Menunggu', 'Dikirim', false],
            'menunggu->selesai (lompat)' => ['Menunggu', 'Selesai', false],
            'diproses->dikirim' => ['Diproses', 'Dikirim', true],
            'diproses->menunggu (mundur)' => ['Diproses', 'Menunggu', false],
            'dikirim->selesai' => ['Dikirim', 'Selesai', true],
            'dikirim->dibatalkan (sudah jalan)' => ['Dikirim', 'Dibatalkan', false],
            'selesai->dibatalkan' => ['Selesai', 'Dibatalkan', false],
            'dibatalkan->menunggu' => ['Dibatalkan', 'Menunggu', false],
            'dibatalkan->diproses' => ['Dibatalkan', 'Diproses', false],
        ];
    }

    public function test_who_can_cancel_when(): void
    {
        $this->assertTrue($this->order('Menunggu')->canBeCancelledByBuyer());
        foreach (['Diproses', 'Dikirim', 'Selesai', 'Dibatalkan'] as $s) {
            $this->assertFalse($this->order($s)->canBeCancelledByBuyer(), "pembeli tidak boleh batal saat $s");
        }
        $this->assertTrue($this->order('Menunggu')->canBeCancelledBySeller());
        $this->assertTrue($this->order('Diproses')->canBeCancelledBySeller());
        foreach (['Dikirim', 'Selesai', 'Dibatalkan'] as $s) {
            $this->assertFalse($this->order($s)->canBeCancelledBySeller(), "penjual tidak boleh batal saat $s");
        }
    }

    public function test_next_status_skips_cancellation(): void
    {
        $this->assertSame('Diproses', $this->order('Menunggu')->nextStatus());
        $this->assertSame('Dikirim', $this->order('Diproses')->nextStatus());
        $this->assertSame('Selesai', $this->order('Dikirim')->nextStatus());
        $this->assertNull($this->order('Selesai')->nextStatus());
        $this->assertNull($this->order('Dibatalkan')->nextStatus());
    }

    public function test_grand_total_and_payment_helpers(): void
    {
        $o = (new Order())->forceFill(['total_harga' => 100000, 'ongkir' => 15000, 'payment_status' => 'unpaid', 'status' => 'Menunggu']);
        $this->assertSame(115000.0, $o->grand_total);
        $this->assertTrue($o->isPayable());
        $this->assertFalse($o->isPaid());

        $o->payment_status = 'paid';
        $this->assertTrue($o->isPaid());
        $this->assertFalse($o->isPayable());

        $o->forceFill(['payment_status' => 'pending', 'status' => 'Dibatalkan']);
        $this->assertFalse($o->isPayable());
    }

    public function test_haversine_known_distances(): void
    {
        $geo = new GeoService();
        $this->assertEqualsWithDelta(0.0, $geo->haversineKm(3.5, 98.6, 3.5, 98.6), 0.001);
        $this->assertEqualsWithDelta(111.2, $geo->haversineKm(0, 0, 1, 0), 0.5);   // 1 derajat lintang ≈ 111 km
        $this->assertEqualsWithDelta(
            $geo->haversineKm(3.5, 98.6, -6.2, 106.8),
            $geo->haversineKm(-6.2, 106.8, 3.5, 98.6),
            0.0001, 'simetris'
        );
    }
}
