<?php

namespace Tests\Feature;

use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;
use VanguardLTE\Http\Controllers\Api\Auth\AuthController;
use VanguardLTE\Http\Requests\Auth\LoginRequest;

class ApiLoginTest extends TestCase
{
    public function testInvalidCredentialsReturnTheApiErrorResponse(): void
    {
        config(['jwt.secret' => bin2hex(random_bytes(32))]);
        $credentials = ['username' => 'api-login-fixture', 'password' => 'invalid'];
        JWTAuth::shouldReceive('attempt')->once()->with($credentials)->andReturn(false);

        $request = LoginRequest::create('/api/login', 'POST', $credentials);
        $response = $this->app->make(AuthController::class)->login($request);

        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame(['error' => 'Invalid credentials.'], $response->getData(true));
    }
}
