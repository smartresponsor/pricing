<?php

declare(strict_types=1);

namespace App\Pricing\Tests\Unit;

use App\Pricing\DTO\PriceCurrencyMetadataDTO;
use App\Pricing\DTO\PriceDefinitionDTO;
use PHPUnit\Framework\TestCase;

final class PriceAmountPrecisionBoundaryTest extends TestCase
{
    public function testZeroReferenceAmountAndMinorUnitEightFactorStayOnTheExistingRule(): void
    {
        $definition = new PriceDefinitionDTO(
            id: 'price-1',
            priceSetId: 'set-1',
            priceableReference: 'sku-1',
            currencyCode: 'USD',
            amountMinor: 100,
            referenceAmountMinor: 0,
        );

        self::assertSame(0, $definition->referenceAmountMinor);
        self::assertSame(100, $definition->amountMinor);
        self::assertSame('USD', $definition->currencyCode);

        $metadata = new PriceCurrencyMetadataDTO('USD', 8, 100_000_000);

        self::assertSame('USD', $metadata->currencyCode);
        self::assertSame(8, $metadata->minorUnit);
        self::assertSame(100_000_000, $metadata->factor);

        try {
            new PriceCurrencyMetadataDTO('USD', 8, 10);
            self::fail('Expected minor unit 8 to reject factor 10.');
        } catch (\InvalidArgumentException $exception) {
            self::assertSame(
                'Currency factor must match the resolved minor unit.',
                $exception->getMessage(),
            );
        }
    }
}
