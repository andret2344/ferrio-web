<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Service\FerrioApiClient;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use PHPUnit\Framework\Attributes\Test;

final class UpcomingControllerErrorTest extends WebTestCase
{
	#[Test]
	public function apiFailureShowsErrorPage(): void
	{
		$client = static::createClient();

		$mock = $this->createMock(FerrioApiClient::class);
		$mock->method('fetchHolidaysByDate')
			->willThrowException(new \RuntimeException('API unavailable'));

		$client->getContainer()->set(FerrioApiClient::class, $mock);
		$crawler = $client->request('GET', '/en/upcoming/0');

		self::assertResponseIsSuccessful();
		self::assertSelectorExists('.text-red-600, .text-red-900');
	}

	#[Test]
	public function apiFailureStillShowsNavigation(): void
	{
		$client = static::createClient();

		$mock = $this->createMock(FerrioApiClient::class);
		$mock->method('fetchHolidaysByDate')
			->willThrowException(new \RuntimeException('timeout'));

		$client->getContainer()->set(FerrioApiClient::class, $mock);
		$client->request('GET', '/en/upcoming/0');

		self::assertResponseIsSuccessful();
		self::assertSelectorExists('nav');
	}

	#[Test]
	public function partialWeekFailureIsNotCacheable(): void
	{
		$client = static::createClient();
		$calls = 0;

		$mock = $this->createMock(FerrioApiClient::class);
		$mock->method('fetchHolidaysByDate')
			->willReturnCallback(static function () use (&$calls): array {
				if (++$calls === 2) {
					throw new \RuntimeException('error');
				}

				return [];
			});

		$client->getContainer()->set(FerrioApiClient::class, $mock);
		$client->request('GET', '/en/upcoming/0');

		$cacheControl = $client->getResponse()->headers->get('Cache-Control');
		self::assertStringContainsString('no-store', $cacheControl);
		self::assertStringNotContainsString('public', $cacheControl);
	}

	#[Test]
	public function successfulWeekHasShortPrivateCacheLifetime(): void
	{
		$client = static::createClient();
		$mock = $this->createMock(FerrioApiClient::class);
		$mock->method('fetchHolidaysByDate')->willReturn([]);
		$client->getContainer()->set(FerrioApiClient::class, $mock);

		$client->request('GET', '/pl/upcoming/0');

		self::assertResponseIsSuccessful();
		$headers = $client->getResponse()->headers;
		self::assertSame('60', (string) $headers->getCacheControlDirective('max-age'));
		self::assertTrue($headers->hasCacheControlDirective('private'));
		self::assertFalse($headers->hasCacheControlDirective('s-maxage'));
		self::assertFalse($headers->hasCacheControlDirective('stale-while-revalidate'));
		self::assertContains('Cookie', $client->getResponse()->getVary());
		self::assertContains('Accept-Encoding', $client->getResponse()->getVary());
		self::assertFalse($headers->has('ETag'));
	}
}
