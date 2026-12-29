<?php
/**
 * Frenet Shipping Gateway
 *
 * @category Frenet
 */

declare(strict_types=1);

namespace Frenet\Shipping\Test\Unit\Model\Labels;

use Frenet\Shipping\Model\Labels\TaxDocument;
use PHPUnit\Framework\TestCase;

class TaxDocumentTest extends TestCase
{
    public function testValidCpfWithAndWithoutMask(): void
    {
        $this->assertTrue((new TaxDocument())->isValid('529.982.247-25'));
        $this->assertTrue((new TaxDocument())->isValid('52998224725'));
    }

    public function testValidNumericAndAlphanumericCnpj(): void
    {
        $this->assertTrue((new TaxDocument())->isValid('11.222.333/0001-81'));
        $this->assertTrue((new TaxDocument())->isValid('12.ABC.345/01DE-35'));
        $this->assertTrue((new TaxDocument())->isValid('12abc34501de35'));
    }

    public function testRejectsWrongCheckDigits(): void
    {
        $this->assertFalse((new TaxDocument())->isValid('52998224724'));
        $this->assertFalse((new TaxDocument())->isValid('52998224735'));
        $this->assertFalse((new TaxDocument())->isValid('11222333000182'));
        $this->assertFalse((new TaxDocument())->isValid('12ABC34501DE36'));
    }

    public function testRejectsEmptyRepeatedAndWrongLength(): void
    {
        $this->assertFalse((new TaxDocument())->isValid(''));
        $this->assertFalse((new TaxDocument())->isValid('000.000.000-00'));
        $this->assertFalse((new TaxDocument())->isValid('11111111111111'));
        $this->assertFalse((new TaxDocument())->isValid('5299822472'));
        $this->assertFalse((new TaxDocument())->isValid('ABC.982.247-25'));
        $this->assertFalse((new TaxDocument())->isValid('12ABC34501DEAB'));
    }

    public function testNormalizeKeepsLettersAndDigitsInUpperCase(): void
    {
        $this->assertSame('52998224725', (new TaxDocument())->normalize('529.982.247-25'));
        $this->assertSame('12ABC34501DE35', (new TaxDocument())->normalize('12.abc.345/01de-35'));
    }

    public function testAcceptsDocumentTypedAfterItsLabel(): void
    {
        $this->assertTrue((new TaxDocument())->isValid('CPF: 529.982.247-25'));
        $this->assertSame('52998224725', (new TaxDocument())->normalize('CPF: 529.982.247-25'));
        $this->assertSame('11222333000181', (new TaxDocument())->normalize('CNPJ 11.222.333/0001-81'));
        $this->assertSame('12ABC34501DE35', (new TaxDocument())->normalize('cnpj: 12.ABC.345/01DE-35'));
    }

    public function testNormalizeKeepsOnlyTheDigitsOfAnInvalidDocument(): void
    {
        $this->assertSame('123', (new TaxDocument())->normalize('CNPJ 1.2.3'));
        $this->assertSame('', (new TaxDocument())->normalize('n/a'));
    }
}
