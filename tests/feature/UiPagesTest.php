<?php

namespace Tests\Feature;

use Tests\Support\GudangFeatureTestCase;

final class UiPagesTest extends GudangFeatureTestCase
{
    public function testStaffCanOpenInventoryAndTransactionPages(): void
    {
        $this->asStaff();

        foreach ([
            'items/page'        => 'items',
            'transactions/page' => 'transactions',
        ] as $path => $page) {
            $response = $this->get($path);
            $response->assertStatus(200);
            $this->assertStringContainsString('data-ui-page="' . $page . '"', $response->response()->getBody());
        }
    }

    public function testAdminCanOpenMasterDataPages(): void
    {
        $this->asAdmin();

        foreach ([
            'categories/page' => 'categories',
            'suppliers/page'  => 'suppliers',
            'users/page'      => 'users',
        ] as $path => $page) {
            $response = $this->get($path);
            $response->assertStatus(200);
            $this->assertStringContainsString('data-ui-page="' . $page . '"', $response->response()->getBody());
        }
    }

    public function testStaffCannotOpenAdminPages(): void
    {
        $response = $this->asStaff()->get('categories/page');

        $response->assertStatus(302);
    }
}
