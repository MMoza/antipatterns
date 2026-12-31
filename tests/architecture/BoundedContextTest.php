<?php

declare(strict_types=1);

namespace Tests\Architecture;

use AntiPatterns\Architecture\domain\boundedcontext\catalog\Catalog;
use AntiPatterns\Architecture\domain\boundedcontext\catalog\Product as CatalogProduct;
use AntiPatterns\Architecture\domain\boundedcontext\shipping\FromCatalog;
use AntiPatterns\Architecture\domain\boundedcontext\shipping\Product as ShippingProduct;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * La misma palabra, producto, con un modelo distinto en cada contexto.
 */
class BoundedContextTest extends TestCase
{
    private const CONTEXTS = __DIR__ . '/../../src/architecture/domain/boundedcontext';

    private Catalog $catalog;

    private FromCatalog $shipping;

    protected function setUp(): void
    {
        $this->catalog = new Catalog();
        $this->catalog->add(new CatalogProduct(1, 'Mesa', 100.0));
        $this->catalog->add(new CatalogProduct(2, 'Lampara', 40.0));

        $this->shipping = new FromCatalog([
            1 => new ShippingProduct(1, grams: 12000, fragile: false),
            2 => new ShippingProduct(2, grams: 1500, fragile: true),
        ]);
    }

    public function testAnOrderTravelsFromTheCatalogToShipping(): void
    {
        $parcel = $this->shipping->parcel($this->catalog->orderLines([1 => 1, 2 => 2]));

        // 15 kg: 4 de base, 15 x 1,50 por kilo y 3 por lo fragil
        $this->assertSame(29.5, $parcel->cost());
        $this->assertSame(121.0, $this->catalog->product(1)->priceWithTax());
    }

    public function testThePriceDoesNotChangeWhatTheShippingCosts(): void
    {
        $before = $this->shipping->parcel($this->catalog->orderLines([1 => 1]))->cost();

        $this->catalog->add(new CatalogProduct(1, 'Mesa', 500.0));

        $this->assertSame($before, $this->shipping->parcel($this->catalog->orderLines([1 => 1]))->cost());
    }

    public function testEachContextHasItsOwnProduct(): void
    {
        $this->assertSame(['id', 'name', 'price'], $this->properties(CatalogProduct::class));
        $this->assertSame(['id', 'grams', 'fragile'], $this->properties(ShippingProduct::class));
    }

    public function testNoContextUsesTheClassesOfTheOther(): void
    {
        foreach (['catalog' => 'shipping', 'shipping' => 'catalog'] as $context => $other) {
            foreach (glob(self::CONTEXTS . "/{$context}/*.php") ?: [] as $file) {
                $this->assertStringNotContainsString(
                    "boundedcontext\\{$other}",
                    (string) file_get_contents($file),
                    basename($file),
                );
            }
        }
    }

    /** @param class-string $class @return list<string> */
    private function properties(string $class): array
    {
        return array_map(fn ($property) => $property->getName(), (new ReflectionClass($class))->getProperties());
    }
}
