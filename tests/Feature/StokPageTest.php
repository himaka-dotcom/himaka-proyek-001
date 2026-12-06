<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PaperType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StokPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/stok')->assertRedirect('/login');
    }

    public function test_mahasiswa_tidak_boleh_mengakses_halaman_stok(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->get('/stok')->assertForbidden();
        $this->actingAs($student)->post('/stok/adjust', [])->assertForbidden();
    }

    public function test_bendahara_boleh_melihat_stok_tapi_tidak_boleh_mengubahnya(): void
    {
        $treasurer = User::factory()->treasurer()->create();

        $this->actingAs($treasurer)->get('/stok')->assertOk();
        $this->actingAs($treasurer)->post('/stok/adjust', [])->assertForbidden();
    }

    public function test_admin_menyimpan_restock(): void
    {
        $user = User::factory()->admin()->create();
        $paper = $this->paper();

        $this->actingAs($user)
            ->post('/stok/adjust', [
                'paper_type_id' => $paper->id,
                'type' => 'restock',
                'amount' => 5,
                'note' => 'Nota #7781',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(5, $paper->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'paper_type_id' => $paper->id,
            'type' => 'in',
            'quantity' => 5,
            'stock_before' => 0,
            'stock_after' => 5,
            'created_by' => $user->id,
        ]);
    }

    public function test_admin_menyimpan_opname(): void
    {
        $paper = $this->paper(['stock' => 10]);

        $this->actingAs(User::factory()->admin()->create())
            ->post('/stok/adjust', [
                'paper_type_id' => $paper->id,
                'type' => 'opname',
                'amount' => 7,
            ])
            ->assertRedirect();

        $this->assertSame(7, $paper->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'paper_type_id' => $paper->id,
            'type' => 'adjustment',
            'quantity' => -3,
        ]);
    }

    public function test_restock_amount_nol_ditolak(): void
    {
        $paper = $this->paper();

        $this->actingAs(User::factory()->admin()->create())
            ->post('/stok/adjust', ['paper_type_id' => $paper->id, 'type' => 'restock', 'amount' => 0])
            ->assertSessionHasErrors('amount');
    }

    public function test_opname_amount_nol_diterima(): void
    {
        $paper = $this->paper(['stock' => 10]);

        $this->actingAs(User::factory()->admin()->create())
            ->post('/stok/adjust', ['paper_type_id' => $paper->id, 'type' => 'opname', 'amount' => 0])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, $paper->fresh()->stock);
    }

    public function test_paper_type_tidak_dikenal_ditolak(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post('/stok/adjust', ['paper_type_id' => 999999, 'type' => 'restock', 'amount' => 1])
            ->assertSessionHasErrors('paper_type_id');
    }

    public function test_tipe_tidak_dikenal_ditolak(): void
    {
        $paper = $this->paper();

        $this->actingAs(User::factory()->admin()->create())
            ->post('/stok/adjust', ['paper_type_id' => $paper->id, 'type' => 'hibah', 'amount' => 1])
            ->assertSessionHasErrors('type');
    }

    public function test_halaman_stok_menampilkan_data_dan_kpi_dari_database(): void
    {
        $paper = $this->paper([
            'name' => 'Kertas Uji Unik',
            'course' => 'Praktikum Uji',
            'specification' => 'Spesifikasi Uji',
            'price' => 1234,
            'unit' => 'lembar',
            'stock' => 9,
            'min_stock' => 10,
        ]);

        $order = Order::factory()->create(['status' => OrderStatus::Ordered]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'paper_type_id' => $paper->id,
            'quantity' => 12,
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/stok')
            ->assertOk()
            ->assertSee('Kertas Uji Unik')
            ->assertSee('Spesifikasi Uji')
            ->assertSee('Praktikum Uji')
            ->assertSee('Rp 1.234')
            ->assertSee('Rp 11.106') // nilai inventaris: 9 * 1234
            ->assertSee('9 lembar (Menipis)')
            ->assertSee('12 lembar')
            ->assertSee('1 Aktif di formulir online mahasiswa')
            ->assertSee('action="'.route('stok.adjust').'"', false)
            ->assertSee('name="paper_type_id"', false)
            ->assertSee('name="type" value="restock"', false)
            ->assertSee('name="type" value="opname"', false)
            ->assertSee('name="amount"', false)
            ->assertSee('name="note"', false)
            // baris dummy lama tidak boleh muncul lagi
            ->assertDontSee('Kertas Graf A4 Presisi')
            ->assertDontSee('Jilid Spiral Kawat');
    }

    public function test_pesan_hasil_penyesuaian_ditampilkan(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->withSession(['status' => 'Stok Kertas Uji diperbarui.'])
            ->get('/stok')
            ->assertSee('Stok Kertas Uji diperbarui.');
    }

    private function paper(array $attributes = []): PaperType
    {
        return PaperType::create(array_merge([
            'name' => 'Kertas Uji',
            'course' => 'Praktikum Uji',
            'price' => 1000,
            'unit' => 'lembar',
            'is_active' => true,
        ], $attributes));
    }
}
