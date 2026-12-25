<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Service\FerrioApiClient;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use PHPUnit\Framework\Attributes\Test;

final class DayControllerErrorTest extends WebTestCase
{
	#[Test]
	public function apiFailureShowsErrorPage(): void
	{
		$client = static::createClient();

		$mock = $this->createStub(FerrioApiClient::class);
		$mock->method('fetchHolidaysByDate')
			->willThrowException(new \RuntimeException('API unavailable'));

		$client->getContainer()->set(FerrioApiClient::class, $mock);
		$crawler = $client->request('GET', '/en/day/1/1');

		self::assertResponseIsSuccessful();
		self::assertSelectorExists('.text-red-600, .text-red-900');
	}

	#[Test]
	public function apiFailureStillShowsNavigation(): void
	{
		$client = static::createClient();

		$mock = $this->createStub(FerrioApiClient::class);
		$mock->method('fetchHolidaysByDate')
			->willThrowException(new \RuntimeException('timeout'));

		$client->getContainer()->set(FerrioApiClient::class, $mock);
		$client->request('GET', '/en/day/6/15');

		self::assertResponseIsSuccessful();
		self::assertSelectorExists('nav');
	}

	#[Test]
	public function apiFailureIsNotCacheable(): void
	{
		$client = static::createClient();

		$mock = $this->createStub(FerrioApiClient::class);
		$mock->method('fetchHolidaysByDate')
			->willThrowException(new \RuntimeException('error'));

		$client->getContainer()->set(FerrioApiClient::class, $mock);
		$client->request('GET', '/en/day/3/10');

		$cacheControl = $client->getResponse()->headers->get('Cache-Control');
		self::assertStringContainsString('no-store', $cacheControl);
		self::assertStringNotContainsString('public', $cacheControl);
	}

	#[Test]
	public function successfulDayHasShortCacheLifetime(): void
	{
		$client = static::createClient();
		$mock = $this->createStub(FerrioApiClient::class);
		$mock->method('fetchHolidaysByDate')->willReturn([]);
		$client->getContainer()->set(FerrioApiClient::class, $mock);

		$client->request('GET', '/pl/day/12/26');

		self::assertResponseIsSuccessful();
		$headers = $client->getResponse()->headers;
		self::assertSame('60', (string) $headers->getCacheControlDirective('max-age'));
		self::assertSame('60', (string) $headers->getCacheControlDirective('s-maxage'));
		self::assertFalse($headers->hasCacheControlDirective('stale-while-revalidate'));
	}
}
