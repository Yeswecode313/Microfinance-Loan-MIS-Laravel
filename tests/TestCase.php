<?php

namespace Tests;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * RefreshDatabase rebuilds the in-memory database in
     * parent::setUp(); the standard chart of accounts is seeded
     * afterwards, so every financial service can resolve its
     * debit/credit account codes in every test.
     *
     * (A `beforeEach` in tests/Pest.php does NOT run for tests in the
     * Feature/Unit subdirectories under Pest 3.8 — verified 2026-12-04 —
     * so seeding lives here instead.)
     */
    protected function setUp(): void
    {
        parent::setUp();

        seedChartOfAccounts();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        // Release any frozen test time a test set with Carbon::setTestNow().
        Carbon::setTestNow();
    }
}
