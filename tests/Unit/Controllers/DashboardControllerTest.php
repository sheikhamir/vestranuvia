<?php

namespace Tests\Unit\Controllers;

use PHPUnit\Framework\TestCase;
use App\Controllers\DashboardController;

class DashboardControllerTest extends TestCase
{
    private $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $this->controller = new DashboardController();
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        parent::tearDown();
    }

    public function testDashboardControllerExtendsBaseController()
    {
        $this->assertInstanceOf(\App\Core\Controller::class, $this->controller);
    }

    public function testDashboardControllerHasIndexMethod()
    {
        $this->assertTrue(method_exists($this->controller, 'index'));
    }

    public function testIndexMethodIsCallable()
    {
        $this->assertTrue(is_callable([$this->controller, 'index']));
    }
}
