<?php
/**
 * Frenet Shipping Gateway
 *
 * @category Frenet
 */

declare(strict_types=1);

namespace Frenet\Shipping\Model\Labels;

/**
 * CPF (11 digits) or CNPJ (14 characters, numeric or alphanumeric since July 2026) of the recipient, with both
 * module 11 check digits.
 */
class TaxDocument
{
    private const CPF = '/^\d{11}$/';

    private const CNPJ = '/^[A-Z0-9]{12}\d{2}$/';

    /**
     * Keeps only the letters and digits of a typed document, in upper case ("123.456.789-09", "12.abc.345/01de-35").
     *
     * @param string $document
     * @return string
     */
    public function normalize(string $document): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $document));
    }

    /**
     * Whether the document is a CPF or a CNPJ with correct check digits.
     *
     * @param string $document
     * @return bool
     */
    public function isValid(string $document): bool
    {
        $document = $this->normalize($document);
        if (preg_match(self::CPF, $document)) {
            return !$this->repeated($document) && $this->checks($document, 9, 10) && $this->checks($document, 10, 11);
        }
        if (preg_match(self::CNPJ, $document)) {
            return !$this->repeated($document) && $this->checks($document, 12, 9) && $this->checks($document, 13, 9);
        }
        return false;
    }

    /**
     * Whether every character is the same ("00000000000"), which passes the check digits but is not a document.
     *
     * @param string $document
     * @return bool
     */
    private function repeated(string $document): bool
    {
        return count(array_unique(str_split($document))) === 1;
    }

    /**
     * Whether the check digit after the first $length characters is right.
     *
     * @param string $document
     * @param int $length
     * @param int $maxWeight
     * @return bool
     */
    private function checks(string $document, int $length, int $maxWeight): bool
    {
        $sum = 0;
        $weight = 2;
        for ($i = $length - 1; $i >= 0; $i--) {
            $sum += (ord($document[$i]) - 48) * $weight;
            $weight = $weight === $maxWeight ? 2 : $weight + 1;
        }
        $rest = $sum % 11;
        return ($rest < 2 ? 0 : 11 - $rest) === (int) $document[$length];
    }
}
