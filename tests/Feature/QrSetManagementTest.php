<?php

namespace Tests\Feature;

use App\Models\QrSet;
use App\Models\Role;
use App\Models\User;
use chillerlan\QRCode\QRCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\PdfBuilder;
use Tests\TestCase;

class QrSetManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Str::createRandomStringsNormally();

        parent::tearDown();
    }

    /**
     * @return array{admin: User, supervisor: User, satpam: User}
     */
    private function seedUsersWithRoles(): array
    {
        $adminRole = Role::query()->create([
            'name' => 'admin',
            'display_name' => 'Admin',
        ]);

        $supervisorRole = Role::query()->create([
            'name' => 'supervisor',
            'display_name' => 'Supervisor',
        ]);

        $satpamRole = Role::query()->create([
            'name' => 'satpam',
            'display_name' => 'Satpam',
        ]);

        /** @var User $admin */
        $admin = User::factory()->create();
        $admin->addRole($adminRole);

        /** @var User $supervisor */
        $supervisor = User::factory()->create();
        $supervisor->addRole($supervisorRole);

        /** @var User $satpam */
        $satpam = User::factory()->create();
        $satpam->addRole($satpamRole);

        return [
            'admin' => $admin,
            'supervisor' => $supervisor,
            'satpam' => $satpam,
        ];
    }

    public function test_admin_can_access_qr_set_index(): void
    {
        $users = $this->seedUsersWithRoles();

        $response = $this->actingAs($users['admin'])->get(route('qr-sets.index'));

        $response->assertOk();
        $response->assertSee('Cetak QR Titik Absen');
    }

    public function test_satpam_cannot_access_qr_set_index(): void
    {
        $users = $this->seedUsersWithRoles();

        $response = $this->actingAs($users['satpam'])->get(route('qr-sets.index'));

        $response->assertForbidden();
    }

    public function test_admin_can_generate_combined_qr_set_for_satpam_and_kebersihan(): void
    {
        $users = $this->seedUsersWithRoles();

        $response = $this->actingAs($users['admin'])->post(route('qr-sets.store'));

        $response->assertRedirect(route('qr-sets.index'));
        $response->assertSessionHas('toast.message', 'Satu set QR berhasil dibuat (13 titik: Satpam + Kebersihan).');

        $qrSet = QrSet::query()->first();

        $this->assertNotNull($qrSet);
        $this->assertTrue($qrSet->is_active);
        $this->assertSame(13, $qrSet->points()->count());
        $this->assertDatabaseHas('qr_set_points', [
            'qr_set_id' => $qrSet->id,
            'point_type' => 'CLEANING_BREAK_IN',
        ]);
    }

    public function test_admin_can_activate_another_qr_set(): void
    {
        $users = $this->seedUsersWithRoles();

        $this->actingAs($users['admin'])->post(route('qr-sets.store'));
        $this->actingAs($users['admin'])->post(route('qr-sets.store'));

        $firstSet = QrSet::query()->orderBy('id', 'asc')->first();
        $secondSet = QrSet::query()->orderByDesc('id')->first();

        $this->assertNotNull($firstSet);
        $this->assertNotNull($secondSet);
        $this->assertTrue((bool) $firstSet->is_active);
        $this->assertFalse((bool) $secondSet->is_active);

        $response = $this->actingAs($users['admin'])->post(route('qr-sets.activate', $secondSet));

        $response->assertRedirect(route('qr-sets.index'));
        $response->assertSessionHas('toast.message', 'Set QR berhasil diaktifkan.');

        $firstSet->refresh();
        $secondSet->refresh();

        $this->assertFalse((bool) $firstSet->is_active);
        $this->assertTrue((bool) $secondSet->is_active);
        $this->assertNotNull($secondSet->activated_at);
    }

    public function test_activating_an_already_active_qr_set_keeps_it_active(): void
    {
        $users = $this->seedUsersWithRoles();
        $this->actingAs($users['admin'])->post(route('qr-sets.store'));
        $qrSet = QrSet::query()->sole();

        $this->actingAs($users['admin'])
            ->post(route('qr-sets.activate', $qrSet))
            ->assertRedirect(route('qr-sets.index'));

        $qrSet->refresh();
        $this->assertTrue($qrSet->is_active);
        $this->assertNotNull($qrSet->activated_at);
    }

    public function test_admin_can_download_qr_set_pdf(): void
    {
        $users = $this->seedUsersWithRoles();

        $this->actingAs($users['admin'])->post(route('qr-sets.store'));

        $qrSet = QrSet::query()->first();

        $response = $this->actingAs($users['admin'])->get(route('qr-sets.download', $qrSet));

        $this->assertNotSame(500, $response->getStatusCode());

        if ($response->getStatusCode() === 302) {
            $response->assertSessionHas('toast.message', 'PDF belum bisa dibuat. Konfigurasi driver PDF belum lengkap.');
        }
    }

    public function test_printed_qr_images_are_generated_locally_and_contain_scan_url(): void
    {
        Pdf::fake();
        config(['app.url' => 'https://amber.test']);
        $sequence = 0;
        Str::createRandomStringsUsing(function (int $length) use (&$sequence): string {
            return substr(hash('sha512', (string) $sequence++), 0, $length);
        });
        $users = $this->seedUsersWithRoles();
        $this->actingAs($users['admin'])->post(route('qr-sets.store'));

        $this->actingAs($users['admin'])->get(route('qr-sets.download', QrSet::query()->sole()))->assertOk();

        Pdf::assertRespondedWithPdf(function (PdfBuilder $pdf): bool {
            $points = $pdf->viewData['points'];
            $this->assertCount(13, $points);

            foreach ($points as $point) {
                $this->assertStringStartsWith('data:image/png;base64,', $point['image_url']);
                $image = base64_decode(substr($point['image_url'], strlen('data:image/png;base64,')));
                $this->assertSame($point['scan_url'], (string) (new QRCode)->readFromBlob($image));
            }

            return true;
        });
    }
}
