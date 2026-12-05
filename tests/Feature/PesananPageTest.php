<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderFile;
use App\Models\OrderItem;
use App\Models\OrderPayment;
use App\Models\OrderStatusHistory;
use App\Models\PaperType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PesananPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_pesanan_menampilkan_order_dari_database(): void
    {
        $order = Order::factory()->create([
            'code' => 'HMK-QWERTY',
            'name' => 'Muhammad Raditya',
            'student_id' => '2110512034',
        ]);

        PaperType::create([
            'name' => 'Paket A Praktikum Fisdas',
            'course' => 'Fisika Dasar',
            'price' => 25000,
            'is_active' => true,
        ]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'paper_name' => 'Paket A Praktikum Fisdas',
            'course' => 'Fisika Dasar',
            'quantity' => 1,
            'unit_price' => 25000,
        ]);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/pesanan')
            ->assertOk()
            ->assertSee('HMK-QWERTY')
            ->assertSee('Muhammad Raditya')
            ->assertSee('2110512034')
            ->assertSee('Paket A Praktikum Fisdas')
            // baris dummy lama tidak boleh muncul lagi
            ->assertDontSee('HMK-2025-0842');
    }

    public function test_ringkasan_status_dihitung_dari_database(): void
    {
        Order::factory()->count(2)->create(['status' => OrderStatus::Ordered]);
        Order::factory()->count(3)->create(['status' => OrderStatus::Printed]);
        Order::factory()->create(['status' => OrderStatus::Ready]);
        Order::factory()->pickedUp()->create();
        Order::factory()->cancelled()->create();

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/pesanan')
            ->assertOk()
            ->assertSee('Semua (8)')
            ->assertSee('Perlu Dicetak (3)')
            ->assertSee('Siap Diambil (1)')
            ->assertSee('Sudah Diambil (1)');
    }

    public function test_filter_pencarian_status_pembayaran_dan_tanggal_bekerja(): void
    {
        Order::factory()->create([
            'code' => 'HMK-AAAAAA',
            'name' => 'Siti Aminah',
            'pickup_date' => '2026-12-05',
            'status' => OrderStatus::Ready,
            'payment_status' => PaymentStatus::Paid,
        ]);
        Order::factory()->create([
            'code' => 'HMK-BBBBBB',
            'name' => 'Budi Santoso',
            'pickup_date' => '2026-12-06',
            'status' => OrderStatus::Ordered,
            'payment_status' => PaymentStatus::Unpaid,
        ]);

        $this->actingAs(User::factory()->superAdmin()->create());

        $this->get('/pesanan?q=Siti')
            ->assertOk()
            ->assertSee('Siti Aminah')
            ->assertDontSee('Budi Santoso');

        $this->get('/pesanan?status=ready')
            ->assertOk()
            ->assertSee('HMK-AAAAAA')
            ->assertDontSee('HMK-BBBBBB');

        $this->get('/pesanan?payment_status=paid')
            ->assertOk()
            ->assertSee('HMK-AAAAAA')
            ->assertDontSee('HMK-BBBBBB');

        $this->get('/pesanan?pickup_date=2026-12-05')
            ->assertOk()
            ->assertSee('HMK-AAAAAA')
            ->assertDontSee('HMK-BBBBBB');
    }

    public function test_pagination_membagi_daftar_order(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            Order::factory()->create(['code' => 'HMK-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT)]);
        }

        $this->actingAs(User::factory()->superAdmin()->create());

        // 10 per halaman, urut terbaru dulu
        $this->get('/pesanan')
            ->assertOk()
            ->assertSee('HMK-0012')
            ->assertSee('HMK-0003')
            ->assertDontSee('HMK-0002')
            ->assertDontSee('HMK-0001')
            ->assertSee('Menampilkan 1 - 10 dari 12');

        $this->get('/pesanan?page=2')
            ->assertOk()
            ->assertSee('HMK-0002')
            ->assertSee('HMK-0001')
            ->assertDontSee('HMK-0012')
            ->assertSee('Menampilkan 11 - 12 dari 12');
    }

    public function test_filter_berada_di_dalam_form_get(): void
    {
        // Regresi: input filter tanpa <form> membuat Enter tidak mengirim apa-apa.
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/pesanan')
            ->assertOk()
            ->assertSee('<form method="GET" action="'.route('pesanan').'"', false)
            ->assertSee('name="q"', false)
            ->assertSee('name="status"', false)
            ->assertSee('name="payment_status"', false)
            ->assertSee('name="pickup_date"', false);
    }

    public function test_aksi_baris_mengikuti_status_pesanan(): void
    {
        $ordered = Order::factory()->create(['status' => OrderStatus::Ordered]);
        $printed = Order::factory()->create(['status' => OrderStatus::Printed]);
        $readyPaid = Order::factory()->create([
            'status' => OrderStatus::Ready,
            'payment_status' => PaymentStatus::Paid,
        ]);
        $readyUnpaid = Order::factory()->create([
            'status' => OrderStatus::Ready,
            'payment_status' => PaymentStatus::Unpaid,
        ]);
        $picked = Order::factory()->pickedUp()->create();
        $cancelled = Order::factory()->cancelled()->create();

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/pesanan')
            ->assertOk()
            // ordered -> printed, printed -> ready
            ->assertSee('action="'.route('orders.status', $ordered).'"', false)
            ->assertSee('name="status" value="printed"', false)
            ->assertSee('action="'.route('orders.status', $printed).'"', false)
            ->assertSee('name="status" value="ready"', false)
            // serah terima hanya di tahap ready; COD hanya bila belum lunas
            ->assertSee('action="'.route('orders.handover', $readyPaid).'"', false)
            ->assertSee('action="'.route('orders.handover', $readyUnpaid).'"', false)
            ->assertSee('name="collect_cash" value="0"', false)
            ->assertSee('name="collect_cash" value="1"', false)
            // tahap akhir / batal tidak punya aksi
            ->assertDontSee('action="'.route('orders.status', $picked).'"', false)
            ->assertDontSee('action="'.route('orders.handover', $picked).'"', false)
            ->assertDontSee('action="'.route('orders.status', $cancelled).'"', false)
            ->assertDontSee('action="'.route('orders.handover', $cancelled).'"', false);
    }

    public function test_tombol_lunasi_hanya_untuk_pesanan_belum_bayar_yang_masih_bisa_dilunasi(): void
    {
        $payable = Order::factory()->create([
            'status' => OrderStatus::Printed,
            'payment_status' => PaymentStatus::Unpaid,
        ]);
        $paid = Order::factory()->create([
            'status' => OrderStatus::Printed,
            'payment_status' => PaymentStatus::Paid,
        ]);
        $cancelled = Order::factory()->cancelled()->create();
        $picked = Order::factory()->pickedUp()->create();

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/pesanan')
            ->assertOk()
            ->assertSee('action="'.route('orders.payment', $payable).'"', false)
            ->assertDontSee('action="'.route('orders.payment', $paid).'"', false)
            ->assertDontSee('action="'.route('orders.payment', $cancelled).'"', false)
            ->assertDontSee('action="'.route('orders.payment', $picked).'"', false);
    }

    public function test_pesan_hasil_aksi_ditampilkan(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->withSession(['status' => 'Status pesanan diperbarui.'])
            ->get('/pesanan')
            ->assertOk()
            ->assertSee('Status pesanan diperbarui.');
    }

    public function test_panel_detail_menampilkan_item_pembayaran_berkas_dan_riwayat(): void
    {
        $order = Order::factory()->create([
            'code' => 'HMK-DETAIL',
            'name' => 'Muhammad Raditya',
            'student_id' => '2110512034',
        ]);

        PaperType::create([
            'name' => 'Paket Detail',
            'course' => 'Fisika Dasar',
            'price' => 10000,
            'is_active' => true,
        ]);

        OrderItem::factory()->create([
            'order_id' => $order->id,
            'paper_name' => 'Paket Detail',
            'course' => 'Fisika Dasar',
            'quantity' => 2,
            'unit_price' => 10000,
        ]);

        OrderPayment::create([
            'order_id' => $order->id,
            'method' => PaymentMethod::Qris,
            'status' => PaymentRecordStatus::Paid,
            'amount' => 20000,
            'paid_at' => now(),
        ]);

        OrderFile::create([
            'order_id' => $order->id,
            'kind' => 'print_file',
            'original_filename' => 'laporan-praktikum.pdf',
            'stored_path' => 'orders/laporan-praktikum.pdf',
        ]);

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'from_status' => OrderStatus::Ordered,
            'to_status' => OrderStatus::Printed,
            'note' => 'Dicetak oleh petugas lab',
        ]);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/pesanan?detail='.$order->id)
            ->assertOk()
            ->assertSee('id="orderDetail"', false)
            ->assertSee('HMK-DETAIL')
            ->assertSee('Muhammad Raditya')
            ->assertSee('Paket Detail')
            ->assertSee('Fisika Dasar')
            ->assertSee('QRIS')
            ->assertSee('laporan-praktikum.pdf')
            ->assertSee('Dicetak oleh petugas lab');
    }

    public function test_link_detail_per_baris_terbuka_dengan_parameter_detail(): void
    {
        $order = Order::factory()->create();

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/pesanan')
            ->assertOk()
            ->assertSee('href="'.route('pesanan', ['detail' => $order->id]).'"', false);
    }

    public function test_panel_detail_tidak_tampil_tanpa_parameter(): void
    {
        Order::factory()->create();

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/pesanan')
            ->assertOk()
            ->assertDontSee('id="orderDetail"', false);
    }

    public function test_panel_detail_404_untuk_order_tidak_dikenal(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/pesanan?detail=999999')
            ->assertNotFound();
    }

    public function test_tombol_ekspor_terhubung_ke_route(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/pesanan')
            ->assertOk()
            ->assertSee('href="'.route('orders.export').'"', false);
    }

    public function test_admin_bisa_mengunduh_ekspor_csv(): void
    {
        Order::factory()->create(['code' => 'HMK-EXPORT']);

        $response = $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/pesanan/export')
            ->assertOk();

        $this->assertStringContainsString('HMK-EXPORT', $response->streamedContent());
    }

    public function test_mahasiswa_tidak_bisa_mengunduh_ekspor(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/pesanan/export')
            ->assertForbidden();
    }
}
