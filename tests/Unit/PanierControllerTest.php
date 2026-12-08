<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\PanierController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class PanierControllerTest extends TestCase
{
    public function testOnlyAClientCanAccessTheCart(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['json'])
            ->getMock();
        $app->expects($this->once())
            ->method('json')
            ->with(
                $this->callback(static function (array $payload): bool {
                    return $payload['success'] === false;
                }),
                403
            );

        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 1);
        $session->set('utilisateur_role', 3);

        $controller = new PanierController(
            $app,
            $this->createMock(SimplePdo::class),
            $session
        );
        $controller->index();
    }
}
