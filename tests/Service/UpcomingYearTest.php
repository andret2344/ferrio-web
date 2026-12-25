<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\FerrioApiClient;
use App\Service\HolidayConnector;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class UpcomingYearTest extends TestCase
{
	#[Test]
	public function upcomingWeekUsesCalendarYearsForLabelsAndRequests(): void
	{
		$requests = [];
		$http = new MockHttpClient(static function (string $method, string $url) use (&$requests): MockResponse {
			parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $query);
			$requests[] = [$query['year'] ?? null, $query['month'], $query['day']];

			return new MockResponse('[]');
		});
		$logger = new NullLogger();
		$api = new FerrioApiClient($http, new ArrayAdapter(), $logger, 'https://example.test');
		$connector = new HolidayConnector($api, $logger);
		$tz = new DateTimeZone('Europe/Warsaw');

		$days = $connector->getUpcomingDays(0, 'pl', $tz, new DateTimeImmutable('2026-12-25 16:00', $tz));
		self::assertSame([1, 1, 7], [$days[6]->month, $days[6]->day, $days[6]->daysFromToday]);
		self::assertSame(['2026', '12', '31'], $requests[5]);
		self::assertSame(['2027', '1', '1'], $requests[6]);

		$next = $connector->getUpcomingDays(1, 'pl', $tz, new DateTimeImmutable('2026-12-24', $tz));
		self::assertSame([1, 1, 8], [$next[0]->month, $next[0]->day, $next[0]->daysFromToday]);

		$previous = $connector->getUpcomingDays(-1, 'pl', $tz, new DateTimeImmutable('2027-01-02', $tz));
		self::assertSame([12, 27, -6], [$previous[0]->month, $previous[0]->day, $previous[0]->daysFromToday]);
		self::assertSame([1, 2, 0], [$previous[6]->month, $previous[6]->day, $previous[6]->daysFromToday]);

		$connector->getUpcomingDays(-1, 'pl', $tz, new DateTimeImmutable('2026-12-31', $tz));
		self::assertContains(['2026', '12', '25'], $requests);

		// January 1, 2027 is already cached by the upcoming-week calls above.
		$api->fetchHolidaysByDate(1, 1, 'pl', 2026);
		$api->fetchHolidaysByDate(1, 1, 'pl', 2027);
		self::assertSame(['2026', '1', '1'], end($requests));
		self::assertCount(1, array_keys($requests, ['2027', '1', '1'], true));
	}

	#[Test]
	public function virtualFebruaryCardsDoNotShiftTheRealMarchCountdown(): void
	{
		$requests = [];
		$http = new MockHttpClient(static function (string $method, string $url) use (&$requests): MockResponse {
			parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $query);
			$requests[] = [$query['year'], $query['month'], $query['day']];

			return new MockResponse('[]');
		});
		$logger = new NullLogger();
		$connector = new HolidayConnector(
			new FerrioApiClient($http, new ArrayAdapter(), $logger, 'https://example.test'),
			$logger,
		);
		$tz = new DateTimeZone('Europe/Warsaw');

		foreach ([2027 => 2, 2028 => 3] as $year => $marchCountdown) {
			$days = $connector->getUpcomingDays(0, 'en', $tz, new DateTimeImmutable("$year-02-27", $tz));

			self::assertSame([28, 29, 30, 1], array_map(static fn ($date) => $date->day, array_slice($days, 0, 4)));
			self::assertSame([2, 2, 2, 3], array_map(static fn ($date) => $date->month, array_slice($days, 0, 4)));
			self::assertSame([1, 2, 3, $marchCountdown], array_map(static fn ($date) => $date->daysFromToday, array_slice($days, 0, 4)));
			self::assertContains([(string)$year, '2', '29'], $requests);
			self::assertContains([(string)$year, '2', '30'], $requests);
		}
	}
}
