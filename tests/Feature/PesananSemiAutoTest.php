<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\StockAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Aksi baris halaman Pesanan (Cetak, Lunasi, Batalkan) yang semi-otomatis:
 * konfirmasi ringan di sisi klien, transisi & audit tetap divalidasi server,
 * lalu ringkasan/badge/filter disegarkan ulang lewat redirect.
 */
class PesananSemiAutoTest extends TestCase
{
    use RefreshDatabase;

    public function test_tombol_cetak_lunasi_dan_batalkan_membuka_modal_konfirmasi(): void
    {
        Order::factory()->create([
            'status' => OrderStatus::Ordered,
            'notes' => 'Cetak dua sisi',
        ]);
        Order::factory()->create([
            'status' => OrderStatus::Printed,
            'payment_status' => PaymentStatus::Unpaid,
        ]);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/pesanan')
            ->assertOk()
            // modal konfirmasi bersama tersedia di halaman
            ->assertSee('id="orderConfirm"', false)
            ->assertSee('id="orderConfirmReason"', false)
            ->assertSee('id="orderConfirmSubmit"', false)
            ->assertSee('onclick="return openOrderConfirm(this)"', false)
            // Cetak: konfirmasi ringan + catatan khusus pesanan ikut ditampilkan
            ->assertSee('data-confirm-title="Cetak Pesanan"', false)
            ->assertSee('data-confirm-reason="0"', false)
            ->assertSee('data-confirm-note="Cetak dua sisi"', false)
            // Lunasi: konfirmasi agar tidak kepencet
            ->assertSee('data-confirm-title="Lunasi Pesanan"', false)
            // Batalkan: konfirmasi + alasan wajib
            ->assertSee('data-confirm-title="Batalkan Pesanan"', false)
            ->assertSee('data-confirm-reason="1"', false)
            ->assertSee('name="cancelled_reason"', false);
    }

    public function test_cetak_memperbarui_status_antrean_dan_mempersiapkan_slip_cetak(): void
    {
        $order = Order::factory()->create([
            'code' => 'HMK-CETAK01',
            'status' => OrderStatus::Ordered,
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'quantity' => 2,
            'unit_price' => 25000,
        ]);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->patch(route('orders.status', $order), ['status' => 'printed'])
            ->assertRedirect();

        $fresh = $order->fresh();
        $this->assertSame(OrderStatus::Printed, $fresh->status);
        $this->assertNotNull($fresh->printed_at);

        $this->get('/pesanan')
            ->assertOk()
            ->assertSee('id="printSlip"', false)
            ->assertSee('Slip Cetak Berkas', false)
            ->assertSee('window.print()', false)
            ->assertSee('Pesanan HMK-CETAK01 masuk tahap cetak', false)
            ->assertSee('Perlu Dicetak (1)', false)
            ->assertSee('Semua (1)', false);

        // flash sekali pakai: muat ulang tidak membuka dialog cetak lagi
        $this->get('/pesanan')
            ->assertOk()
            ->assertDontSee('id="printSlip"', false);
    }

    public function test_slip_cetak_tidak_disiapkan_untuk_aksi_lain(): void
    {
        $dibatalkan = Order::factory()->create(['status' => OrderStatus::Ordered]);
        $dicetak = Order::factory()->create(['status' => OrderStatus::Printed]);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->patch(route('orders.status', $dibatalkan), [
                'status' => 'cancelled',
                'cancelled_reason' => 'Mahasiswa membatalkan pesanan.',
            ])
            ->assertRedirect();

        $this->get('/pesanan')
            ->assertOk()
            ->assertDontSee('id="printSlip"', false)
            ->assertSee('Pesanan dibatalkan.', false);

        // printed -> ready (siapkan rak) juga tidak memicu cetak
        $this->patch(route('orders.status', $dicetak), ['status' => 'ready'])
            ->assertRedirect();

        $this->get('/pesanan')
            ->assertOk()
            ->assertDontSee('id="printSlip"', false);
    }

