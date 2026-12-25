<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\DayResult;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;

final class UpcomingDayLabelTest extends KernelTestCase
{
	#[Test]
	#[DataProvider('labels')]
	public function dayDistanceIsInflected(string $lang, int $daysFromToday, string $expected): void
	{
		$container = self::getContainer();
		$request = Request::create("/{$lang}/upcoming/0");
		$request->setLocale($lang);
		$request->attributes->set('_route', 'upcoming');
		$request->attributes->set('_route_params', ['_locale' => $lang, 'week' => 0]);
		$container->get('request_stack')->push($request);
		$container->get('router')->getContext()->setParameter('_locale', $lang);

		$html = $container->get('twig')->render('upcoming/show.html.twig', [
			'weekOffset' => 0,
			'days' => [new DayResult(1, 1, '1', [], $daysFromToday)],
			'hasError' => false,
			'lang' => $lang,
			'firstDate' => '1',
			'lastDate' => '1',
		]);

		self::assertMatchesRegularExpression('/>\s*' . preg_quote($expected, '/') . '\s*<\/span>/', $html);
	}

	/**
	 * @return iterable<array{string, int, string}>
	 */
	public static function labels(): iterable
	{
		yield ['pl', 1, 'Za 1 dzień'];
		yield ['pl', 2, 'Za 2 dni'];
		yield ['pl', 0, 'Dzisiaj'];
		yield ['pl', -1, '1 dzień temu'];
		yield ['pl', -2, '2 dni temu'];
		yield ['en', 1, 'In 1 day'];
		yield ['en', -1, '1 day ago'];
	}
}
