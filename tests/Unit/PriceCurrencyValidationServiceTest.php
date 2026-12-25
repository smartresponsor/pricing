<?php

declare(strict_types=1);

namespace App\Pricing\Tests\Unit;

use App\Currencing\ServiceInterface\CurrencyCodeValidatorInterface;
use App\Currencing\ServiceInterface\CurrencyPrecisionResolverInterface;
use App\Pricing\DTO\PriceDefinitionDTO;
use App\Pricing\DTO\PriceSelectionCriteriaDTO;
use App\Pricing\DTO\PriceSetDTO;
use App\Pricing\Service\PriceCurrencyValidationService;
use PHPUnit\Framework\TestCase;

final class PriceCurrencyValidationServiceTest extends TestCase
{
    public function testValidatesEveryPriceCurrencyAndReturnsCriteriaMetadata(): void
    {
        $validator = new class implements CurrencyCodeValidatorInterface {
            /** @var list<string> */
            public array $checked = [];

            public function supports(string $currencyCode): bool
            {
                return true;
            }

            public function assertSupported(string $currencyCode): void
            {
                $this->checked[] = $currencyCode;
            }
        };
        $precision = new class implements CurrencyPrecisionResolverInterface {
            public function minorUnitFor(string $currencyCode): int
            {
                return 'JPY' === $currencyCode ? 0 : 2;
            }

            public function factorFor(string $currencyCode): int
            {
                return 'JPY' === $currencyCode ? 1 : 100;
            }
        };
        $criteria = new PriceSelectionCriteriaDTO('JPY', 1, new \DateTimeImmutable('2026-09-21T12:00:00+00:00'));
        $priceSet = new PriceSetDTO('set-1', 'catalog:variant:1', [
            new PriceDefinitionDTO('price-1', 'set-1', 'catalog:variant:1', 'USD', 1200),
        ]);

        $metadata = (new PriceCurrencyValidationService())->validate($priceSet, $criteria, $validator, $precision);

        self::assertSame(['JPY', 'USD'], $validator->checked);
        self::assertSame('JPY', $metadata->currencyCode);
        self::assertSame(0, $metadata->minorUnit);
        self::assertSame(1, $metadata->factor);
    }
}
