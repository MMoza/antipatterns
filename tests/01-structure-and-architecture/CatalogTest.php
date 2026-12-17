<?php

declare(strict_types=1);

namespace Tests\StructureAndArchitecture;

use AntiPatterns\Common\Database;
use AntiPatterns\StructureAndArchitecture\antipattern\Catalog\Newsletter as LeakyNewsletter;
use AntiPatterns\StructureAndArchitecture\antipattern\Catalog\ProductCatalog as LeakyCatalog;
use AntiPatterns\StructureAndArchitecture\antipattern\Catalog\ProductPage as LeakyPage;
use AntiPatterns\StructureAndArchitecture\solution\Catalog\DatabaseCatalog;
use AntiPatterns\StructureAndArchitecture\solution\Catalog\InMemoryCatalog;
use AntiPatterns\StructureAndArchitecture\solution\Catalog\Newsletter;
use AntiPatterns\StructureAndArchitecture\solution\Catalog\Product;
use AntiPatterns\StructureAndArchitecture\solution\Catalog\ProductCatalog;
use AntiPatterns\StructureAndArchitecture\solution\Catalog\ProductPage;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * El mismo catalogo, con los detalles a la vista (#6) y con los detalles escondidos.
 */
class CatalogTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        Database::reset();
        $this->db = Database::getInstance();
        $this->db->exec('CREATE TABLE products (sku TEXT, name TEXT, prc_cents INTEGER, st INTEGER)');
        $this->db->exec("INSERT INTO products VALUES ('A1', 'Taza', 1999, 1), ('B2', 'Silla', 8900, 1), ('C3', 'Vaso', 500, 2)");
    }

    protected function tearDown(): void
    {
        Database::reset();
    }

    public function testTheSameProductHasTwoPrices(): void
    {
        $catalog = new LeakyCatalog($this->db);

        $this->assertSame('Taza: 19.99 euros', (new LeakyPage($catalog))->show('A1'));
        $this->assertSame(['Taza por solo 1999 euros'], (new LeakyNewsletter($catalog))->offers());
    }

    public function testRenamingAColumnBreaksThePage(): void
    {
        $this->db->exec('ALTER TABLE products RENAME COLUMN prc_cents TO price_cents');

        // PHP solo da un aviso (aqui, silenciado con @) y la pagina sigue
        $this->assertSame('Taza: 0 euros', @(new LeakyPage(new LeakyCatalog($this->db)))->show('A1'));
    }

    /** La pagina y el boletin funcionan igual con los dos catalogos. */
    #[DataProvider('catalogs')]
    public function testNobodyNoticesWhichCatalogItIs(string $name): void
    {
        $catalog = $this->catalog($name);
        $page = new ProductPage($catalog);

        $this->assertSame('Taza: 19.99 euros', $page->show('A1'));
        $this->assertSame('Vaso: no disponible', $page->show('C3'));
        $this->assertSame('No existe ese producto', $page->show('Z9'));
        $this->assertSame(['Taza por solo 19.99 euros'], (new Newsletter($catalog))->offers());
    }

    public static function catalogs(): array
    {
        return ['con base de datos' => ['database'], 'en memoria' => ['memory']];
    }

    public function testThePageDoesNotKnowAboutDatabaseErrors(): void
    {
        $this->db->exec('DROP TABLE products');

        $this->assertSame(
            'El catalogo no esta disponible',
            (new ProductPage($this->catalog('database')))->show('A1'),
        );
    }

    private function catalog(string $name): ProductCatalog
    {
        return $name === 'database' ? new DatabaseCatalog($this->db) : new InMemoryCatalog([
            'A1' => new Product('Taza', 19.99, onSale: true),
            'B2' => new Product('Silla', 89.0, onSale: true),
            'C3' => new Product('Vaso', 5.0, onSale: false),
        ]);
    }
}
