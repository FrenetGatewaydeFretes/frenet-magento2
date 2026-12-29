<?php
/**
 * Frenet Shipping Gateway
 *
 * @category Frenet
 */

declare(strict_types=1);

namespace Frenet\Shipping\Test\Unit\Model\Labels;

use Frenet\Shipping\Model\Labels\Client;
use Frenet\Shipping\Model\Labels\LabelException;
use Frenet\Shipping\Model\Labels\LabelPrinter;
use Frenet\Shipping\Model\Labels\ResponseReader;
use PHPUnit\Framework\TestCase;

/**
 * Tests the batch PDF of paid labels and the reasons Frenet gives when it prints none.
 */
class LabelPrinterTest extends TestCase
{
    /**
     * Confirms the PDF is decoded and the labels Frenet could not print are counted once each.
     *
     * @return void
     */
    public function testShouldReturnThePdfAndCountTheFailedLabels(): void
    {
        $printer = $this->printer([
            'document' => base64_encode('%PDF-1.4 labels'),
            'items' => [
                ['shipmentId' => 1, 'errors' => []],
                ['shipmentId' => 2, 'errors' => [['code' => 4999, 'message' => '2 - no']]],
                ['shipmentId' => 2, 'errors' => [['code' => 4999, 'message' => '2 - no']]],
            ],
        ], [1, 2], 'A4');

        $result = $printer->batchPdf(['1', '2', 'x'], 'A4');

        $this->assertSame('%PDF-1.4 labels', $result['pdf']);
        $this->assertSame(1, $result['failed']);
    }

    /**
     * Confirms the reasons Frenet gives for each label are shown when no PDF comes back.
     *
     * @return void
     */
    public function testShouldShowTheFrenetReasonsWhenNoPdfComesBack(): void
    {
        $reason = '29722954 - O status atual do envio nao permite impressao da etiqueta.';
        $printer = $this->printer([
            'document' => '',
            'items' => [
                ['shipmentId' => 29722954, 'errors' => [['code' => 4999, 'message' => $reason]]],
                ['shipmentId' => 29722954, 'errors' => [['code' => 4999, 'message' => $reason]]],
            ],
        ], [29722954], '10x15');

        $this->expectException(LabelException::class);
        $this->expectExceptionMessage('Frenet did not generate the PDF: ' . $reason);

        $printer->batchPdf(['29722954'], '10x15');
    }

    /**
     * Confirms the general message is kept when Frenet returns neither a PDF nor a reason.
     *
     * @return void
     */
    public function testShouldKeepTheGeneralMessageWithoutReasons(): void
    {
        $printer = $this->printer(['document' => null, 'items' => []], [5], 'A4');

        $this->expectException(LabelException::class);
        $this->expectExceptionMessage('Frenet did not generate the PDF. Only paid labels can be printed.');

        $printer->batchPdf(['5'], 'A4');
    }

    /**
     * Builds the printer over a client that answers the batch call with the given response.
     *
     * @param mixed[] $response
     * @param int[] $ids
     * @param string $format
     * @return LabelPrinter
     */
    private function printer(array $response, array $ids, string $format): LabelPrinter
    {
        $client = $this->createMock(Client::class);
        $client->expects($this->once())->method('whitelabel')
            ->with('POST', '/shipments/batch/label/generate', $ids, $format)
            ->willReturn($response);

        return new LabelPrinter($client, new ResponseReader());
    }
}
