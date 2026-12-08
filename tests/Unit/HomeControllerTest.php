<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Config;
use App\Controller\HomeController;
use flight\Engine;
use PHPUnit\Framework\TestCase;

class HomeControllerTest extends TestCase
{
    public function testIndexRendersVisitorHome(): void
    {
        $controller = $this->controllerExpectingView('accueil-visiteur');
        $controller->index();
    }

    public function testClientRendersClientHome(): void
    {
        $controller = $this->controllerExpectingView('accueil-client');
        $controller->client();
    }

    public function testManagerRendersManagerHome(): void
    {
        $controller = $this->controllerExpectingView('accueil-gestionnaire');
        $controller->manager();
    }

    public function testAdministratorRendersAdministratorHome(): void
    {
        $controller = $this->controllerExpectingView('accueil-administrateur');
        $controller->administrator();
    }

    private function controllerExpectingView(string $view): HomeController
    {
        // render() is a mapped Engine method (via __call), not a real method
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with(
            $view,
                $this->callback(static function (array $data): bool {
                    return isset($data['baseUrl'])
                        && $data['baseUrl'] === '/';
                })
            );

        $config = new Config([
            'app' => [
                'env' => 'testing',
                'debug' => true,
            ],
        ]);

        return new HomeController($app, $config);
    }
}
