<?php

namespace Tests\Feature;

use Tests\TestCase;

class BuyerDataReviewViewTest extends TestCase
{
    public function test_client_edit_template_compiles_to_valid_php(): void
    {
        $compiled = app('blade.compiler')->compileString(file_get_contents(resource_path('views/admin/clients/edit.blade.php')));
        $this->assertStringContainsString('data-buyer-data-review', $compiled);
        // Parse the entire generated template, not only the review helper.
        token_get_all($compiled, TOKEN_PARSE);
        $this->assertStringContainsString('BuyerDataReview::missing', $compiled);
    }
}
