<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class UserTest extends TestCase
{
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

        $user = new Domain_User(['role' => Domain_User::ROLE_REGISTERED]);
        $this->assertFalse($user->isAdmin());
    }

    public function testIsTeacher(): void
    {
        $user = new Domain_User(['role' => Domain_User::ROLE_TEACHER]);
        $this->assertTrue($user->isTeacher());

        $user = new Domain_User(['role' => Domain_User::ROLE_REGISTERED]);
        $this->assertFalse($user->isTeacher());
    }

    public function testIsBanned(): void
    {
        $user = new Domain_User(['role' => Domain_User::ROLE_BANNED]);
        $this->assertTrue($user->isBanned());

        $user = new Domain_User(['role' => Domain_User::ROLE_REGISTERED]);
        $this->assertFalse($user->isBanned());
    }

    public function testIsConfirmed(): void
    {
        $user = new Domain_User(['is_confirmed' => true]);
        $this->assertTrue($user->isConfirmed());

        $user = new Domain_User(['is_confirmed' => false]);
        $this->assertFalse($user->isConfirmed());
    }
}