<?php

namespace Tests\Unit\Core;

use PHPUnit\Framework\TestCase;
use App\Core\Model;

class ModelTest extends TestCase
{
    private $model;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create an anonymous class that extends Model for testing
        $this->model = new class extends Model {
            protected $table = 'test_table';
            
            public function getTable() {
                return $this->table;
            }
        };
    }

    public function testModelCanBeInstantiated()
    {
        $this->assertInstanceOf(Model::class, $this->model);
    }

    public function testModelHasTableProperty()
    {
        $this->assertEquals('test_table', $this->model->getTable());
    }

    public function testModelHasFindMethod()
    {
        $this->assertTrue(method_exists($this->model, 'find'));
    }

    public function testModelHasFindAllMethod()
    {
        $this->assertTrue(method_exists($this->model, 'findAll'));
    }

    public function testModelHasWhereMethod()
    {
        $this->assertTrue(method_exists($this->model, 'where'));
    }

    public function testModelHasFindWhereMethod()
    {
        $this->assertTrue(method_exists($this->model, 'findWhere'));
    }

    public function testModelHasCreateMethod()
    {
        $this->assertTrue(method_exists($this->model, 'create'));
    }

    public function testModelHasUpdateMethod()
    {
        $this->assertTrue(method_exists($this->model, 'update'));
    }

    public function testModelHasDeleteMethod()
    {
        $this->assertTrue(method_exists($this->model, 'delete'));
    }

    public function testModelHasQueryMethod()
    {
        $this->assertTrue(method_exists($this->model, 'query'));
    }
}
