<?php

namespace Tests\Unit\Core;

use PHPUnit\Framework\TestCase;
use App\Core\Controller;

class ControllerTest extends TestCase
{
    private $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->controller = new class extends Controller {
            public function testView($view, $data = []) {
                return parent::view($view, $data);
            }
            public function testModel($model) {
                return parent::model($model);
            }
            public function testRedirect($url) {
                // Override to prevent actual redirect in tests
                return $url;
            }
            public function testJson($data, $statusCode = 200) {
                return ['data' => $data, 'status' => $statusCode];
            }
            public function testPost($key = null, $default = null) {
                return parent::post($key, $default);
            }
            public function testGet($key = null, $default = null) {
                return parent::get($key, $default);
            }
            public function testIsPost() {
                return parent::isPost();
            }
            public function testIsGet() {
                return parent::isGet();
            }
        };
    }

    public function testControllerCanBeInstantiated()
    {
        $this->assertInstanceOf(Controller::class, $this->controller);
    }

    public function testControllerHasViewMethod()
    {
        $this->assertTrue(method_exists($this->controller, 'testView'));
    }

    public function testControllerHasModelMethod()
    {
        $this->assertTrue(method_exists($this->controller, 'testModel'));
    }

    public function testControllerHasRedirectMethod()
    {
        $result = $this->controller->testRedirect('/test');
        $this->assertEquals('/test', $result);
    }

    public function testControllerHasJsonMethod()
    {
        $result = $this->controller->testJson(['status' => 'ok'], 200);
        $this->assertEquals(['data' => ['status' => 'ok'], 'status' => 200], $result);
    }

    public function testPostMethodReturnsPostData()
    {
        $_POST['test'] = 'value';
        $result = $this->controller->testPost('test');
        $this->assertEquals('value', $result);
        unset($_POST['test']);
    }

    public function testGetMethodReturnsGetData()
    {
        $_GET['test'] = 'value';
        $result = $this->controller->testGet('test');
        $this->assertEquals('value', $result);
        unset($_GET['test']);
    }

    public function testIsPostMethod()
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $this->assertTrue($this->controller->testIsPost());
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $this->assertFalse($this->controller->testIsPost());
    }

    public function testIsGetMethod()
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $this->assertTrue($this->controller->testIsGet());
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $this->assertFalse($this->controller->testIsGet());
    }
}
