<?php

use App\Database\Seeds\DatabaseSeeder;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class EmailAuthTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;

    public function testRegisterSuccessHashesPasswordAndAutoLogsIn(): void
    {
        $plainPassword = 'SecretPassword123';

        $result = $this->withSession(['cart' => [1]])->post('/auth/register', [
            csrf_token()       => csrf_hash(),
            'name'             => 'Nadia Putri',
            'email'            => 'Nadia.Putri@Example.com',
            'password'         => $plainPassword,
            'password_confirm' => $plainPassword,
            'redirect'         => '/cart',
        ]);

        $result->assertRedirectTo('/cart');

        $userModel = model(UserModel::class);
        $user      = $userModel->findByEmail('nadia.putri@example.com');

        $this->assertNotNull($user);
        $this->assertNull($user['google_id']);
        $this->assertSame('Nadia Putri', $user['name']);
        $this->assertSame(UserModel::ROLE_BUYER, $user['role']);
        $this->assertNotEmpty($user['password_hash']);
        $this->assertNotSame($plainPassword, $user['password_hash']);
        $this->assertTrue(password_verify($plainPassword, (string) $user['password_hash']));

        $sessionUser = session()->get('user');
        $this->assertIsArray($sessionUser);
        $this->assertSame((int) $user['id'], $sessionUser['id']);
        $this->assertSame('nadia.putri@example.com', $sessionUser['email']);
        $this->assertSame([1], session()->get('cart'));
    }

    public function testRegisterFailsOnDuplicateEmailOrPasswordMismatch(): void
    {
        $userModel = model(UserModel::class);
        $userModel->insert([
            'google_id'     => null,
            'name'          => 'Existing User',
            'email'         => 'existing@example.com',
            'password_hash' => password_hash('Password123', PASSWORD_DEFAULT),
            'role'          => UserModel::ROLE_BUYER,
        ]);

        // Duplicate email
        $dupResult = $this->post('/auth/register', [
            csrf_token()       => csrf_hash(),
            'name'             => 'Another User',
            'email'            => 'existing@example.com',
            'password'         => 'Password123',
            'password_confirm' => 'Password123',
            'redirect'         => '/cart',
        ]);

        $dupResult->assertRedirect();
        $dupErrors = session()->getFlashdata('auth_errors');
        $this->assertIsArray($dupErrors);
        $this->assertArrayHasKey('email', $dupErrors);
        $this->assertSame('register', session()->getFlashdata('auth_tab'));
        $this->assertNull(session()->get('user'));

        // Password confirmation mismatch
        $mismatchResult = $this->post('/auth/register', [
            csrf_token()       => csrf_hash(),
            'name'             => 'Fresh User',
            'email'            => 'fresh@example.com',
            'password'         => 'Password123',
            'password_confirm' => 'Different999',
            'redirect'         => '/',
        ]);

        $mismatchResult->assertRedirect();
        $mismatchErrors = session()->getFlashdata('auth_errors');
        $this->assertIsArray($mismatchErrors);
        $this->assertArrayHasKey('password_confirm', $mismatchErrors);
        $this->assertSame('register', session()->getFlashdata('auth_tab'));
        $this->assertNull($userModel->findByEmail('fresh@example.com'));
        $this->assertNull(session()->get('user'));
    }

    public function testLoginSuccessRedirectsToCartAndBlocksOpenRedirect(): void
    {
        $userModel = model(UserModel::class);
        $userId    = (int) $userModel->insert([
            'google_id'     => null,
            'name'          => 'Raka Pratama',
            'email'         => 'raka@example.com',
            'password_hash' => password_hash('MyStrongPass99', PASSWORD_DEFAULT),
            'role'          => UserModel::ROLE_BUYER,
        ], true);

        $loginResult = $this->post('/auth/login', [
            csrf_token() => csrf_hash(),
            'email'      => 'RAKA@example.com',
            'password'   => 'MyStrongPass99',
            'redirect'   => '/cart',
        ]);

        $loginResult->assertRedirectTo('/cart');
        $sessionUser = session()->get('user');
        $this->assertIsArray($sessionUser);
        $this->assertSame($userId, $sessionUser['id']);
        $this->assertSame('raka@example.com', $sessionUser['email']);

        // Open redirect attempt must fall back to '/'
        $evilRedirectResult = $this->post('/auth/login', [
            csrf_token() => csrf_hash(),
            'email'      => 'raka@example.com',
            'password'   => 'MyStrongPass99',
            'redirect'   => 'https://evil.example.com/phish',
        ]);

        $evilRedirectResult->assertRedirectTo('/');

        // Protocol-relative redirect must also fall back to '/'
        $protoRelResult = $this->post('/auth/login', [
            csrf_token() => csrf_hash(),
            'email'      => 'raka@example.com',
            'password'   => 'MyStrongPass99',
            'redirect'   => '//evil.example.com/phish',
        ]);

        $protoRelResult->assertRedirectTo('/');
    }

    public function testLoginFailsOnWrongPasswordAndGoogleOnlyAccount(): void
    {
        $userModel = model(UserModel::class);

        $userModel->insert([
            'google_id'     => null,
            'name'          => 'Email User',
            'email'         => 'emailuser@example.com',
            'password_hash' => password_hash('CorrectPass123', PASSWORD_DEFAULT),
            'role'          => UserModel::ROLE_BUYER,
        ]);

        $userModel->insert([
            'google_id'     => 'google-oauth-sub-999',
            'name'          => 'Google User',
            'email'         => 'googleuser@example.com',
            'password_hash' => null,
            'role'          => UserModel::ROLE_BUYER,
        ]);

        // Wrong password
        $wrongPass = $this->post('/auth/login', [
            csrf_token() => csrf_hash(),
            'email'      => 'emailuser@example.com',
            'password'   => 'WrongPass999',
            'redirect'   => '/cart',
        ]);

        $wrongPass->assertRedirect();
        $this->assertSame('Email atau kata sandi salah.', session()->getFlashdata('auth_error'));
        $this->assertSame('login', session()->getFlashdata('auth_tab'));
        $this->assertNull(session()->get('user'));

        // Google-only account trying password login
        $googleAttempt = $this->post('/auth/login', [
            csrf_token() => csrf_hash(),
            'email'      => 'googleuser@example.com',
            'password'   => 'AnyPassword123',
            'redirect'   => '/cart',
        ]);

        $googleAttempt->assertRedirect();
        $this->assertSame(
            'Email ini terdaftar melalui Google. Silakan masuk dengan tombol Google.',
            session()->getFlashdata('auth_error')
        );
        $this->assertSame('login', session()->getFlashdata('auth_tab'));
        $this->assertNull(session()->get('user'));
    }

    public function testLogoutClearsSessionAndRedirectsHome(): void
    {
        $result = $this->withSession([
            'user' => [
                'id'         => 99,
                'name'       => 'Logged In Buyer',
                'email'      => 'buyer@example.com',
                'avatar_url' => null,
                'role'       => UserModel::ROLE_BUYER,
            ],
        ])->post('/logout', [
            csrf_token() => csrf_hash(),
        ]);

        $result->assertRedirectTo('/');
        $this->assertNull(session()->get('user'));
    }
}
