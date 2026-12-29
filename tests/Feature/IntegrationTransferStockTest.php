<?php

namespace Tests\Feature;

use App\Models\IntegrationTransfer;
use App\Models\IntegrationPartner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class IntegrationTransferStockTest extends TestCase
{
    use RefreshDatabase;

    private function employe(): User
    {
        $user = User::create([
            'name' => 'Employe Test',
            'email' => 'employe-test-'.Str::lower(Str::random(10)).'@example.test',
            'password' => Hash::make('secret'),
            'phone' => '+62812'.random_int(10000000, 99999999),
        ]);

        $role = Role::firstOrCreate(['name' => 'employe', 'guard_name' => 'web']);
        $user->assignRole($role);

        return $user;
    }

    private function stock(int $accessoryQuantity = 10, bool $external = false): array
    {
        $accessoryId = DB::table('accessories')->insertGetId([
            'name' => 'Accessory Test',
            'stok' => $accessoryQuantity,
            'stok_all' => $accessoryQuantity,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $serial = 'RENTAL-'.Str::upper(Str::random(8));
        $itemId = DB::table('items')->insertGetId([
            'cat_id' => 1,
            'name' => 'Item Test',
            'no_seri' => $serial,
            'image' => null,
            'status' => 0,
            'is_external' => $external,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$accessoryId, $itemId, $serial];
    }

    private function transfer(string $direction, string $status, array $stock): IntegrationTransfer
    {
        [$accessoryId, $itemId, $serial] = $stock;
        $transfer = IntegrationTransfer::create([
            'transfer_uuid' => (string) Str::uuid(),
            'direction' => $direction,
            'requester_system' => $direction === 'incoming' ? 'penjualan' : 'rentaldnd',
            'provider_system' => $direction === 'incoming' ? 'rental' : 'penjualan',
            'status' => $status,
            'metadata' => [],
        ]);

        $transfer->lines()->createMany([
            [
                'item_type' => 'accessory',
                'remote_item_id' => $accessoryId,
                'accessories_id' => $accessoryId,
                'integration_uuid' => (string) Str::uuid(),
                'name' => 'Accessory Test',
                'quantity' => 3,
            ],
            [
                'item_type' => 'item',
                'remote_item_id' => $itemId,
                'item_id' => $itemId,
                'integration_uuid' => (string) Str::uuid(),
                'name' => 'Item Test',
                'serial_number' => $serial,
                'quantity' => 1,
            ],
        ]);

        return $transfer->load('lines');
    }

    public function test_request_form_loads_available_penjualan_catalog(): void
    {
        $user = $this->employe();

        config([
            'services.stock_integration.shared_secret' => 'test-secret',
            'services.stock_integration.penjualan_url' => 'https://penjualan.example.test',
        ]);

        Http::fake([
            'https://penjualan.example.test/api/integration/v1/catalog' => Http::response([
                'system' => 'penjualan',
                'accessories' => [[
                    'item_type' => 'accessory',
                    'remote_item_id' => 12,
                    'integration_uuid' => '11111111-1111-4111-8111-111111111111',
                    'name' => 'Accessory Penjualan',
                    'quantity' => 8,
                ]],
                'items' => [[
                    'item_type' => 'item',
                    'remote_item_id' => 21,
                    'integration_uuid' => '22222222-2222-4222-8222-222222222222',
                    'name' => 'Camera Penjualan',
                    'serial_number' => 'PENJUALAN-001',
                    'quantity' => 1,
                ]],
            ], 200),
        ]);

        $this->actingAs($user, 'web')
            ->get(route('employe.integration.create'))
            ->assertOk()
            ->assertSee('Accessory Penjualan')
            ->assertSee('Camera Penjualan')
            ->assertSee('PENJUALAN-001');

        Http::assertSent(fn ($request) => $request->url() === 'https://penjualan.example.test/api/integration/v1/catalog'
            && $request->hasHeader('X-Integration-Key', 'test-secret'));
    }

    public function test_approving_penjualan_request_decrements_rental_stock_and_holds_item(): void
    {
        $user = $this->employe();
        $stock = $this->stock(10);
        $transfer = $this->transfer('incoming', 'pending', $stock);

        config([
            'services.stock_integration.shared_secret' => 'test-secret',
            'services.stock_integration.penjualan_url' => 'https://penjualan.example.test',
        ]);
        Http::fake(['*' => Http::response(['status' => 'shipped'], 200)]);

        $this->actingAs($user, 'web')
            ->post('/employe/integrasi/'.$transfer->id.'/approve')
            ->assertStatus(302);

        $this->assertDatabaseHas('accessories', ['id' => $stock[0], 'stok' => 7, 'stok_all' => 7]);
        $this->assertDatabaseHas('items', ['id' => $stock[1], 'is_external' => 1]);
        $this->assertDatabaseHas('integration_transfers', [
            'id' => $transfer->id,
            'status' => 'shipped',
        ]);
    }

    public function test_penjualan_return_callback_restores_rental_stock_once(): void
    {
        $user = $this->employe();
        $stock = $this->stock(7, true);
        $transfer = $this->transfer('incoming', 'return_requested', $stock);
        config(['services.stock_integration.shared_secret' => 'test-secret']);

        $this->actingAs($user, 'web')
            ->post('/employe/integrasi/'.$transfer->id.'/confirm-return')
            ->assertStatus(302);

        $this->assertDatabaseHas('accessories', ['id' => $stock[0], 'stok' => 10, 'stok_all' => 10]);
        $this->assertDatabaseHas('items', ['id' => $stock[1], 'is_external' => 0]);

        $this->actingAs($this->employe(), 'web')
            ->post('/employe/integrasi/'.$transfer->id.'/confirm-return')
            ->assertStatus(409);

        $this->assertDatabaseHas('accessories', ['id' => $stock[0], 'stok' => 10]);
    }

    public function test_rental_receipt_and_return_moves_local_stock_both_ways(): void
    {
        $user = $this->employe();
        $stock = $this->stock(0, true);
        $transfer = $this->transfer('outgoing', 'shipped', $stock);

        config([
            'services.stock_integration.shared_secret' => 'test-secret',
            'services.stock_integration.penjualan_url' => 'https://penjualan.example.test',
        ]);
        Http::fake(['*' => Http::response(['status' => 'ok'], 200)]);

        $this->actingAs($user, 'web')
            ->post('/employe/integrasi/'.$transfer->id.'/receive')
            ->assertStatus(302);

        $this->assertDatabaseHas('accessories', ['id' => $stock[0], 'stok' => 3, 'stok_all' => 3]);
        $this->assertDatabaseHas('items', ['id' => $stock[1], 'is_external' => 0]);

        $this->actingAs($user, 'web')
            ->post('/employe/integrasi/'.$transfer->id.'/return')
            ->assertStatus(302);

        // The requester waits for the provider's confirmation before moving its stock.
        $this->assertDatabaseHas('accessories', ['id' => $stock[0], 'stok' => 3]);
        $this->withHeader('X-Integration-Key', 'test-secret')
            ->patchJson('/api/integration/v1/transfers/'.$transfer->transfer_uuid.'/status', ['status' => 'return_accepted'])
            ->assertOk();

        $this->assertDatabaseHas('accessories', ['id' => $stock[0], 'stok' => 0, 'stok_all' => 0]);
        $this->assertDatabaseHas('items', ['id' => $stock[1], 'is_external' => 1]);
        $this->assertDatabaseHas('integration_transfers', [
            'id' => $transfer->id,
            'status' => 'return_accepted',
        ]);
    }

    public function test_request_form_loads_rental_partner_catalog_without_division_requirement(): void
    {
        $user = $this->employe();
        IntegrationPartner::create([
            'system_code' => 'rentaldhyas',
            'name' => 'RentalDhyas',
            'base_url' => 'https://rentaldhyas.example.test',
            'remote_api_key' => 'dhyas-remote-key',
            'api_key_hash' => hash('sha256', 'dhyas-inbound-key'),
            'permissions' => [
                'provide_accessories' => true,
                'provide_items' => true,
            ],
            'is_active' => true,
        ]);

        Http::fake([
            'https://rentaldhyas.example.test/api/integration/v1/catalog' => Http::response([
                'system' => 'rental',
                'accessories' => [[
                    'item_type' => 'accessory',
                    'remote_item_id' => 41,
                    'integration_uuid' => '44444444-4444-4444-8444-444444444444',
                    'name' => 'Accessory RentalDhyas',
                    'quantity' => 5,
                ]],
                'items' => [[
                    'item_type' => 'item',
                    'remote_item_id' => 42,
                    'name' => 'Camera RentalDhyas',
                    'serial_number' => 'DHYAS-SN-001',
                    'quantity' => 1,
                ]],
            ], 200),
        ]);

        $this->actingAs($user, 'web')
            ->get(route('employe.integration.create', ['target_system' => 'rentaldhyas']))
            ->assertOk()
            ->assertSee('RentalDhyas')
            ->assertSee('Accessory RentalDhyas')
            ->assertSee('Camera RentalDhyas')
            ->assertSee('DHYAS-SN-001');

        Http::assertSent(fn ($request) => $request->url() === 'https://rentaldhyas.example.test/api/integration/v1/catalog'
            && $request->hasHeader('X-Integration-Key', 'dhyas-remote-key'));
    }

}