    public function test_lunasi_memperbarui_badge_dan_menyesuaikan_tombol_serah_terima(): void
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::Ready,
            'payment_status' => PaymentStatus::Unpaid,
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'quantity' => 2,
            'unit_price' => 25000,
        ]);

        $this->actingAs(User::factory()->treasurer()->create());

        // sebelum: belum bayar dan serah terima memakai COD tunai
        $this->get('/pesanan')
            ->assertOk()
            ->assertSee('Belum Bayar', false)
            ->assertSee('name="collect_cash" value="1"', false)
            ->assertSee('Serahkan &amp; COD', false);

        $this->patch(route('orders.payment', $order))
            ->assertRedirect();

        $fresh = $order->fresh();
        $this->assertSame(PaymentStatus::Paid, $fresh->payment_status);
        $this->assertNotNull($fresh->paid_at);
        // status pesanan tidak ikut berubah: pelunasan tidak menyerahkan berkas
        $this->assertSame(OrderStatus::Ready, $fresh->status);
        $this->assertSame(1, $fresh->payments()->count());

        $this->get('/pesanan')
            ->assertOk()
            ->assertDontSee('Belum Bayar', false)
            ->assertDontSee('action="'.route('orders.payment', $order).'"', false)
            // aliran serah terima menyesuaikan: tidak lagi COD
            ->assertSee('name="collect_cash" value="0"', false)
            ->assertSee('>Serahkan<', false)
            ->assertSee('Semua (1)', false);
    }

    public function test_batalkan_mengeluarkan_pesanan_dari_antrean_dan_ringkasan_diperbarui(): void
    {
        $order = Order::factory()->create([
            'code' => 'HMK-BATAL1',
            'status' => OrderStatus::Ordered,
        ]);
        $item = OrderItem::factory()->create(['order_id' => $order->id]);

        // kebutuhan cetak masih terhitung selama pesanan aktif
        $stock = app(StockAdmin::class)->overview();
        $this->assertSame((int) $item->quantity, $stock['kpi']['needed']);

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('orders.status', $order), [
                'status' => 'cancelled',
                'cancelled_reason' => 'Mahasiswa membatalkan pesanan.',
            ])
            ->assertRedirect();

        $fresh = $order->fresh();
        $this->assertSame(OrderStatus::Cancelled, $fresh->status);
        $this->assertNotNull($fresh->cancelled_at);
        $this->assertSame('Mahasiswa membatalkan pesanan.', $fresh->cancelled_reason);
        // tidak ada pelunasan otomatis saat dibatalkan
        $this->assertSame(PaymentStatus::Unpaid, $fresh->payment_status);
        $this->assertSame(0, $fresh->payments()->count());

        // kebutuhan cetak ikut menyesuaikan (kuota antrean berbasis status)
        $stock = app(StockAdmin::class)->overview();
        $this->assertSame(0, $stock['kpi']['needed']);
        $this->assertSame(0, $stock['kpi']['queueOrders']);

        $this->get('/pesanan')
            ->assertOk()
            ->assertSee('Dibatalkan', false)
            ->assertSee('HMK-BATAL1', false)
            ->assertSee('Semua (1)', false)
            ->assertDontSee('Perlu Dicetak (1)', false)
            ->assertSee('Perlu Dicetak (0)', false)
            // baris final tidak lagi menawarkan aksi apa pun
            ->assertDontSee('action="'.route('orders.status', $order).'"', false)
            ->assertDontSee('action="'.route('orders.payment', $order).'"', false)
            ->assertDontSee('data-confirm-title', false);
    }

    public function test_filter_tetap_aktif_setelah_aksi(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Ordered]);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->from('/pesanan?status=ordered')
            ->patch(route('orders.status', $order), ['status' => 'printed'])
            ->assertRedirect('/pesanan?status=ordered');

        // status sudah berpindah, jadi baris keluar dari filter "ordered"
        $this->get('/pesanan?status=ordered')
            ->assertOk()
            ->assertSee('Belum ada pesanan yang cocok dengan filter.', false)
            // slip tetap disiapkan lewat pencarian id, tidak bergantung filter
            ->assertSee('id="printSlip"', false)
            ->assertSee($order->code, false);
    }

    public function test_pembatalan_ditolak_untuk_pesanan_yang_sudah_siap_diambil(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Ready]);

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('orders.status', $order), [
                'status' => 'cancelled',
                'cancelled_reason' => 'Tidak jadi diambil.',
            ])
            ->assertSessionHasErrors('order');

        $this->assertSame(OrderStatus::Ready, $order->fresh()->status);
    }

    public function test_pembatalan_ditolak_untuk_pesanan_yang_sudah_diambil(): void
    {
        $order = Order::factory()->pickedUp()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('orders.status', $order), [
                'status' => 'cancelled',
                'cancelled_reason' => 'Terlambat dibatalkan.',
            ])
            ->assertSessionHasErrors('order');

        $this->assertSame(OrderStatus::PickedUp, $order->fresh()->status);
        // pelunasan & serah terima tetap utuh
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_pembatalan_ditolak_untuk_pesanan_yang_sudah_dibatalkan(): void
    {
        $order = Order::factory()->cancelled()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('orders.status', $order), [
                'status' => 'cancelled',
                'cancelled_reason' => 'Alasan kedua.',
            ])
            ->assertSessionHasErrors('order');

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_cetak_ditolak_untuk_pesanan_yang_sudah_dicetak(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Printed]);

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('orders.status', $order), ['status' => 'printed'])
            ->assertSessionHasErrors('order');

        $this->assertSame(OrderStatus::Printed, $order->fresh()->status);
    }

    public function test_mahasiswa_tidak_bisa_memakai_aksi_cetak_dan_lunasi(): void
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::Ordered,
            'payment_status' => PaymentStatus::Unpaid,
        ]);

        $this->actingAs(User::factory()->create())
            ->patch(route('orders.status', $order), ['status' => 'printed'])
            ->assertForbidden();

        $this->patch(route('orders.payment', $order))->assertForbidden();

        $fresh = $order->fresh();
        $this->assertSame(OrderStatus::Ordered, $fresh->status);
        $this->assertSame(PaymentStatus::Unpaid, $fresh->payment_status);
    }

    public function test_tamu_diarahkan_ke_login_untuk_aksi_lunasi(): void
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::Ordered,
            'payment_status' => PaymentStatus::Unpaid,
        ]);

        $this->patch(route('orders.payment', $order))
            ->assertRedirect(route('login'));

        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);
    }
}
