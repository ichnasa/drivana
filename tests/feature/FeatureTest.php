<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class FeatureTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    protected function setUp(): void
    {
        parent::setUp();
    }

    public function testLandingPage(): void
    {
        $result = $this->get('/');
        $result->assertStatus(200);
        $result->assertSee('Sewa mobil online');
        $result->assertDontSee('Chat langsung dengan mitra dan pengemudi');
        $result->assertSee('Chat langsung dengan mitra');
    }

    public function testPhotoCreditsRouteRemoved(): void
    {
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->get('kredit');
    }

    public function testComplaintsHelpCenterRouteRemoved(): void
    {
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->withSession(['user' => ['id' => 1, 'role' => 'customer', 'status' => 'active']])->get('bantuan');
    }

    public function testAdminKeluhanRouteRemoved(): void
    {
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->withSession(['user' => ['id' => 1, 'role' => 'admin', 'status' => 'active']])->get('admin/keluhan');
    }

    public function testChatDriverRouteRemoved(): void
    {
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->withSession(['user' => ['id' => 1, 'role' => 'customer', 'status' => 'active']])->get('chat/pengemudi/DRV-123');
    }

    public function testCustomerRoutesLoad(): void
    {
        $customer = \App\Libraries\Store::first('users', fn ($u) => $u['role'] === 'customer');
        $session = ['user' => $customer];

        $res1 = $this->withSession($session)->get('beranda');
        $res1->assertStatus(200);

        $res2 = $this->withSession($session)->get('chat');
        $res2->assertStatus(200);

        $res3 = $this->withSession($session)->get('profil');
        $res3->assertStatus(200);
        $res3->assertDontSee('Bantuan dan Keluhan');

        $res4 = $this->withSession($session)->get('pesanan');
        $res4->assertStatus(200);
    }

    public function testAdminRoutesLoad(): void
    {
        $admin = \App\Libraries\Store::first('users', fn ($u) => $u['role'] === 'admin');
        $session = ['user' => $admin];

        $res1 = $this->withSession($session)->get('admin/dashboard');
        $res1->assertStatus(200);
        $res1->assertDontSee('admin/keluhan');

        $res2 = $this->withSession($session)->get('admin/pengaturan');
        $res2->assertStatus(200);
        $res2->assertDontSee('admin/keluhan');

        $res3 = $this->withSession($session)->get('admin/aktivitas');
        $res3->assertStatus(200);
        $res3->assertDontSee('admin/keluhan');
    }

    public function testPesananDetailWithDriverLoadsWithoutDriverChat(): void
    {
        // Find a booking with_driver
        $booking = \App\Libraries\Store::first('bookings', fn ($b) => $b['with_driver'] && in_array($b['status'], ['dikonfirmasi', 'aktif'], true));
        $customer = \App\Libraries\Store::get('users', (int) $booking['customer_id']);

        $res = $this->withSession(['user' => $customer])->get('pesanan/' . $booking['code']);
        $res->assertStatus(200);
        $res->assertDontSee('Chat pengemudi');
    }

    public function testPublicPagesLoad(): void
    {
        $res1 = $this->get('kontak');
        $res1->assertStatus(200);
        $res1->assertDontSee('menu Bantuan');

        $res2 = $this->get('privasi');
        $res2->assertStatus(200);
        $res2->assertDontSee('menu Bantuan');
    }

    public function testMitraRoutesLoad(): void
    {
        $mitra = \App\Libraries\Store::first('users', fn ($u) => $u['role'] === 'mitra');
        $session = ['user' => $mitra];

        $res1 = $this->withSession($session)->get('mitra/dashboard');
        $res1->assertStatus(200);

        $res2 = $this->withSession($session)->get('mitra/pesan');
        $res2->assertStatus(200);

        $res3 = $this->withSession($session)->get('mitra/profil');
        $res3->assertStatus(200);
        $res3->assertDontSee('Bantuan dan Keluhan');
    }

    public function testUnverifiedCustomerCannotBypassVerifikasi(): void
    {
        $id = \App\Libraries\Store::insert('users', [
            'role' => 'customer',
            'name' => 'Unverified Test',
            'email' => 'unverified-test@example.com',
            'phone' => '081200001111',
            'password_hash' => password_hash('Test1234', PASSWORD_BCRYPT),
            'status' => 'active',
            'verification_status' => 'unverified',
            'verification_note' => null,
            'created_at' => \App\Libraries\Drivana::now(),
            'updated_at' => \App\Libraries\Drivana::now(),
        ]);

        try {
            $session = ['user' => ['id' => $id, 'role' => 'customer']];

            $resBeranda = $this->withSession($session)->get('beranda');
            $resBeranda->assertRedirectTo(site_url('verifikasi'));

            $resBooking = $this->withSession($session)->get('booking/1');
            $resBooking->assertRedirectTo(site_url('verifikasi'));

            $resVerif = $this->withSession($session)->get('verifikasi');
            $resVerif->assertStatus(200);
        } finally {
            \App\Libraries\Store::remove('users', $id);
        }
    }

    public function testUnverifiedMitraCannotBypassVerifikasi(): void
    {
        $id = \App\Libraries\Store::insert('users', [
            'role' => 'mitra',
            'name' => 'Mitra Unverified',
            'business_name' => 'Mitra Unverified',
            'email' => 'mitra-unverified-test@example.com',
            'phone' => '081200002222',
            'whatsapp' => '081200002222',
            'password_hash' => password_hash('Test1234', PASSWORD_BCRYPT),
            'status' => 'active',
            'verification_status' => 'unverified',
            'verification_note' => null,
            'created_at' => \App\Libraries\Drivana::now(),
            'updated_at' => \App\Libraries\Drivana::now(),
        ]);

        try {
            $session = ['user' => ['id' => $id, 'role' => 'mitra']];

            $resDash = $this->withSession($session)->get('mitra/dashboard');
            $resDash->assertRedirectTo(site_url('mitra/verifikasi'));

            $resVerif = $this->withSession($session)->get('mitra/verifikasi');
            $resVerif->assertStatus(200);
        } finally {
            \App\Libraries\Store::remove('users', $id);
        }
    }

    public function testUploadLimitFilterToBytes(): void
    {
        $this->assertSame(8388608, \App\Filters\UploadLimitFilter::toBytes('8M'));
        $this->assertSame(524288, \App\Filters\UploadLimitFilter::toBytes('512K'));
        $this->assertSame(2147483648, \App\Filters\UploadLimitFilter::toBytes('2G'));
        $this->assertSame(0, \App\Filters\UploadLimitFilter::toBytes('0'));
    }

    public function testAdminDashboardAndUserManagementCases(): void
    {
        $admin = \App\Libraries\Store::first('users', fn ($u) => $u['role'] === 'admin');
        $session = ['user' => $admin];

        // TC-A01, TC-A02, TC-A03: Admin Dashboard summary, 7-day trend, recent activities
        $dash = $this->withSession($session)->get('admin/dashboard');
        $dash->assertStatus(200);
        $dash->assertSee('Booking Aktif Hari Ini');
        $dash->assertSee('booking bulan ini');
        $dash->assertSee('Pendapatan Bulan Ini');
        $dash->assertSee('Ringkasan Pengguna');
        $dash->assertSee('Tren Verifikasi');
        $dash->assertSee('7 hari terakhir');
        $dash->assertSee('Aktivitas Terbaru');

        // TC-A04: Admin Pengguna list
        $users = $this->withSession($session)->get('admin/pengguna');
        $users->assertStatus(200);
        $users->assertSee('Budi Hartono');
        $users->assertSee('budi.h@mail.drivana.test');

        // TC-A05: Filter Customer (Penyewa)
        $cust = $this->withSession($session)->get('admin/pengguna?peran=customer');
        $cust->assertStatus(200);
        $cust->assertSee('Budi Hartono');
        $cust->assertDontSee('Rental Jaya Abadi');

        // TC-A06: Filter Mitra
        $mitra = $this->withSession($session)->get('admin/pengguna?peran=mitra');
        $mitra->assertStatus(200);
        $mitra->assertSee('Rental Jaya Abadi');
        $mitra->assertDontSee('Budi Hartono');

        // TC-A07: Search Budi Hartono
        $search = $this->withSession($session)->get('admin/pengguna?q=Budi+Hartono&peran=');
        $search->assertStatus(200);
        $search->assertSee('Budi Hartono');
        $search->assertDontSee('Maulida Rahmah');

        // TC-A08 & TC-A09: Deactivate and reactivate Budi Hartono
        $budi = \App\Libraries\Store::first('users', fn ($u) => $u['email'] === 'budi.h@mail.drivana.test');
        $this->assertSame('active', $budi['status']);

        $this->withSession($session)->post('admin/pengguna/' . $budi['id'] . '/status', [csrf_token() => csrf_hash()])->assertRedirect();
        $budiOff = \App\Libraries\Store::get('users', (int) $budi['id']);
        $this->assertSame('inactive', $budiOff['status']);

        $pageOff = $this->withSession($session)->get('admin/pengguna?q=Budi+Hartono');
        $pageOff->assertSee('Akun dinonaktifkan');
        $pageOff->assertSee('Aktifkan kembali');

        $this->withSession($session)->post('admin/pengguna/' . $budi['id'] . '/status', [csrf_token() => csrf_hash()])->assertRedirect();
        $budiOn = \App\Libraries\Store::get('users', (int) $budi['id']);
        $this->assertSame('active', $budiOn['status']);

        $pageOn = $this->withSession($session)->get('admin/pengguna?q=Budi+Hartono');
        $pageOn->assertDontSee('Akun dinonaktifkan');
        $pageOn->assertSee('Nonaktifkan akun');
    }
}
