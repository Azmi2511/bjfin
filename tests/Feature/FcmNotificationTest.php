<?php

namespace Tests\Feature;

use App\Models\Transaksi;
use App\Models\UnitUsaha;
use App\Models\User;
use App\Services\ValidationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FcmNotificationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (UnitUsaha::count() === 0) {
            $this->seed(\Database\Seeders\DatabaseSeeder::class);
        }
    }

    public function test_authenticated_user_can_store_and_remove_fcm_device_token(): void
    {
        $user = User::where('role', 'bendahara_unit')->firstOrFail();
        Sanctum::actingAs($user);

        $this->postJson('/api/device-token', [
            'fcm_token' => 'sample_fcm_token_abc123',
        ])->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertSame('sample_fcm_token_abc123', $user->fresh()->fcm_token);

        $this->deleteJson('/api/device-token')
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertNull($user->fresh()->fcm_token);
    }

    public function test_validation_service_sends_fcm_push_when_credentials_and_device_token_exist(): void
    {
        $wifi = UnitUsaha::where('kode_unit', 'WIFI')->firstOrFail();
        $bendaharaWifi = User::where('role', 'bendahara_unit')
            ->where('id_unit', $wifi->id_unit)
            ->firstOrFail();
        $bendaharaWifi->update(['fcm_token' => 'device_token_wifi_001']);

        $tempCredPath = storage_path('app/test-fcm-sa.json');
        file_put_contents($tempCredPath, json_encode([
            'project_id' => 'bumdes-ka-test',
            'client_email' => 'fcm-test@bumdes-ka-test.iam.gserviceaccount.com',
            'private_key' => 'test-private-key',
        ]));
        config(['services.fcm.credentials_path' => $tempCredPath]);
        Cache::put('fcm_oauth_token_'.md5('fcm-test@bumdes-ka-test.iam.gserviceaccount.com'), 'fake_oauth_token', now()->addMinutes(10));

        Http::fake([
            'https://fcm.googleapis.com/v1/projects/bumdes-ka-test/messages:send' => Http::response(['name' => 'projects/bumdes-ka-test/messages/123'], 200),
        ]);

        try {
            $tx = Transaksi::create([
                'id_unit' => $wifi->id_unit,
                'id_user' => $bendaharaWifi->id,
                'tanggal' => '2026-02-15',
                'jenis_transaksi' => 'masuk',
                'kode_akun' => '41-WF',
                'nominal' => 150000,
                'keterangan' => 'Uji FCM Push Approval',
                'status' => 'menunggu',
            ]);

            app(ValidationService::class)->validateTransaction($tx->id_transaksi, 'disetujui', 'Valid & sesuai');

            Http::assertSent(function ($request) {
                return str_contains($request->url(), 'fcm.googleapis.com/v1/projects/bumdes-ka-test/messages:send')
                    && ($request->data()['message']['token'] ?? null) === 'device_token_wifi_001'
                    && ($request->data()['message']['data']['type'] ?? null) === 'approved';
            });
        } finally {
            @unlink($tempCredPath);
        }
    }
}
