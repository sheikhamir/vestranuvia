<?php

namespace Tests\Unit\Controllers;

use PHPUnit\Framework\TestCase;
use App\Controllers\AuthController;

class AuthControllerTest extends TestCase
{
    private $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $this->controller = new AuthController();
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        parent::tearDown();
    }

    public function testAuthControllerExtendsBaseController()
    {
        $this->assertInstanceOf(\App\Core\Controller::class, $this->controller);
    }

    public function testAuthControllerHasLoginMethod()
    {
        $this->assertTrue(method_exists($this->controller, 'login'));
    }

    public function testAuthControllerHasLogoutMethod()
    {
        $this->assertTrue(method_exists($this->controller, 'logout'));
    }

    public function testLoginMethodIsCallable()
    {
        $this->assertTrue(is_callable([$this->controller, 'login']));
    }

    public function testLogoutMethodIsCallable()
    {
        $this->assertTrue(is_callable([$this->controller, 'logout']));
    }
}
