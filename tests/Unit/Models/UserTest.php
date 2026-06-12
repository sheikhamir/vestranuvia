<?php

namespace Tests\Unit\Models;

use PHPUnit\Framework\TestCase;
use App\Models\User;

class UserTest extends TestCase
{
    private $user;
    private $mockDb;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a mock database connection
        $this->mockDb = $this->createMock(\PDO::class);
        
        // Create User instance
        $this->user = new User();
    }

    public function testFindByUsernameOrEmailMethodExists()
    {
        // Test that the method exists and is callable
        $this->assertTrue(method_exists($this->user, 'findByUsernameOrEmail'));
        $this->assertTrue(is_callable([$this->user, 'findByUsernameOrEmail']));
    }

    public function testVerifyPasswordSuccess()
    {
        $password = 'password123';
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $result = $this->user->verifyPassword($password, $hashedPassword);
        
        $this->assertTrue($result);
    }

    public function testVerifyPasswordFailure()
    {
        $password = 'password123';
        $wrongPassword = 'wrongpassword';
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $result = $this->user->verifyPassword($wrongPassword, $hashedPassword);
        
        $this->assertFalse($result);
    }

    public function testUserModelExtendsBaseModel()
    {
        $this->assertInstanceOf(\App\Core\Model::class, $this->user);
    }

    public function testUserModelHasTableProperty()
    {
        $reflection = new \ReflectionClass($this->user);
        $property = $reflection->getProperty('table');
        $property->setAccessible(true);
        
        $this->assertEquals('users', $property->getValue($this->user));
    }

    // ---------- Role method tests ----------

    public function testValidRolesReturnsExpectedSet()
    {
        $roles = User::validRoles();
        $this->assertIsArray($roles);
        $this->assertContains('admin', $roles);
        $this->assertContains('user', $roles);
        $this->assertContains('viewer', $roles);
        $this->assertCount(3, $roles);
    }

    public function testValidRolesDoesNotContainUnknownRole()
    {
        $this->assertNotContains('superuser', User::validRoles());
        $this->assertNotContains('', User::validRoles());
    }

    public function testUpdateRoleReturnsFalseForInvalidRole()
    {
        // updateRole validates the role before hitting the DB
        $result = $this->user->updateRole(999, 'superuser');
        $this->assertFalse($result);
    }

    public function testUpdateRoleReturnsFalseForEmptyRole()
    {
        $result = $this->user->updateRole(999, '');
        $this->assertFalse($result);
    }

    public function testGetRoleMethodExists()
    {
        $this->assertTrue(method_exists($this->user, 'getRole'));
    }

    public function testUpdateRoleMethodExists()
    {
        $this->assertTrue(method_exists($this->user, 'updateRole'));
    }

    public function testHasRoleMethodExists()
    {
        $this->assertTrue(method_exists($this->user, 'hasRole'));
    }

    public function testIsAdminMethodExists()
    {
        $this->assertTrue(method_exists($this->user, 'isAdmin'));
    }

    public function testGetUsersByRoleMethodExists()
    {
        $this->assertTrue(method_exists($this->user, 'getUsersByRole'));
    }
}
