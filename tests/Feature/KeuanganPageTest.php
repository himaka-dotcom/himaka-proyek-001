<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaperType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeuanganPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/keuangan')->assertRedirect('/login');
    }

    public function test_mahasiswa_tidak_boleh_mengakses_halaman_keuangan(): void
    {
        $this->actingAs(User::factory()->create())->get('/keuangan')->assertForbidden();
    }

    public function test_admin_tidak_boleh_mengakses_halaman_keuangan(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/keuangan')->assertForbidden();
    }

    public function test_sekretaris_boleh_melihat_keuangan_tapi_tidak_boleh_aksi_uang(): void
    {
        $secretary = User::factory()->secretary()->create();

        $this->actingAs($secretary)->get('/keuangan')->assertOk();

        $order = Order::factory()->create([
            'status' => OrderStatus::Printed,
            'payment_status' => PaymentStatus::Unpaid,
        ]);

        $this->actingAs($secretary)->patch(route('orders.payment', $order))->assertForbidden();
        $this->actingAs($secretary)->post(route('orders.handover', $order), ['collect_cash' => 1])->assertForbidden();
    }

    public function test_halaman_menampilkan_agregat_dan_mengecualikan_cancelled(): void
    {
        $paper = $this->paper();

        $paid = Order::factory()->pickedUp()->create([
            'total_amount' => 3000,
            'payment_method' => PaymentMethod::Cash,
        ]);
        $this->item($paid, $paper, quantity: 3);

        $unpaid = Order::factory()->create([
            'status' => OrderStatus::Ordered,
            'payment_status' => PaymentStatus::Unpaid,
            'total_amount' => 2000,
        ]);
        $this->item($unpaid, $paper, quantity: 2);

        $cancelled = Order::factory()->cancelled()->create(['total_amount' => 9999]);
        $this->item($cancelled, $paper, quantity: 9);

        $this->actingAs(User::factory()->treasurer()->create())
            ->get('/keuangan')
            ->assertOk()
            ->assertSee('Kertas Uji Unik')
            ->assertSee('Rp 5.000')   // potensi = 3000 + 2000
            ->assertSee('Rp 3.000')   // diterima
            ->assertSee('Rp 2.000')   // piutang
            ->assertSee('Tunai: Rp 3.000')
            ->assertSee('2 pesanan tercatat')
            ->assertSee('1 pesanan dilunasi')
            ->assertSee('1 pesanan menunggu pelunasan')
            ->assertSee('60%')
            ->assertSee('40%')
            ->assertDontSee('9.999')
            ->assertDontSee('Paket A - Bundel Praktikum Fisdas');
    }

    public function test_halaman_kosong_menampilkan_nol_tanpa_error(): void
    {
        $this->actingAs(User::factory()->treasurer()->create())
            ->get('/keuangan')
            ->assertOk()
            ->assertSee('Rp 0')
            ->assertSee('0%')
            ->assertSee('Belum ada transaksi');
    }

    public function test_pesanan_lunas_tanpa_metode_masuk_lainnya(): void
    {
        Order::factory()->pickedUp()->create(['total_amount' => 900, 'payment_method' => null]);

        $this->actingAs(User::factory()->treasurer()->create())
            ->get('/keuangan')
            ->assertSee('Lainnya: Rp 900');
    }

    public function test_item_tanpa_snapshot_tetap_tampil(): void
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::Ordered,
            'total_amount' => 1000,
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'paper_type_id' => $this->paper()->id,
            'paper_name' => null,
            'unit' => null,
            'quantity' => 1,
            'unit_price' => 1000,
        ]);

        $this->actingAs(User::factory()->treasurer()->create())
            ->get('/keuangan')
            ->assertOk()
            ->assertSee('Tanpa nama');
    }

    private function paper(): PaperType
    {
        return PaperType::create([
            'name' => 'Kertas Uji Unik',
            'course' => 'Praktikum Uji',
            'price' => 1000,
            'unit' => 'lembar',
            'is_active' => true,
        ]);
    }

    private function item(Order $order, PaperType $paper, int $quantity): void
    {
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'paper_type_id' => $paper->id,
            'paper_name' => $paper->name,
            'unit' => $paper->unit,
            'quantity' => $quantity,
            'unit_price' => $paper->price,
        ]);
    }
}
