<?php

namespace Tests\Feature;

use App\Libraries\ExpiryHelper;
use DateTimeImmutable;
use DateTimeZone;
use Tests\Support\GudangFeatureTestCase;

final class ExpiryTest extends GudangFeatureTestCase
{
    public function testKlasifikasiBatasStatusKadaluarsa(): void
    {
        $today = new DateTimeImmutable('2026-12-24 10:00:00', new DateTimeZone(ExpiryHelper::TIMEZONE));

        $this->assertSame(['expiry_status' => 'none', 'days_until_expiry' => null], ExpiryHelper::evaluate(null, $today));
        $this->assertSame(['expiry_status' => 'none', 'days_until_expiry' => null], ExpiryHelper::evaluate('', $today));

        $yesterday = ExpiryHelper::evaluate('2026-12-23', $today);
        $this->assertSame('expired', $yesterday['expiry_status']);
        $this->assertSame(-1, $yesterday['days_until_expiry']);

        $sameDay = ExpiryHelper::evaluate('2026-12-24', $today);
        $this->assertSame('expired', $sameDay['expiry_status']);
        $this->assertSame(0, $sameDay['days_until_expiry']);

        $plusOne = ExpiryHelper::evaluate('2026-12-25', $today);
        $this->assertSame('expiring_soon', $plusOne['expiry_status']);
        $this->assertSame(1, $plusOne['days_until_expiry']);

        $plus30 = ExpiryHelper::evaluate('2027-01-23', $today);
        $this->assertSame('expiring_soon', $plus30['expiry_status']);
        $this->assertSame(30, $plus30['days_until_expiry']);

        $plus31 = ExpiryHelper::evaluate('2027-01-24', $today);
        $this->assertSame('safe', $plus31['expiry_status']);
        $this->assertSame(31, $plus31['days_until_expiry']);
    }

    public function testCrudDanValidasiTanggalKadaluarsa(): void
    {
        $categoryId = (int) $this->db->table('categories')->select('id')->get()->getRowArray()['id'];
        $supplierId = (int) $this->db->table('suppliers')->select('id')->get()->getRowArray()['id'];

        $base = [
            'category_id'    => $categoryId,
            'supplier_id'    => $supplierId,
            'name'           => 'Produk Kadaluarsa',
            'unit'           => 'pcs',
            'stock'          => 5,
            'min_stock'      => 1,
            'purchase_price' => '5000',
            'selling_price'  => '8000',
        ];

        // Tanggal kalender tidak valid ditolak 422
        $this->asAdmin()->post('items', $base + ['code' => 'EXP-BAD-1', 'expired_at' => '2026-02-31'])->assertStatus(422);
        $this->asAdmin()->post('items', $base + ['code' => 'EXP-BAD-2', 'expired_at' => '31-12-2026'])->assertStatus(422);

        // Kosong / null diperbolehkan
        $noExpiryRes = $this->asAdmin()->post('items', $base + ['code' => 'EXP-NONE', 'expired_at' => '']);
        $noExpiryRes->assertStatus(201);
        $noExpiryItem = $this->json($noExpiryRes)['data']['item'];
        $this->assertNull($noExpiryItem['expired_at']);
        $this->assertSame('none', $noExpiryItem['expiry_status']);

        $today   = ExpiryHelper::today();
        $soonStr = $today->modify('+10 days')->format('Y-m-d');
        $pastStr = $today->modify('-2 days')->format('Y-m-d');
        $safeStr = $today->modify('+60 days')->format('Y-m-d');

        $this->asAdmin()->post('items', $base + ['code' => 'EXP-PAST', 'expired_at' => $pastStr])->assertStatus(201);
        $this->asAdmin()->post('items', $base + ['code' => 'EXP-SOON', 'expired_at' => $soonStr])->assertStatus(201);
        $this->asAdmin()->post('items', $base + ['code' => 'EXP-SAFE', 'expired_at' => $safeStr])->assertStatus(201);

        // Filter status kadaluarsa
        $expiredList = $this->json($this->asStaff()->get('items', ['expiry_status' => 'expired']))['data']['items'];
        $this->assertSame(['EXP-PAST'], array_column($expiredList, 'code'));

        $soonList = $this->json($this->asStaff()->get('items', ['expiry_status' => 'expiring_soon']))['data']['items'];
        $this->assertSame(['EXP-SOON'], array_column($soonList, 'code'));

        $safeList = $this->json($this->asStaff()->get('items', ['expiry_status' => 'safe']))['data']['items'];
        $this->assertSame(['EXP-SAFE'], array_column($safeList, 'code'));

        // Ringkasan & daftar peringatan Dashboard (tanpa membocorkan purchase_price ke staff)
        $summary = $this->json($this->asStaff()->get('items/summary'))['data'];
        $this->assertSame(1, $summary['expired_count']);
        $this->assertSame(1, $summary['expiring_soon_count']);

        $expiring = $this->json($this->asStaff()->get('items/expiring'))['data'];
        $this->assertCount(2, $expiring);
        $this->assertArrayNotHasKey('purchase_price', $expiring[0]);

        // Mengosongkan kembali tanggal kadaluarsa saat update
        $pastItem = $this->itemByCode('EXP-PAST');
        $cleared  = $this->asAdmin()->post('items/' . $pastItem['id'] . '/update', [
            'category_id'    => $categoryId,
            'supplier_id'    => $supplierId,
            'code'           => 'EXP-PAST',
            'name'           => 'Produk Kadaluarsa',
            'unit'           => 'pcs',
            'min_stock'      => 1,
            'purchase_price' => '5000',
            'selling_price'  => '8000',
            'expired_at'     => '',
        ]);
        $cleared->assertStatus(200);
        $this->assertNull($this->json($cleared)['data']['item']['expired_at']);
        $this->assertSame('none', $this->json($cleared)['data']['item']['expiry_status']);

        // Export CSV mencakup kolom kadaluarsa & statusnya
        $csv = $this->asAdmin()->get('items/export')->response()->getBody();
        $this->assertStringContainsString('Kadaluarsa,"Status Kadaluarsa"', $csv);
        $this->assertStringContainsString($soonStr, $csv);
        $this->assertStringContainsString('Segera kadaluarsa', $csv);
    }
}
