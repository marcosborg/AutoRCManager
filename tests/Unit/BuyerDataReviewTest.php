<?php

namespace Tests\Unit;

use App\Support\BuyerDataReview;
use PHPUnit\Framework\TestCase;

class BuyerDataReviewTest extends TestCase
{
    public function test_missing_fields_are_identified_without_changing_the_input(): void
    {
        $data = ['name' => ' Ana ', 'vat' => ' ', 'address' => null, 'zip' => '', 'location' => 'Porto'];
        $before = $data;
        $this->assertSame(['NIF', 'Morada', 'Código postal', 'País'], BuyerDataReview::missing($data));
        $this->assertSame($before, $data);
    }

    public function test_complete_data_does_not_claim_to_validate_the_tax_number(): void
    {
        $this->assertSame([], BuyerDataReview::missing([
            'name' => 'Ana', 'vat' => 'not-validated', 'address' => 'Rua exemplo',
            'zip' => '4000-001', 'location' => 'Porto', 'country_id' => 1,
        ]));
    }

    public function test_company_details_do_not_silently_replace_the_person(): void
    {
        $this->assertContains('Nome', BuyerDataReview::missing(['company_name' => 'Empresa']));
    }
}
