<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Models\AdminModel;
use App\Models\OrderModel;
use App\Models\UserModel;
use App\Services\AdminAuthService;
use App\Services\GoogleAuthService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class AdminAuthFeatureTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();
        service('cache')->clean();
        \Config\Services::resetSingle('throttler');
    }

    protected function tearDown(): void
    {
        service('cache')->clean();
        \Config\Services::resetSingle('throttler');
        parent::tearDown();
    }

    private function createAdmin(string $username = 'vault_admin', string $password = 'ValidAdminPass123!', int $isActive = 1): array
    {
        $id = (int) model(AdminModel::class)->insert([
            'username'        => strtolower($username),
            'name'            => 'Vault Master',
            'password_hash'   => password_hash($password, PASSWORD_DEFAULT),
            'is_active'       => $isActive,
            'failed_attempts' => 0,
            'locked_until'    => null,
        ], true);

        return model(AdminModel::class)->find($id);
    }

    private function buildAdminSession(array $admin, ?int $loggedInAt = null, ?int $lastActivity = null): array
    {
        $now = time();

        return [
            AdminAuthService::SESSION_KEY => [
                'id'            => (int) $admin['id'],
                'username'      => (string) $admin['username'],
                'name'          => (string) $admin['name'],
                'logged_in_at'  => $loggedInAt ?? $now,
                'last_activity' => $lastActivity ?? $now,
            ],
        ];
    }

    public function testAdminLoginSuccessAndDashboardNoStoreHeader(): void
    {
        $password = 'SuperSecureAdminPass#99';
        $admin    = $this->createAdmin('Ops.Admin', $password);

        // Login form renders with noindex and Cache-Control: no-store
        $formRes = $this->get('/admin/login');
        $formRes->assertStatus(200);
        $this->assertStringContainsString('noindex,nofollow', $formRes->getBody());
        $this->assertStringContainsString('Admin Dashboard', $formRes->getBody());
        $this->assertStringContainsString('no-store', $formRes->response()->getHeaderLine('Cache-Control'));

        // Successful login (case-insensitive username normalized to lowercase)
        $loginRes = $this->post('/admin/login', [
            csrf_token() => csrf_hash(),
            'username'   => 'OPS.ADMIN',
            'password'   => $password,
        ]);
        $loginRes->assertRedirectTo('/admin');

        $sessionAdmin = session()->get(AdminAuthService::SESSION_KEY);
        $this->assertIsArray($sessionAdmin);
        $this->assertSame((int) $admin['id'], $sessionAdmin['id']);
        $this->assertSame('ops.admin', $sessionAdmin['username']);
        $this->assertSame('Vault Master', $sessionAdmin['name']);
        $this->assertArrayHasKey('logged_in_at', $sessionAdmin);
        $this->assertArrayHasKey('last_activity', $sessionAdmin);

        $fresh = model(AdminModel::class)->find((int) $admin['id']);
        $this->assertNotNull($fresh['last_login_at']);
        $this->assertSame(0, (int) $fresh['failed_attempts']);

        // Dashboard accessible and has Cache-Control: no-store
        $dashRes = $this->withSession([AdminAuthService::SESSION_KEY => $sessionAdmin])->get('/admin');
        $dashRes->assertStatus(200);
        $this->assertStringContainsString('no-store', $dashRes->response()->getHeaderLine('Cache-Control'));
        $this->assertStringContainsString('noindex,nofollow', $dashRes->getBody());
    }

    public function testWrongPasswordUnknownUserAndInactiveAdminReturnIdenticalMessage(): void
    {
        $this->createAdmin('active_admin', 'CorrectAdminPass123!', 1);
        $this->createAdmin('inactive_admin', 'CorrectAdminPass123!', 0);

        $wrongPass = $this->post('/admin/login', [
            csrf_token() => csrf_hash(),
            'username'   => 'active_admin',
            'password'   => 'WrongPassword123!',
        ]);
        $wrongPass->assertRedirectTo('/admin/login');
        $msgWrongPass = session()->getFlashdata('admin_login_error');

        $unknown = $this->post('/admin/login', [
            csrf_token() => csrf_hash(),
            'username'   => 'does_not_exist',
            'password'   => 'WrongPassword123!',
        ]);
        $unknown->assertRedirectTo('/admin/login');
        $msgUnknown = session()->getFlashdata('admin_login_error');

        $inactive = $this->post('/admin/login', [
            csrf_token() => csrf_hash(),
            'username'   => 'inactive_admin',
            'password'   => 'CorrectAdminPass123!',
        ]);
        $inactive->assertRedirectTo('/admin/login');
        $msgInactive = session()->getFlashdata('admin_login_error');

        $this->assertSame(AdminAuthService::GENERIC_ERROR, $msgWrongPass);
        $this->assertSame($msgWrongPass, $msgUnknown);
        $this->assertSame($msgWrongPass, $msgInactive);
        $this->assertNull(session()->get(AdminAuthService::SESSION_KEY));
    }

    public function testLockoutAfterFiveFailuresAndUnlockAfterExpiry(): void
    {
        $password = 'CorrectAdminPass123!';
        $admin    = $this->createAdmin('lock_me', $password);

        for ($i = 1; $i <= 5; $i++) {
            $res = $this->post('/admin/login', [
                csrf_token() => csrf_hash(),
                'username'   => 'lock_me',
                'password'   => 'WrongPassword123!',
            ]);
            $res->assertRedirectTo('/admin/login');
            $this->assertSame(AdminAuthService::GENERIC_ERROR, session()->getFlashdata('admin_login_error'));
        }

        $locked = model(AdminModel::class)->find((int) $admin['id']);
        $this->assertSame(5, (int) $locked['failed_attempts']);
        $this->assertNotNull($locked['locked_until']);

        // Even the RIGHT password must be rejected during lockout
        $duringLock = $this->post('/admin/login', [
            csrf_token() => csrf_hash(),
            'username'   => 'lock_me',
            'password'   => $password,
        ]);
        $duringLock->assertRedirectTo('/admin/login');
        $this->assertSame(AdminAuthService::GENERIC_ERROR, session()->getFlashdata('admin_login_error'));
        $this->assertNull(session()->get(AdminAuthService::SESSION_KEY));

        // Simulate lock window passing (expired 1 minute ago)
        model(AdminModel::class)->update((int) $admin['id'], [
            'locked_until' => date('Y-m-d H:i:s', time() - 60),
        ]);

        $afterUnlock = $this->post('/admin/login', [
            csrf_token() => csrf_hash(),
            'username'   => 'lock_me',
            'password'   => $password,
        ]);
        $afterUnlock->assertRedirectTo('/admin');

        $unlocked = model(AdminModel::class)->find((int) $admin['id']);
        $this->assertSame(0, (int) $unlocked['failed_attempts']);
        $this->assertNull($unlocked['locked_until']);
    }

    public function testAdminLoginIpThrottleReturns429(): void
    {
        $this->createAdmin('throttle_admin', 'CorrectAdminPass123!');

        for ($i = 1; $i <= 10; $i++) {
            $res = $this->post('/admin/login', [
                csrf_token() => csrf_hash(),
                'username'   => 'throttle_admin',
                'password'   => 'WrongPassword123!',
            ]);
            $this->assertTrue(
                $res->isRedirect(),
                "Attempt {$i} should redirect, got HTTP " . $res->response()->getStatusCode()
            );
            $res->assertRedirectTo('/admin/login');
        }

        // 11th attempt within the same minute from the same IP -> HTTP 429
        $throttled = $this->post('/admin/login', [
            csrf_token() => csrf_hash(),
            'username'   => 'throttle_admin',
            'password'   => 'CorrectAdminPass123!',
        ]);
        $throttled->assertStatus(429);
        $this->assertStringContainsString('Terlalu banyak percobaan login', $throttled->getBody());
    }

    public function testIdleTimeoutAbsoluteLifetimeAndDisabledAdminAreEnforced(): void
    {
        $admin = $this->createAdmin('session_admin', 'CorrectAdminPass123!');

        // Idle timeout > 60 minutes
        $idleSession = $this->buildAdminSession($admin, time() - 7200, time() - 3601);
        $idleRes     = $this->withSession($idleSession)->get('/admin');
        $idleRes->assertRedirectTo('/admin/login');
        $this->assertNull(session()->get(AdminAuthService::SESSION_KEY));

        // Absolute lifetime > 8 hours
        $absSession = $this->buildAdminSession($admin, time() - 28801, time() - 10);
        $absRes     = $this->withSession($absSession)->get('/admin');
        $absRes->assertRedirectTo('/admin/login');

        // Disabled after login -> kicked out on next request
        $activeSession = $this->buildAdminSession($admin);
        model(AdminModel::class)->update((int) $admin['id'], ['is_active' => 0]);
        $disabledRes = $this->withSession($activeSession)->get('/admin');
        $disabledRes->assertRedirectTo('/admin/login');
    }

    public function testGuestAndBuyerRedirectedAndAjaxReturns401WithAdminLoginUrl(): void
    {
        $buyerSession = [
            'user' => [
                'id'    => 99,
                'name'  => 'Buyer',
                'email' => 'buyer@example.com',
                'role'  => UserModel::ROLE_BUYER,
            ],
        ];

        // HTML redirect
        $this->get('/admin')->assertRedirectTo('/admin/login');
        $this->withSession($buyerSession)->get('/admin')->assertRedirectTo('/admin/login');

        // AJAX 401 JSON
        $ajaxGuest = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'])
            ->get('/admin/products/1/json');
        $ajaxGuest->assertStatus(401);
        $json = json_decode($ajaxGuest->getJSON(), true);
        $this->assertFalse($json['ok']);
        $this->assertTrue($json['authRequired']);
        $this->assertStringContainsString('/admin/login', $json['loginUrl']);
        $this->assertNotEmpty($json['csrf']);

        $ajaxBuyer = $this->withSession($buyerSession)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'])
            ->get('/admin/products/1/json');
        $ajaxBuyer->assertStatus(401);
    }

    public function testLogoutClearsOnlyAdminSessionAndPreservesBuyerSession(): void
    {
        $admin   = $this->createAdmin('logout_admin', 'CorrectAdminPass123!');
        $session = array_merge($this->buildAdminSession($admin), [
            'user' => [
                'id'    => 42,
                'name'  => 'Buyer Kept',
                'email' => 'buyer@example.com',
                'role'  => UserModel::ROLE_BUYER,
            ],
            'cart' => [1, 2],
        ]);

        $res = $this->withSession($session)->post('/admin/logout', [
            csrf_token() => csrf_hash(),
        ]);
        $res->assertRedirectTo('/admin/login');

        $this->assertNull(session()->get(AdminAuthService::SESSION_KEY));
        $this->assertNotNull(session()->get('user'));
        $this->assertSame([1, 2], session()->get('cart'));
    }

    public function testChangePasswordWorksAndUpdatesCredentials(): void
    {
        $oldPass = 'OldAdminPassword123!';
        $newPass = 'NewAdminPassword456!';
        $admin   = $this->createAdmin('pw_admin', $oldPass);
        $session = $this->buildAdminSession($admin);

        // Wrong current password rejected
        $failRes = $this->withSession($session)->post('/admin/account/password', [
            csrf_token()           => csrf_hash(),
            'current_password'     => 'WrongCurrentPass!',
            'new_password'         => $newPass,
            'new_password_confirm' => $newPass,
        ]);
        $failRes->assertRedirectTo('/admin/account');
        $this->assertArrayHasKey('current_password', session()->getFlashdata('password_errors') ?? []);

        // Valid change succeeds
        $okRes = $this->withSession($session)->post('/admin/account/password', [
            csrf_token()           => csrf_hash(),
            'current_password'     => $oldPass,
            'new_password'         => $newPass,
            'new_password_confirm' => $newPass,
        ]);
        $okRes->assertRedirectTo('/admin/account');

        // Old password no longer works; new password works
        $service = new AdminAuthService();
        $this->assertFalse($service->attempt('pw_admin', $oldPass, '127.0.0.1')['ok']);
        $this->assertTrue($service->attempt('pw_admin', $newPass, '127.0.0.1')['ok']);
    }

    public function testBuyerRegistrationNeverGrantsAdminAndIsThrottledAndCappedAt72(): void
    {
        // Even if ADMIN_EMAILS exists in env, registration must always yield buyer
        putenv('ADMIN_EMAILS=boss@pocketthrift.id');
        $_ENV['ADMIN_EMAILS'] = 'boss@pocketthrift.id';

        try {
            $res = $this->post('/auth/register', [
                csrf_token()       => csrf_hash(),
                'name'             => 'Not An Admin',
                'email'            => 'boss@pocketthrift.id',
                'password'         => 'ValidBuyerPass123',
                'password_confirm' => 'ValidBuyerPass123',
                'redirect'         => '/',
            ]);
            $res->assertRedirectTo('/');

            $user = model(UserModel::class)->findByEmail('boss@pocketthrift.id');
            $this->assertNotNull($user);
            $this->assertSame(UserModel::ROLE_BUYER, $user['role']);
            $this->assertSame(UserModel::ROLE_BUYER, session()->get('user')['role']);

            // Password > 72 chars rejected on register
            $longPass = str_repeat('a', 73);
            $longRes  = $this->post('/auth/register', [
                csrf_token()       => csrf_hash(),
                'name'             => 'Too Long',
                'email'            => 'longpass@example.com',
                'password'         => $longPass,
                'password_confirm' => $longPass,
                'redirect'         => '/',
            ]);
            $longRes->assertRedirect();
            $this->assertArrayHasKey('password', session()->getFlashdata('auth_errors') ?? []);

            // Buyer login throttled after 5 attempts per minute per IP + email
            for ($i = 1; $i <= 5; $i++) {
                $try = $this->post('/auth/login', [
                    csrf_token() => csrf_hash(),
                    'email'      => 'boss@pocketthrift.id',
                    'password'   => 'WrongPassword1',
                    'redirect'   => '/',
                ]);
                $try->assertRedirect();
            }

            $blocked = $this->post('/auth/login', [
                csrf_token() => csrf_hash(),
                'email'      => 'boss@pocketthrift.id',
                'password'   => 'ValidBuyerPass123',
                'redirect'   => '/',
            ]);
            $blocked->assertStatus(429);
        } finally {
            putenv('ADMIN_EMAILS');
            unset($_ENV['ADMIN_EMAILS']);
        }
    }

    public function testGoogleLinkingClearsPresetPasswordHashAndRejectsUnverifiedEmail(): void
    {
        $userModel = model(UserModel::class);
        $userId    = (int) $userModel->insert([
            'google_id'     => null,
            'name'          => 'Pre Hijacked',
            'email'         => 'victim@example.com',
            'password_hash' => password_hash('AttackerSetPass123', PASSWORD_DEFAULT),
            'role'          => UserModel::ROLE_BUYER,
        ], true);

        $googleService = new GoogleAuthService();

        // Unverified email must be rejected
        $threw = false;
        try {
            $googleService->upsertUser('google-sub-unverified', 'Victim', 'victim@example.com', null, false);
        } catch (\DomainException $e) {
            $threw = true;
        }
        $this->assertTrue($threw);

        // Password hash must still be untouched after rejected attempt
        $stillOld = $userModel->find($userId);
        $this->assertNotEmpty($stillOld['password_hash']);
        $this->assertNull($stillOld['google_id']);

        // Verified Google login links account, clears password_hash, keeps role=buyer
        $linked = $googleService->upsertUser('google-sub-verified', 'Real Owner', 'victim@example.com', null, true);
        $this->assertSame('google-sub-verified', $linked['google_id']);
        $this->assertNull($linked['password_hash']);
        $this->assertSame(UserModel::ROLE_BUYER, $linked['role']);
    }

    public function testAdminLegacyProofRouteWorksForAdminAndBlocksBuyer(): void
    {
        $admin = $this->createAdmin('proof_admin', 'CorrectAdminPass123!');
        $buyer = model(UserModel::class)->insert([
            'google_id' => 'g-proof-buyer',
            'name'      => 'Proof Buyer',
            'email'     => 'proofbuyer@example.com',
            'role'      => UserModel::ROLE_BUYER,
        ], true);

        $proofDir = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'proofs';
        if (! is_dir($proofDir)) {
            mkdir($proofDir, 0775, true);
        }
        $filename  = 'test-legacy-admin-proof.txt';
        $fullPath  = $proofDir . DIRECTORY_SEPARATOR . $filename;
        file_put_contents($fullPath, 'legacy-proof-bytes');

        try {
            model(OrderModel::class)->insert([
                'order_number'       => 'PKT-LEGACY-9999',
                'user_id'            => (int) $buyer,
                'status'             => OrderModel::STATUS_ORDER_CREATED,
                'recipient_name'     => 'Proof Buyer',
                'recipient_phone'    => '081234567890',
                'address'            => 'Jl. Kemang No. 1',
                'province'           => 'DKI Jakarta',
                'city'               => 'Jakarta Selatan',
                'postal_code'        => '12730',
                'payment_proof_path' => 'proofs/' . $filename,
                'subtotal'           => 100000,
                'shipping_fee'       => 18000,
                'total'              => 118000,
                'expires_at'         => date('Y-m-d H:i:s', time() + 900),
            ]);

            // Buyer redirected to /admin/login
            $buyerSession = ['user' => ['id' => (int) $buyer, 'name' => 'Proof Buyer', 'email' => 'proofbuyer@example.com', 'role' => 'buyer']];
            $this->withSession($buyerSession)->get('/admin/orders/PKT-LEGACY-9999/proof')->assertRedirectTo('/admin/login');

            // Admin can read legacy proof file
            $adminRes = $this->withSession($this->buildAdminSession($admin))->get('/admin/orders/PKT-LEGACY-9999/proof');
            $adminRes->assertStatus(200);
            $this->assertSame('legacy-proof-bytes', $adminRes->response()->getBody());
        } finally {
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }
    }

    public function testBuyerHeaderNeverRendersAdminLinkEvenWithForgedRole(): void
    {
        $html = view('partials/header', [
            'activeNav' => 'home',
        ]);
        $this->assertStringNotContainsString('Admin Console', $html);

        session()->set('user', [
            'id'    => 1,
            'name'  => 'Forged User',
            'email' => 'forged@example.com',
            'role'  => 'admin',
        ]);
        $htmlWithUser = view('partials/header', [
            'activeNav' => 'home',
        ]);
        $this->assertStringNotContainsString('Admin Console', $htmlWithUser);
        $this->assertStringNotContainsString(site_url('admin'), $htmlWithUser);
        session()->remove('user');
    }
}
