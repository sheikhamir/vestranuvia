<?php

namespace Tests\Unit\Core;

use PHPUnit\Framework\TestCase;
use App\Core\Router;

class RouterTest extends TestCase
{
    private $router;

    protected function setUp(): void
    {
        parent::setUp();
        $this->router = new Router();
    }

    public function testRouterCanBeInstantiated()
    {
        $this->assertInstanceOf(Router::class, $this->router);
    }

    public function testRouterHasGetMethod()
    {
        $this->assertTrue(method_exists($this->router, 'get'));
    }

    public function testRouterHasPostMethod()
    {
        $this->assertTrue(method_exists($this->router, 'post'));
    }

    public function testRouterHasAnyMethod()
    {
        $this->assertTrue(method_exists($this->router, 'any'));
    }

    public function testRouterHasDispatchMethod()
    {
        $this->assertTrue(method_exists($this->router, 'dispatch'));
    }

    public function testGetMethodReturnsNull()
    {
        $result = $this->router->get('test', 'TestController', 'index');
        $this->assertNull($result);
    }

    public function testPostMethodReturnsNull()
    {
        $result = $this->router->post('test', 'TestController', 'index');
        $this->assertNull($result);
    }

    public function testAnyMethodReturnsNull()
    {
        $result = $this->router->any('test', 'TestController', 'index');
        $this->assertNull($result);
    }
}
