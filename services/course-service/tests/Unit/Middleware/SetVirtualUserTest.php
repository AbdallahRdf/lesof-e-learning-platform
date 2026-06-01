<?php

namespace Tests\Unit\Middleware;

use App\Enums\Role;
use App\Http\Middleware\SetVirtualUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tests\TestCase;

class SetVirtualUserTest extends TestCase
{
    private SetVirtualUser $middleware;

    protected function setUp(): void
    {
        parent::setUp();
        $this->middleware = new SetVirtualUser();
    }

    public function test_setVirualUser_allows_guest_access_when_headers_are_missing()
    {
        $request = Request::create('/test', 'GET');

        $response = $this->middleware->handle($request, function ($req) {
            $this->assertNull(Auth::user());
            return response('next');
        });

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function test_setVirualUser_sets_virtual_user_when_valid_headers_are_provided()
    {
        $uuid = (string) Str::uuid();
        $request = Request::create('/test', 'GET');
        $request->headers->set('x-user-id', $uuid);
        $request->headers->set('x-user-role', Role::USER->value);
        $request->headers->set('x-user-email', fake()->email());
        $request->headers->set('x-user-first-name', fake()->firstName());
        $request->headers->set('x-user-last-name', fake()->lastName());

        $this->middleware->handle($request, function ($req) use ($uuid) {
            $this->assertNotNull(Auth::user());
            $this->assertEquals($uuid, Auth::id());
            $this->assertEquals(Role::USER, Auth::user()->role);
            return response('next');
        });
    }

    public function test_setVirualUser_aborts_with_403_when_uuid_is_malformed()
    {
        Log::shouldReceive('warning')->once(); // Verify logging happens

        $request = Request::create('/test', 'GET');
        $request->headers->set('x-user-id', 'invalid-uuid-string');
        $request->headers->set('x-user-role', Role::USER->value);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);

        try {
            $this->middleware->handle($request, fn() => response('next'));
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertEquals(403, $e->getStatusCode());
            $this->assertStringContainsString('Malformed UUID', $e->getMessage());
            throw $e;
        }
    }

    public function test_setVirualUser_aborts_with_403_when_role_is_invalid()
    {
        Log::shouldReceive('warning')->once();

        $request = Request::create('/test', 'GET');
        $request->headers->set('x-user-id', (string) Str::uuid());
        $request->headers->set('x-user-role', 'super_galactic_admin'); // Invalid role

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);

        $this->middleware->handle($request, fn() => response('next'));
    }
}