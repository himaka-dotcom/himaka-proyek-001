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
        $this->actingAs($student)->post(route('stok.paper-types.batch-update'), [])->assertForbidden();
    }

    public function test_bendahara_boleh_melihat_stok_tapi_tidak_boleh_mengubahnya(): void
    {
        $treasurer = User::factory()->treasurer()->create();

        $this->actingAs($treasurer)->get('/stok')->assertOk();
        $this->actingAs($treasurer)->post('/stok/adjust', [])->assertForbidden();
        $this->actingAs($treasurer)->post(route('stok.paper-types.batch-update'), [])->assertForbidden();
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

    public function test_admin_mengedit_harga_dan_status(): void
    {
        $paper = $this->paper(['price' => 1000, 'is_active' => true, 'stock' => 3]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('stok.paper-types.update'), [
                'paper_type_id' => $paper->id,
                'price' => '1234.56',
                'is_active' => '0',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $fresh = $paper->fresh();

        $this->assertSame('1234.56', $fresh->price);
        $this->assertFalse($fresh->is_active);
        $this->assertSame(3, $fresh->stock);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_edit_harga_menerima_nol_dan_desimal(): void
    {
        $paper = $this->paper();
        $admin = User::factory()->admin()->create();

        $cases = [
            ['0', '0.00'],
            ['0.01', '0.01'],
            ['1234', '1234.00'],
            ['1234.56', '1234.56'],
            ['99999999.99', '99999999.99'],
        ];

        foreach ($cases as [$input, $stored]) {
            $this->actingAs($admin)
                ->post(route('stok.paper-types.update'), [
                    'paper_type_id' => $paper->id,
                    'price' => $input,
                    'is_active' => '1',
                ])
                ->assertSessionHasNoErrors();

            $this->assertSame($stored, $paper->fresh()->price);
        }
    }

    public function test_edit_harga_menolak_input_tidak_valid(): void
    {
        $paper = $this->paper(['price' => 1000]);
        $admin = User::factory()->admin()->create();
        $invalid = ['', null, '-1', '-0.01', 'abc', '1.234', '99999999.991', '100000000', 'NaN', 'INF'];

        foreach ($invalid as $value) {
            $this->actingAs($admin)
                ->post(route('stok.paper-types.update'), [
                    'paper_type_id' => $paper->id,
                    'price' => $value,
                    'is_active' => '1',
                ])
                ->assertSessionHasErrors('price');
        }

        $missing = $this->actingAs($admin)->post(route('stok.paper-types.update'), [
            'paper_type_id' => $paper->id,
            'is_active' => '1',
        ]);
        $missing->assertSessionHasErrors('price');

        $this->assertSame('1000.00', $paper->fresh()->price);
    }

    public function test_edit_status_aktif_dan_nonaktif(): void
    {
        $paper = $this->paper();
        $admin = User::factory()->admin()->create();
        $payload = ['paper_type_id' => $paper->id, 'price' => '1000'];

        $this->actingAs($admin)->post(route('stok.paper-types.update'), $payload + ['is_active' => '1']);
        $this->assertTrue($paper->fresh()->is_active);
        $this->assertNotNull(PaperType::active()->find($paper->id));

        $this->actingAs($admin)->post(route('stok.paper-types.update'), $payload + ['is_active' => '0']);
        $this->assertFalse($paper->fresh()->is_active);
        $this->assertNull(PaperType::active()->find($paper->id));
    }

    public function test_edit_status_menolak_nilai_tidak_valid(): void
    {
        $paper = $this->paper();
        $admin = User::factory()->admin()->create();
        $invalid = [null, 'garbage', '2', 'yes-please'];

        foreach ($invalid as $value) {
            $this->actingAs($admin)
                ->post(route('stok.paper-types.update'), [
                    'paper_type_id' => $paper->id,
                    'price' => '1000',
                    'is_active' => $value,
                ])
                ->assertSessionHasErrors('is_active');
        }

        $this->actingAs($admin)
            ->post(route('stok.paper-types.update'), [
                'paper_type_id' => $paper->id,
                'price' => '1000',
            ])
            ->assertSessionHasErrors('is_active');
    }

    public function test_edit_harga_status_menolak_paper_type_tidak_dikenal(): void
    {
        $admin = User::factory()->admin()->create();
        $deleted = $this->paper();
        $deletedId = $deleted->id;
        $deleted->delete();

        $invalid = [0, 'abc', 999999, $deletedId];

        foreach ($invalid as $value) {
            $this->actingAs($admin)
                ->post(route('stok.paper-types.update'), [
                    'paper_type_id' => $value,
                    'price' => '1000',
                    'is_active' => '1',
                ])
                ->assertSessionHasErrors('paper_type_id');
        }

        $this->actingAs($admin)
            ->post(route('stok.paper-types.update'), [
                'price' => '1000',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('paper_type_id');
    }

    public function test_edit_harga_status_tidak_menyentuh_stok_dan_order(): void
    {
        $paper = $this->paper(['price' => 1000, 'stock' => 4]);
        $order = Order::factory()->create(['total_amount' => 1000]);
        $item = OrderItem::factory()->create([
            'order_id' => $order->id,
            'paper_type_id' => $paper->id,
            'quantity' => 1,
            'unit_price' => 1000,
        ]);

        $stockBefore = $paper->fresh()->stock;
        $orderTotalBefore = $order->fresh()->total_amount;
        $itemPriceBefore = $item->fresh()->unit_price;

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('stok.paper-types.update'), [
                'paper_type_id' => $paper->id,
                'price' => '1500',
                'is_active' => '0',
            ]);

        $this->assertSame($stockBefore, $paper->fresh()->stock);
        $this->assertSame($orderTotalBefore, $order->fresh()->total_amount);
        $this->assertSame($itemPriceBefore, $item->fresh()->unit_price);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_bendahara_dan_mahasiswa_tidak_boleh_edit_harga_status(): void
    {
        $paper = $this->paper(['price' => 1000, 'is_active' => true]);
        $payload = ['paper_type_id' => $paper->id, 'price' => '1500', 'is_active' => '0'];

        $this->actingAs(User::factory()->treasurer()->create())->post(route('stok.paper-types.update'), $payload)->assertForbidden();
        $this->actingAs(User::factory()->create())->post(route('stok.paper-types.update'), $payload)->assertForbidden();

        $fresh = $paper->fresh();
        $this->assertSame('1000.00', $fresh->price);
        $this->assertTrue($fresh->is_active);
    }

    public function test_super_admin_dan_sekretaris_boleh_edit_harga_status(): void
    {
        foreach (['superAdmin', 'secretary'] as $factoryState) {
            $paper = $this->paper();
            $user = User::factory()->{$factoryState}()->create();

            $this->actingAs($user)
                ->post(route('stok.paper-types.update'), [
                    'paper_type_id' => $paper->id,
                    'price' => '1500',
                    'is_active' => '0',
                ])
                ->assertRedirect();
        }
    }

    public function test_tabel_hanya_menampilkan_data_dan_modal_edit_menyimpan_semua_field(): void
    {
        $paper = $this->paper([
            'name' => 'Kertas Uji Tabel',
            'course' => 'Praktikum Tabel',
            'price' => 1234,
            'unit' => 'lembar',
            'stock' => 9,
            'is_active' => true,
        ]);

        $html = $this->actingAs(User::factory()->admin()->create())
            ->get('/stok')
            ->assertOk()
            ->assertSee('Kertas Uji Tabel')
            ->assertSee('Praktikum Tabel')
            ->assertSee('Rp 1.234')
            ->assertSee('9 lembar')
            ->assertSee('Aktif')
            ->assertSee('data-paper-type-id="'.$paper->id.'"', false)
            ->assertSee('data-paper-type="{&quot;id&quot;:'.$paper->id, false)
            ->assertSee('onclick="openEditPaperTypeModal('.$paper->id.')"', false)
            ->assertSee('id="editPaperTypeModal"', false)
            ->assertSee('id="editPaperTypeForm"', false)
            ->assertSee('action="'.route('stok.paper-types.batch-update').'"', false)
            ->assertSee('name="rows[0][id]"', false)
            ->assertSee('name="rows[0][stock_before]"', false)
            ->assertSee('name="rows[0][name]"', false)
            ->assertSee('name="rows[0][course]"', false)
            ->assertSee('name="rows[0][specification]"', false)
            ->assertSee('name="rows[0][description]"', false)
            ->assertSee('name="rows[0][price]"', false)
            ->assertSee('name="rows[0][unit]"', false)
            ->assertSee('name="rows[0][stock]"', false)
            ->assertSee('name="rows[0][is_active]"', false)
            ->assertSee('name="rows[0][image]"', false)
            ->assertSee('name="stock_note"', false)
            ->assertSee('Simpan Perubahan')
            ->assertDontSee('Simpan Harga')
            ->assertDontSee('Simpan Perubahan Stok')
            ->assertDontSee('Simpan Gambar')
            ->assertDontSee('id="stockModal"', false)
            ->getContent();

        $this->assertStringNotContainsString('id="stockBatchForm"', $html);
        $this->assertStringNotContainsString('id="stockNote"', $html);
        // Field edit hanya ada sekali: di modal, tidak lagi di setiap baris tabel.
        $this->assertSame(1, substr_count($html, 'name="rows[0][name]"'));
        $this->assertSame(1, substr_count($html, 'name="rows[0][stock]"'));
    }

    public function test_bendahara_melihat_tabel_tanpa_tombol_edit(): void
    {
        $paper = $this->paper(['name' => 'Kertas Bendahara']);

        $this->actingAs(User::factory()->treasurer()->create())
            ->get('/stok')
            ->assertOk()
            ->assertSee('Kertas Bendahara')
            ->assertDontSee(route('stok.paper-types.batch-update'))
            ->assertDontSee('id="editPaperTypeModal"', false)
            ->assertDontSee('Tambah Produk')
            ->assertDontSee('data-paper-type-id="'.$paper->id.'"', false);
    }

    public function test_banner_error_menyebut_produk_yang_diedit(): void
    {
        $this->paper(['name' => 'A Kertas Lain']);
        $paper = $this->paper(['name' => 'Kertas Graf A4']);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('stok.paper-types.batch-update'), [
                'rows' => [[
                    'id' => $paper->id,
                    'name' => $paper->name,
                    'course' => $paper->course,
                    'specification' => $paper->specification,
                    'price' => 'abc',
                    'unit' => $paper->unit,
                    'stock' => 0,
                    'stock_before' => 0,
                    'is_active' => '1',
                ]],
            ])
            ->assertRedirect();

        $this->get('/stok')
            ->assertOk()
            ->assertSee('Produk (Kertas Graf A4)')
            ->assertDontSee('Produk (A Kertas Lain)')
            ->assertSee('must be a number');
    }

    public function test_reopen_validation_batch_menampilkan_old_input(): void
    {
        $paper = $this->paper(['name' => 'Nama Asli', 'price' => 1000]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('stok.paper-types.batch-update'), [
                'rows' => [[
                    'id' => $paper->id,
                    'name' => 'Nama Lama Baru',
                    'course' => $paper->course,
                    'specification' => $paper->specification,
                    'price' => '1.234',
                    'unit' => $paper->unit,
                    'stock' => 0,
                    'is_active' => '1',
                ]],
                'stock_note' => 'Catatan Lama',
            ])
            ->assertSessionHasErrors('rows.0.price');

        $html = $this->get('/stok')->assertOk()->getContent();

        $this->assertStringContainsString('value="Nama Lama Baru"', $html);
        $this->assertStringContainsString('value="1.234"', $html);
        $this->assertStringContainsString('value="Catatan Lama"', $html);
        $this->assertStringContainsString('openEditPaperTypeModal('.$paper->id.', false)', $html);
        $this->assertStringNotContainsString('openAddPaperTypeModal(false)', $html);
    }

    public function test_admin_dapat_menambah_produk_paper_type(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('stok.paper-types.store'), [
                'name' => 'Paket B Uji',
                'course' => 'Praktikum B',
                'specification' => 'Kertas graf + kop',
                'description' => 'Deskripsi produk baru',
                'price' => '25000.50',
                'unit' => 'paket',
            ])
            ->assertRedirect()
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('paper_types', [
            'name' => 'Paket B Uji',
            'course' => 'Praktikum B',
            'specification' => 'Kertas graf + kop',
            'description' => 'Deskripsi produk baru',
            'price' => '25000.50',
            'unit' => 'paket',
            'stock' => 0,
            'min_stock' => 0,
            'is_active' => 1,
        ]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_menambah_produk_validasi_wajib_dan_invalid(): void
    {
        $admin = User::factory()->admin()->create();
        $valid = [
            'name' => 'Produk Valid',
            'course' => 'Praktikum B',
            'specification' => null,
            'price' => '1000.50',
            'unit' => 'paket',
        ];

        $this->actingAs($admin)
            ->post(route('stok.paper-types.store'), [])
            ->assertSessionHasErrors(['name', 'course', 'price']);

        foreach (['name', 'course', 'price', 'unit'] as $field) {
            $this->actingAs($admin)
                ->post(route('stok.paper-types.store'), array_merge($valid, [$field => '']))
                ->assertSessionHasErrors($field);
        }

        $invalidPrices = ['', null, '-1', '-0.01', 'abc', '1.234', '99999999.991', '100000000', 'NaN', 'INF'];

        foreach ($invalidPrices as $price) {
            $this->actingAs($admin)
                ->post(route('stok.paper-types.store'), array_merge($valid, ['price' => $price]))
                ->assertSessionHasErrors('price');
        }

        $this->actingAs($admin)
            ->post(route('stok.paper-types.store'), array_merge($valid, ['name' => str_repeat('a', 256)]))
            ->assertSessionHasErrors('name');

        $this->actingAs($admin)
            ->post(route('stok.paper-types.store'), array_merge($valid, ['course' => str_repeat('a', 256)]))
            ->assertSessionHasErrors('course');

        $this->actingAs($admin)
            ->post(route('stok.paper-types.store'), array_merge($valid, ['specification' => str_repeat('a', 256)]))
            ->assertSessionHasErrors('specification');

        $this->actingAs($admin)
            ->post(route('stok.paper-types.store'), array_merge($valid, ['description' => str_repeat('a', 2001)]))
            ->assertSessionHasErrors('description');

        $this->actingAs($admin)
            ->post(route('stok.paper-types.store'), array_merge($valid, ['unit' => str_repeat('a', 21)]))
            ->assertSessionHasErrors('unit');

        $this->assertDatabaseCount('paper_types', 0);
    }

    public function test_menambah_produk_accepts_zero_decimal_dan_price_maksimal(): void
    {
        $admin = User::factory()->admin()->create();
        $valid = [
            'name' => 'Produk Valid',
            'course' => 'Praktikum B',
            'price' => '1000.50',
            'unit' => 'paket',
        ];

        foreach (['0', '0.01', '1234', '1234.56', '99999999.99'] as $price) {
            $this->actingAs($admin)
                ->post(route('stok.paper-types.store'), array_merge($valid, ['price' => $price]))
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(5, PaperType::query()->count());
    }

    public function test_menambah_produk_role(): void
    {
        $payload = [
            'name' => 'Produk Role',
            'course' => 'Praktikum B',
            'price' => '1000',
            'unit' => 'paket',
        ];

        foreach (['superAdmin', 'admin', 'secretary'] as $factoryState) {
            $user = User::factory()->{$factoryState}()->create();

            $this->actingAs($user)
                ->post(route('stok.paper-types.store'), $payload + ['name' => 'Produk Role '.$factoryState])
                ->assertRedirect()
                ->assertSessionHasNoErrors();
        }

        $this->actingAs(User::factory()->treasurer()->create())
            ->post(route('stok.paper-types.store'), $payload + ['name' => 'Produk Treasurer'])
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->post(route('stok.paper-types.store'), $payload + ['name' => 'Produk Student'])
            ->assertForbidden();

        $this->app['auth']->guard()->forgetUser();

        $this->post(route('stok.paper-types.store'), $payload + ['name' => 'Produk Guest'])
            ->assertRedirect(route('login'));

        $this->assertDatabaseMissing('paper_types', ['name' => 'Produk Treasurer']);
        $this->assertDatabaseMissing('paper_types', ['name' => 'Produk Student']);
        $this->assertDatabaseMissing('paper_types', ['name' => 'Produk Guest']);
    }

    public function test_menambah_produk_tidak_mengubah_order_lama_dan_stok_existing(): void
    {
        $paper = $this->paper(['stock' => 4, 'price' => 1000]);
        $order = Order::factory()->create(['total_amount' => 1000]);
        $item = OrderItem::factory()->create([
            'order_id' => $order->id,
            'paper_type_id' => $paper->id,
            'quantity' => 1,
            'unit_price' => 1000,
        ]);

        $stockBefore = $paper->fresh()->stock;
        $orderTotalBefore = $order->fresh()->total_amount;
        $itemPriceBefore = $item->fresh()->unit_price;

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('stok.paper-types.store'), [
                'name' => 'Produk Baru',
                'course' => 'Praktikum Baru',
                'price' => '9999',
                'unit' => 'paket',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame($stockBefore, $paper->fresh()->stock);
        $this->assertSame($orderTotalBefore, $order->fresh()->total_amount);
        $this->assertSame($itemPriceBefore, $item->fresh()->unit_price);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_modal_menampilkan_form_tambah_produk(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/stok')
            ->assertOk()
            ->assertSee('Tambah Produk')
            ->assertSee('action="'.route('stok.paper-types.store').'"', false)
            ->assertSee('id="addPaperTypeModal"', false)
            ->assertSee('id="addPaperTypeForm"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="course"', false)
            ->assertSee('name="specification"', false)
            ->assertSee('id="addPaperTypeDescription"', false)
            ->assertSee('name="price"', false)
            ->assertSee('name="unit"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('type="submit"', false);
    }

    public function test_validation_reopen_old_add_product(): void
    {
        $paperCountBefore = PaperType::query()->count();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('stok.paper-types.store'), [
                'name' => 'Produk Valid',
                'course' => 'Praktikum B',
                'specification' => 'Spesifikasi Uji',
                'price' => 'abc',
                'unit' => 'paket',
            ])
            ->assertSessionHasErrors('price');

        $html = $this->get('/stok')->assertOk()->getContent();

        $this->assertStringContainsString('value="Produk Valid"', $html);
        $this->assertStringContainsString('value="Praktikum B"', $html);
        $this->assertStringContainsString('value="Spesifikasi Uji"', $html);
        $this->assertStringContainsString('value="abc"', $html);
        $this->assertStringContainsString('value="paket"', $html);
        $this->assertStringContainsString('openAddPaperTypeModal(false)', $html);
        $this->assertSame($paperCountBefore, PaperType::query()->count());
    }

    public function test_validation_reopen_add_product_bila_name_kosong(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('stok.paper-types.store'), [
                'name' => '',
                'course' => 'Praktikum B',
                'price' => '1000',
                'unit' => 'paket',
            ])
            ->assertSessionHasErrors('name');

        $this->get('/stok')
            ->assertOk()
            ->assertSee('openAddPaperTypeModal(false);', false);
    }

    public function test_treasurer_tidak_melihat_tambah_produk(): void
    {
        $this->actingAs(User::factory()->treasurer()->create())
            ->get('/stok')
            ->assertOk()
            ->assertDontSee('Tambah Produk')
            ->assertDontSee('id="addPaperTypeForm"', false)
            ->assertDontSee('action="'.route('stok.paper-types.store').'"', false);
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
            ->assertSee('(Menipis)')
            ->assertSee('12 lembar')
            ->assertSee('1 Aktif di formulir online mahasiswa')
            ->assertSee('action="'.route('stok.paper-types.batch-update').'"', false)
            ->assertSee('data-paper-type-id="'.$paper->id.'"', false)
            ->assertSee('name="rows[0][price]"', false)
            ->assertSee('name="rows[0][stock]"', false)
            ->assertSee('name="stock_note"', false)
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
