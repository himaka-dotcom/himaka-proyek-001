<?php

namespace Tests\Feature;

use Tests\TestCase;

class CheckoutViewTest extends TestCase
{
    public function test_checkout_renders_template_content(): void
    {
        $this->withoutVite();

        $html = view('user.checkout.index')->render();

        $this->assertStringContainsString('Penyelesaian Berkas Praktikum', $html);
        $this->assertStringContainsString('Identitas Praktikan', $html);
        $this->assertStringContainsString('Muhammad Raditya', $html);
        $this->assertStringContainsString('2110512034', $html);
        $this->assertStringContainsString('Sesi Pengambilan', $html);
        $this->assertStringContainsString('Sesi Pagi', $html);
        $this->assertStringContainsString('Sesi Siang', $html);
        $this->assertStringContainsString('Metode Pembayaran', $html);
        $this->assertStringContainsString('Bayar Tunai di Loket (COD)', $html);
        $this->assertStringContainsString('Ringkasan Pesanan', $html);
        $this->assertStringContainsString('Konfirmasi &amp; Selesaikan Pesanan', $html);
        $this->assertStringContainsString('id="btn-submit-order"', $html);
        $this->assertStringContainsString('name="session_time"', $html);
        $this->assertStringContainsString('name="payment_method"', $html);
        $this->assertStringContainsString('id="session-selector"', $html);
        $this->assertStringContainsString('id="payment-selector"', $html);
    }
}
