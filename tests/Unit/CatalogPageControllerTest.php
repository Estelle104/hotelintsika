<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CategorieController;
use App\Controller\PlatController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class CatalogPageControllerTest extends TestCase
{
    public function testPlatPagesRenderTheirViews(): void
    {
        $this->assertPageRenders(PlatController::class, 'pageIndex', 'gestionnaire/plats/index');
        $this->assertPageRenders(PlatController::class, 'pageCreate', 'gestionnaire/plats/form', false);
        $this->assertPageRenders(PlatController::class, 'pageEdit', 'gestionnaire/plats/form', true);
    }

    public function testCategoryPagesRenderTheirViews(): void
    {
        $this->assertPageRenders(CategorieController::class, 'pageIndex', 'gestionnaire/categories/index');
        $this->assertPageRenders(CategorieController::class, 'pageCreate', 'gestionnaire/categories/form', false);
        $this->assertPageRenders(CategorieController::class, 'pageEdit', 'gestionnaire/categories/form', true);
    }

    /**
     * @param class-string<PlatController|CategorieController> $controllerClass
     */
    private function assertPageRenders(
        string $controllerClass,
        string $method,
        string $view,
        ?bool $isEdit = null
    ): void {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['render'])
            ->getMock();

        $app->method('get')->with('flight.base_url')->willReturn('/');
        $app->expects($this->once())
            ->method('render')
            ->with(
                $view,
                $this->callback(static function (array $data) use ($isEdit): bool {
                    if (($data['baseUrl'] ?? null) !== '/') {
                        return false;
                    }

                    return $isEdit === null || ($data['isEdit'] ?? null) === $isEdit;
                })
            );

        $db = $this->getMockBuilder(SimplePdo::class)
            ->disableOriginalConstructor()
            ->getMock();
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->getMock();

        $controller = new $controllerClass($app, $db, $session);
        $controller->{$method}();
    }
}
