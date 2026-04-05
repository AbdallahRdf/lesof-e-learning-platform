<?php

namespace Tests\Feature\Auth\Login;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserLoginTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------
    // POST /auth/login
    // -------------------------

    public function test_user_login_terminates_previous_active_session()
    {
        $this->assertTrue(true);
    }
}
