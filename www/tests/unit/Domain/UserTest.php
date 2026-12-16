<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class UserTest extends TestCase
{
    public function testConstantsMatchModelUser(): void
    {
        // Domain constants MUST stay in sync with Model_User (DB column values)
        $this->assertSame(Model_User::ADMIN, Domain_User::ROLE_ADMIN);
        $this->assertSame(Model_User::TEACHER, Domain_User::ROLE_TEACHER);
        $this->assertSame(Model_User::REGISTERED, Domain_User::ROLE_REGISTERED);
        $this->assertSame(Model_User::BANNED, Domain_User::STATUS_BANNED);
        $this->assertSame(Model_User::STANDARD, Domain_User::STATUS_NORMAL);
    }

    public function testCreateUserWithDefaults(): void
    {
        $user = new Domain_User();

        $this->assertNull($user->id);
        $this->assertEquals('', $user->email);
        $this->assertEquals('', $user->name);
        $this->assertEquals(Domain_User::ROLE_REGISTERED, $user->role);
        $this->assertFalse($user->is_confirmed);
    }

    public function testCreateUserWithData(): void
    {
        $data = [
            'id' => 1,
            'email' => 'test@example.com',
            'name' => 'Test User',
            'role' => Domain_User::ROLE_ADMIN,
            'is_confirmed' => true,
        ];

        $user = new Domain_User($data);

        $this->assertEquals(1, $user->id);
        $this->assertEquals('test@example.com', $user->email);
        $this->assertEquals('Test User', $user->name);
        $this->assertEquals(Domain_User::ROLE_ADMIN, $user->role);
        $this->assertTrue($user->is_confirmed);
    }

    public function testIsAdmin(): void
    {
        $user = new Domain_User(['role' => Domain_User::ROLE_ADMIN]);
        $this->assertTrue($user->isAdmin());

        $user = new Domain_User(['role' => Domain_User::ROLE_TEACHER]);
        $this->assertFalse($user->isAdmin());

        $user = new Domain_User(['role' => Domain_User::ROLE_REGISTERED]);
        $this->assertFalse($user->isAdmin());
    }

    public function testIsTeacher(): void
    {
        $user = new Domain_User(['role' => Domain_User::ROLE_TEACHER]);
        $this->assertTrue($user->isTeacher());

        $user = new Domain_User(['role' => Domain_User::ROLE_ADMIN]);
        $this->assertTrue($user->isTeacher());

        $user = new Domain_User(['role' => Domain_User::ROLE_REGISTERED]);
        $this->assertFalse($user->isTeacher());
    }

    public function testIsBanned(): void
    {
        $user = new Domain_User(['status' => Domain_User::STATUS_BANNED]);
        $this->assertTrue($user->isBanned());

        $user = new Domain_User(['status' => Domain_User::STATUS_NORMAL]);
        $this->assertFalse($user->isBanned());
    }

    public function testIsConfirmed(): void
    {
        $user = new Domain_User(['is_confirmed' => true]);
        $this->assertTrue($user->isConfirmed());

        $user = new Domain_User(['is_confirmed' => false]);
        $this->assertFalse($user->isConfirmed());
    }

    public function testHasPassword(): void
    {
        $user = new Domain_User(['password' => 'hash']);
        $this->assertTrue($user->hasPassword());

        $user = new Domain_User();
        $this->assertFalse($user->hasPassword());
    }

    public function testGetRoleName(): void
    {
        $this->assertEquals('admin', (new Domain_User(['role' => Domain_User::ROLE_ADMIN]))->getRoleName());
        $this->assertEquals('teacher', (new Domain_User(['role' => Domain_User::ROLE_TEACHER]))->getRoleName());
        $this->assertEquals('registered', (new Domain_User(['role' => Domain_User::ROLE_REGISTERED]))->getRoleName());
        $this->assertEquals('unknown', (new Domain_User(['role' => 99]))->getRoleName());
    }
}