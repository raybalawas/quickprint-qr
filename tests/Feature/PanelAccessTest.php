<?php

namespace Tests\Feature;

use App\Models\PrintLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_panel_loads_and_can_send_a_document(): void
    {
        Storage::fake('local');

        $shop = User::factory()->create([
            'shop_name' => 'Test Print Shop',
            'is_active' => true,
        ]);

        $this->get(route('scan.show', $shop->shop_uuid))
            ->assertOk()
            ->assertSee('Send to Test Print Shop')
            ->assertSee('Already formatted (skip crop)');

        $response = $this->postJson(route('scan.upload', $shop->shop_uuid), [
            'document' => UploadedFile::fake()->createWithContent(
                'document.pdf',
                "%PDF-1.4\n%%EOF"
            ),
            'document_type' => 'pdf',
        ]);

        $response->assertOk()
            ->assertJson([
                'message' => 'Document sent to the shop.',
            ])
            ->assertJsonStructure(['token']);

        $token = $response->json('token');

        $this->assertDatabaseHas('print_logs', [
            'shop_id' => $shop->id,
            'document_type' => 'pdf',
            'status' => 'received',
        ]);

        Storage::disk('local')->assertExists("temp_prints/{$shop->shop_uuid}/{$token}.pdf");
    }

    public function test_shop_panel_loads_qr_and_rejects_other_roles(): void
    {
        $shop = User::factory()->create([
            'shop_name' => 'Shop Owner Panel',
            'is_active' => true,
        ]);

        $this->actingAs($shop)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Shop Owner Panel')
            ->assertSee('Incoming print queue')
            ->assertSee(route('scan.show', $shop->shop_uuid));

        $this->actingAs($shop)
            ->get(route('dashboard.qr'))
            ->assertOk()
            ->assertHeader('content-type', 'image/svg+xml')
            ->assertHeader('content-disposition', 'attachment; filename="quickprint-qr.svg"');

        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'shop_name' => null,
            'shop_uuid' => null,
        ]);

        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertForbidden();
    }

    public function test_super_admin_panel_lists_shops_and_can_toggle_status(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'shop_name' => null,
            'shop_uuid' => null,
        ]);

        $shop = User::factory()->create([
            'shop_name' => 'Managed Print Shop',
            'is_active' => true,
        ]);

        PrintLog::create([
            'shop_id' => $shop->id,
            'document_type' => 'pdf',
            'status' => 'printed',
            'created_at' => now(),
        ]);

        $this->actingAs($superAdmin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Managed Print Shop')
            ->assertSee('Printed')
            ->assertSee('1');

        $this->actingAs($superAdmin)
            ->post(route('admin.shops.toggle', $shop))
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $shop->id,
            'is_active' => false,
        ]);

        $this->actingAs($shop)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_shop_can_download_and_purge_a_temporary_document(): void
    {
        Storage::fake('local');

        $shop = User::factory()->create([
            'is_active' => true,
        ]);
        $token = str_repeat('a', 40);
        $path = "temp_prints/{$shop->shop_uuid}/{$token}.pdf";

        Storage::disk('local')->put($path, '%PDF-1.4 test');

        $log = PrintLog::create([
            'shop_id' => $shop->id,
            'document_type' => 'pdf',
            'status' => 'received',
            'created_at' => now(),
        ]);

        $this->actingAs($shop)
            ->get(route('prints.download', ['token' => $token]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertContent('%PDF-1.4 test');

        $this->actingAs($shop)
            ->post(route('prints.purge', ['token' => $token, 'log' => $log->id]))
            ->assertOk();

        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseHas('print_logs', [
            'id' => $log->id,
            'status' => 'printed',
        ]);
    }
}
