<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use PHPUnit\Framework\Attributes\Test;

final class NotFoundTest extends WebTestCase
{
	#[Test]
	public function unmatchedRootPathReturns404NotCrash(): void
	{
		$client = static::createClient();
		$client->catchExceptions(true);
		$client->request('GET', '/Ferrio%20square.png');

		self::assertResponseStatusCodeSame(404);
	}

	#[Test]
	public function unmatchedLocalePrefixedPathReturns404(): void
	{
		$client = static::createClient();
		$client->catchExceptions(true);
		$client->request('GET', '/en/this-page-does-not-exist');

		self::assertResponseStatusCodeSame(404);
	}

	#[Test]
	public function notFoundTemplateRendersWithoutMatchedRoute(): void
	{
		// In debug mode Symfony shows its own exception page, so the requests above never render the real template.
		static::createClient();
		$container = static::getContainer();
		$container->get('request_stack')->push(Request::create('/en/this-page-does-not-exist'));

		$html = $container->get('twig')->render('@Twig/Exception/error404.html.twig');

		self::assertStringContainsString('href="/?lang=en"', $html);
		self::assertStringContainsString('href="/?lang=pl"', $html);
	}
}
