<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\DayResult;
use App\Entity\Holiday;
use Psr\Log\LoggerInterface;

final class HolidayConnector
{
	public const int MAX_WEEK_OFFSET = 52;
	/** Upcoming pages further away than this are noindexed and left out of the sitemap. */
	public const int MAX_INDEXED_WEEK_OFFSET = 4;

	public function __construct(
		private readonly FerrioApiClient $apiClient,
		private readonly LoggerInterface $logger,
	) {}

	/**
	 * @return list<Holiday>
	 */
	public function getHolidaysForDate(int $month, int $day, string $lang = 'en', ?int $year = null): array
	{
		$rawHolidays = $this->apiClient->fetchHolidaysByDate($day, $month, $lang, $year);

		return array_map(Holiday::fromApiData(...), $rawHolidays);
	}

	public function getDayResult(int $month, int $day, string $lang = 'en', ?int $daysFromToday = null, ?int $year = null): DayResult
	{
		$holidays = $this->getHolidaysForDate($month, $day, $lang, $year);
		$formattedDate = DateFormatter::formatMonthDay($day, $month, $lang);

		return new DayResult(
			month: $month,
			day: $day,
			formattedDate: $formattedDate,
			holidays: $holidays,
			daysFromToday: $daysFromToday,
		);
	}

	public function getDayResultSafe(int $month, int $day, string $lang = 'en'): ?DayResult
	{
		try {
			return $this->getDayResult($month, $day, $lang);
		} catch (\Exception $e) {
			$this->logger->error('Failed to fetch holidays for day', [
				'month' => $month,
				'day' => $day,
				'lang' => $lang,
				'error' => $e->getMessage(),
			]);
			return null;
		}
	}

	/**
	 * @return list<DayResult>|null Null on API failure
	 */
	public function getUpcomingDaysSafe(int $weekOffset, string $lang = 'en', ?\DateTimeZone $tz = null): ?array
	{
		try {
			return $this->getUpcomingDays($weekOffset, $lang, $tz);
		} catch (\Throwable $e) {
			$this->logger->error('Failed to fetch upcoming holidays', [
				'week' => $weekOffset,
				'lang' => $lang,
				'error' => $e->getMessage(),
			]);
			return null;
		}
	}

	/**
	 * @return list<DayResult>
	 */
	public function getUpcomingDays(int $weekOffset, string $lang = 'en', ?\DateTimeZone $tz = null, ?\DateTimeImmutable $today = null): array
	{
		$weekOffset = max(-self::MAX_WEEK_OFFSET, min(self::MAX_WEEK_OFFSET, $weekOffset));

		$today = $this->normalizeToday($today, $tz);
		$start = $this->getStartDate($weekOffset, $today);
		$entries = VirtualDate::generateDateEntries($start['month'], $start['day'], 7, $today->getTimezone(), $start['year'], $today);

		$days = [];
		foreach ($entries as $entry) {
			$days[] = $this->getDayResult(
				$entry['month'],
				$entry['day'],
				$lang,
				$entry['daysFromToday'],
				$entry['year'],
			);
		}

		return $days;
	}

	private function normalizeToday(?\DateTimeImmutable $today, ?\DateTimeZone $tz): \DateTimeImmutable
	{
		if ($today === null) {
			return new \DateTimeImmutable('today', $tz);
		}

		return ($tz === null ? $today : $today->setTimezone($tz))->setTime(0, 0);
	}

	/**
	 * @return array{month: int, day: int, year: int}
	 */
	private function getStartDate(int $weekOffset, \DateTimeImmutable $today): array
	{
		$tomorrowDate = VirtualDate::nextDay(
			(int)$today->format('n'),
			(int)$today->format('j'),
		);

		$year = (int)$today->format('Y') + (int)($tomorrowDate['month'] < (int)$today->format('n'));

		if ($weekOffset >= 0) {
			$start = VirtualDate::advanceEntries($tomorrowDate['month'], $tomorrowDate['day'], $weekOffset * 7);

			// The maximum offset is 364 display entries, so we can cross New Year at most once.
			$wrapped = [$start['month'], $start['day']] < [$tomorrowDate['month'], $tomorrowDate['day']];

			return $start + ['year' => $year + (int)$wrapped];
		}

		$real = VirtualDate::toRealCalendar($tomorrowDate['month'], $tomorrowDate['day']);
		$date = new \DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, $real['month'], $real['day']), $today->getTimezone());
		$date = $date->modify(($weekOffset * 7) . ' days');

		return ['month' => (int)$date->format('n'), 'day' => (int)$date->format('j'), 'year' => (int)$date->format('Y')];
	}
}
