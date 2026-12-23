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
            'reports/page'      => 'reports',
            'profile/page'      => 'profile',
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

    public function testLoggedInUserVisitingLoginOrRegisterRedirectsToDashboard(): void
    {
        $this->get('login')->assertStatus(200);
        $this->get('register')->assertStatus(200);

        $this->withSession(['user_id' => 999, 'role' => 'staff'])->get('login')->assertStatus(200);

        $this->asStaff()->get('login')->assertStatus(302);
        $this->asStaff()->get('register')->assertStatus(302);
    }

    public function testDashboardBootstrapIncludesValuationForAdminAndHidesItForStaff(): void
    {
        $staffResponse = $this->asStaff()->get('dashboard');
        $staffResponse->assertStatus(200);
        $staffBody = $staffResponse->response()->getBody();

        $this->assertStringNotContainsString('"total_inventory_value":', $staffBody);
        $this->assertStringNotContainsString('"total_potential_revenue":', $staffBody);
        $this->assertStringContainsString('"today_in":', $staffBody);
        $this->assertStringContainsString('"today_out":', $staffBody);
        $this->assertStringContainsString('staff@majujaya.test', $staffBody);

        $adminResponse = $this->asAdmin()->get('dashboard');
        $adminResponse->assertStatus(200);
        $adminBody = $adminResponse->response()->getBody();

        $this->assertStringContainsString('"total_inventory_value":', $adminBody);
        $this->assertStringContainsString('"total_potential_revenue":', $adminBody);
    }
}
