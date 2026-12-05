<?php

namespace Database\Seeders;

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
use App\Models\PickupSession;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    /**
     * 20 pesanan contoh untuk halaman Manajemen Pesanan.
     * Idempoten: kode pesanan tetap, dijalankan ulang tidak menggandakan data.
     */
    public function run(): void
    {
        // Prasyarat data master (aman dijalankan berulang).
        $this->call([PaperTypeSeeder::class, PickupSessionSeeder::class]);

        $types = PaperType::active()->orderBy('id')->get()->values();
        $sessions = PickupSession::query()->pluck('id', 'slug');

        $students = [
            ['Muhammad Raditya', '2110512034', '081289123456'],
            ['Aisyah Nur Fathia', '2210511019', '082112345678'],
            ['Bagas Pratama', '2010501004', '085712340001'],
            ['Clarissa Aurelia', '2310512089', '081377889900'],
            ['Dimas Hendrawan', '2110502011', '082298761234'],
            ['Fajar Ramadhan', '2210512055', '085212349876'],
            ['Siti Aminah', '2310513010', '081234567890'],
            ['Budi Santoso', '2010502012', '082345678901'],
            ['Nabila Putri', '2210514022', '085611223344'],
            ['Rizky Maulana', '2110515033', '081998877665'],
            ['Intan Permata', '2310516044', '082133445566'],
            ['Yoga Saputra', '2010503055', '085700112233'],
            ['Dita Rahmawati', '2210517066', '081266778899'],
            ['Arif Budiman', '2110518077', '082188990011'],
            ['Mira Lestari', '2310519088', '085622334455'],
            ['Hendra Wijaya', '2010504099', '081355667788'],
            ['Putri Salsabila', '2210512110', '082277889900'],
            ['Reza Firmansyah', '2110513121', '085733445566'],
            ['Laila Nuraini', '2310514132', '081244556677'],
            ['Danu Prasetyo', '2010505133', '082199001122'],
        ];

        $statuses = [
            OrderStatus::Ready,
            OrderStatus::Printed,
            OrderStatus::PickedUp,
            OrderStatus::Ordered,
            OrderStatus::Ready,
            OrderStatus::Cancelled,
            OrderStatus::Ordered,
            OrderStatus::PickedUp,
            OrderStatus::Printed,
            OrderStatus::Ready,
            OrderStatus::Ordered,
            OrderStatus::PickedUp,
            OrderStatus::Cancelled,
            OrderStatus::Ready,
            OrderStatus::Printed,
            OrderStatus::Ordered,
            OrderStatus::PickedUp,
            OrderStatus::Printed,
            OrderStatus::PickedUp,
            OrderStatus::Cancelled,
        ];

        foreach ($students as $i => [$name, $nim, $contact]) {
            $code = 'HMK-DEMO-'.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);

            if (Order::query()->where('code', $code)->exists()) {
                continue;
            }

            $status = $statuses[$i];

            // Aturan bisnis: yang sudah diambil pasti lunas; batal tidak lunas.
            $paid = $status === OrderStatus::PickedUp
                || ($status === OrderStatus::Ready && $i % 2 === 0)
                || ($status === OrderStatus::Printed && $i % 4 === 1);

            $method = [PaymentMethod::Qris, PaymentMethod::Cash, PaymentMethod::Transfer][$i % 3];
            $createdAt = now()->subHours(20 - $i)->setSecond(0);
            $sessionSlug = $i % 2 === 0 ? 'pagi' : 'siang';
            $hasProgress = in_array($status, [OrderStatus::Printed, OrderStatus::Ready, OrderStatus::PickedUp], true);

            // Item dihitung dulu supaya total_amount bisa langsung disimpan.
            // Digabung per paper_type_id karena ada unique (order_id, paper_type_id).
            $itemRows = [];
            $total = 0.0;

            for ($n = 0; $n < 1 + ($i % 3); $n++) {
                $type = $types[($i + $n) % $types->count()];
                $quantity = 1 + (($i + $n) % 4);
                $typeId = $type->id;

                if (isset($itemRows[$typeId])) {
                    $itemRows[$typeId]['quantity'] += $quantity;
                } else {
                    $itemRows[$typeId] = [
                        'paper_type_id' => $typeId,
                        'paper_name' => $type->name,
                        'course' => $type->course,
                        'paper_specification' => $type->specification,
                        'quantity' => $quantity,
                        'unit' => $type->unit,
                        'unit_price' => $type->price,
                    ];
                }

                $total += $quantity * (float) $type->price;
            }

            $order = Order::create([
                'code' => $code,
                'name' => $name,
                'student_id' => $nim,
                'contact' => $contact,
                'pickup_date' => now()->subDays(2)->addDays($i % 7)->toDateString(),
                'pickup_session' => $sessionSlug,
                'pickup_session_id' => $sessions[$sessionSlug] ?? null,
                'rack_number' => $hasProgress
                    ? chr(65 + $i % 4).'-'.str_pad((string) ($i % 12 + 1), 2, '0', STR_PAD_LEFT)
                    : null,
                'queue_number' => $status === OrderStatus::Cancelled ? null : $i + 1,
                'status' => $status,
                'payment_status' => $paid ? PaymentStatus::Paid : PaymentStatus::Unpaid,
                'payment_method' => $paid ? $method : null,
                'paid_at' => $paid ? $createdAt->copy()->addMinutes(45) : null,
                'printed_at' => $hasProgress ? $createdAt->copy()->addMinutes(30) : null,
                'ready_at' => in_array($status, [OrderStatus::Ready, OrderStatus::PickedUp], true)
                    ? $createdAt->copy()->addMinutes(60) : null,
                'picked_up_at' => $status === OrderStatus::PickedUp ? $createdAt->copy()->addMinutes(90) : null,
                'cancelled_at' => $status === OrderStatus::Cancelled ? $createdAt->copy()->addMinutes(20) : null,
                'cancelled_reason' => $status === OrderStatus::Cancelled
                    ? ($i % 2 === 0 ? 'Salah unggah berkas PDF.' : 'Mahasiswa tidak mengambil sampai batas waktu.')
                    : null,
                'notes' => $i % 5 === 0 ? 'Mohon dijilid rapi dan dicek ulang sebelum diserahkan.' : null,
                'total_amount' => $total,
            ]);

            // created_at tidak bisa diisi lewat mass assignment.
            $order->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();

            foreach ($itemRows as $row) {
                OrderItem::create($row + ['order_id' => $order->id]);
            }

            if ($paid) {
                OrderPayment::create([
                    'order_id' => $order->id,
                    'method' => $method,
                    'status' => PaymentRecordStatus::Paid,
                    'amount' => $total,
                    'reference' => 'PAY-'.$code,
                    'paid_at' => $order->paid_at,
                    'notes' => 'Pelunasan via '.$method->label().'.',
                ]);
            }

            if ($i % 3 === 0) {
                OrderFile::create([
                    'order_id' => $order->id,
                    'kind' => 'print_file',
                    'original_filename' => strtolower(str_replace(' ', '-', $name)).'-'.$code.'.pdf',
                    'stored_path' => 'orders/'.$code.'.pdf',
                    'disk' => 'local',
                    'mime_type' => 'application/pdf',
                    'size_bytes' => 120000 + $i * 1500,
                    'is_verified' => $i % 2 === 0,
                ]);
            }

            // Riwayat mengikuti alur status yang sah di OrderAdmin.
            $chain = match ($status) {
                OrderStatus::Ordered => [OrderStatus::Ordered],
                OrderStatus::Printed => [OrderStatus::Ordered, OrderStatus::Printed],
                OrderStatus::Ready => [OrderStatus::Ordered, OrderStatus::Printed, OrderStatus::Ready],
                OrderStatus::PickedUp => [OrderStatus::Ordered, OrderStatus::Printed, OrderStatus::Ready, OrderStatus::PickedUp],
                OrderStatus::Cancelled => [OrderStatus::Ordered, OrderStatus::Cancelled],
            };

            $from = null;
            foreach ($chain as $step => $to) {
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'from_status' => $from,
                    'to_status' => $to,
                    'note' => match (true) {
                        $step === 0 => 'Pesanan dibuat dari checkout.',
                        $to === OrderStatus::Cancelled => 'Dibatalkan: '.$order->cancelled_reason,
                        default => 'Status diperbarui petugas.',
                    },
                ]);

                $from = $to;
            }
        }
    }
}
