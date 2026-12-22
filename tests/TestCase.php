<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use LogicException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Check the database target before RefreshDatabase or any other test trait
     * can run migrations or write to the connection.
     */
    protected function setUpTraits()
    {
        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");
        if ($connection !== 'sqlite' || $database !== ':memory:') {
            throw new LogicException('Feature tests are locked to an in-memory SQLite database; refusing to touch a development database.');
        }

        return parent::setUpTraits();
    }
}
