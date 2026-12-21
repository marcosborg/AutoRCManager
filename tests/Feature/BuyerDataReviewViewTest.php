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

    public function test_list_template_compiles_and_keeps_filter_in_ajax_request(): void
    {
        $source = file_get_contents(resource_path('views/admin/clients/index.blade.php'));
        token_get_all(app('blade.compiler')->compileString($source), TOKEN_PARSE);
        $this->assertStringContainsString('data-buyer-review-filter', $source);
        $this->assertSame(2, substr_count($source, "ajax: \"{!! route('admin.clients.index', request()->boolean('incomplete')"));
    }

    public function test_missing_fields_are_grouped_so_existing_filters_and_soft_deletes_remain_effective(): void
    {
        $query = \App\Models\Client::query()->where('name', 'like', 'Ana%');
        \App\Support\BuyerDataReview::incomplete($query);
        $sql = $query->toSql();
        $this->assertStringContainsString('and (`name` is null or TRIM(`name`) = ?', $sql);
        $this->assertStringContainsString('`country_id` is null)', $sql);
        $this->assertStringContainsString('`clients`.`deleted_at` is null', $sql);
        $this->assertSame('Ana%', $query->getBindings()[0]);
    }
}
