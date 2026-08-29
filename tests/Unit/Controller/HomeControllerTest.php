<?php

declare(strict_types=1);

namespace App\Tests\Unit\Controller;

use App\Controller\HomeController;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelInterface;
use Twig\Environment;

class HomeControllerTest extends TestCase
{
    public function testIndexRendersTemplate(): void
    {
        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())
            ->method('render')
            ->with('home/index.html.twig')
            ->willReturn('content');

        $container = $this->createMock(ContainerInterface::class);
        $container->method('has')->willReturn(true);
        $container->method('get')->with('twig')->willReturn($twig);

        $controller = new HomeController();
        $controller->setContainer($container);

        $response = $controller->index();

        $this->assertInstanceOf(Response::class, $response);
        $this->assertEquals('content', $response->getContent());
    }

    public function testRunUpdateFailsWhenTokenInvalidOrMissing(): void
    {
        $kernel = $this->createMock(KernelInterface::class);
        $request = new Request();

        $controller = new HomeController();
        $response = $controller->runUpdate($request, $kernel, 'secret_token');

        $this->assertEquals(Response::HTTP_FORBIDDEN, $response->getStatusCode());
    }
}
