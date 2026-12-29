<?php

namespace Tests\Feature;

use App\Models\InvoiceItem;
use Tests\TestCase;

class InvoiceItemVatTest extends TestCase
{
    public function test_calculate_vat_uses_the_configured_rate(): void
    {
        config(['tax.ppn_rate' => 0.11]);

        $this->assertEquals(110000.0, InvoiceItem::calculateVat(1, 1000000));
        $this->assertEquals(1100000.0, InvoiceItem::calculateVat(5, 2000000));
    }

    public function test_calculate_vat_follows_rate_changes(): void
    {
        config(['tax.ppn_rate' => 0.12]);

        $this->assertEquals(120000.0, InvoiceItem::calculateVat(2, 500000));
        $this->assertEquals(0.0, InvoiceItem::calculateVat(null, null));
    }
}
