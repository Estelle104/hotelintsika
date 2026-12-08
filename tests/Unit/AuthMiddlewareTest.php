<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class AuthMiddlewareTest extends TestCase
{
    public function testAuthenticatedSessionPassesAuthMiddleware(): void
    {
        $session = $this->createSessionMock('utilisateur_id', 7);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect'])
            ->getMock();

        $app->expects($this->never())->method('redirect');

        $middleware = new AuthMiddleware($app, $session);
        $middleware->before([]);
    }

    public function testAllowedRolePassesRoleMiddleware(): void
    {
        $session = $this->createSessionMock('utilisateur_role', 2);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['halt'])
            ->getMock();

        $app->expects($this->never())->method('halt');

        $middleware = new RoleMiddleware($app, $session, [2, 3]);
        $middleware->before([]);
    }

    public function testDisallowedRoleIsRejected(): void
    {
        $session = $this->createSessionMock('utilisateur_role', 1);
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['halt'])
            ->getMock();

        $app->expects($this->once())
            ->method('halt')
            ->with(403, $this->stringContains('Accès interdit'));

        $middleware = new RoleMiddleware($app, $session, [3]);
        $middleware->before([]);
    }

    private function createSessionMock(string $key, int $value): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->getMock();

        $session->expects($this->once())
            ->method('get')
            ->with($key)
            ->willReturn($value);

        return $session;
    }
}
