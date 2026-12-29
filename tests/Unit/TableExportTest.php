<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Admin\Export\SpreadsheetFormat;
use App\Support\Admin\Export\TableExport;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * What the export buttons write into the file itself.
 */
class TableExportTest extends TestCase
{
    /**
     * @return array<string, array{0: SpreadsheetFormat}>
     */
    public static function formats(): array
    {
        return [
            'csv' => [SpreadsheetFormat::Csv],
            'xlsx' => [SpreadsheetFormat::Xlsx],
            'xls' => [SpreadsheetFormat::Xls],
        ];
    }

    /** "Reserved 0" is a figure; an empty cell reads as "not known". */
    #[DataProvider('formats')]
    public function test_a_zero_is_written_and_only_an_unknown_value_is_left_empty(SpreadsheetFormat $format): void
    {
        $row = $this->firstRow($format, ['Classic', 0, 0.0, null, 12]);

        $this->assertSame('Classic', $row[0]);
        $this->assertSame('0', (string) $row[1]);
        $this->assertSame('0', (string) $row[2]);
        $this->assertSame('', (string) $row[3]);
        $this->assertSame('12', (string) $row[4]);
    }

    /**
     * @param  array<int, string|int|float|null>  $row
     * @return array<int, mixed>
     */
    private function firstRow(SpreadsheetFormat $format, array $row): array
    {
        $response = (new TableExport)->download('stock', ['Variant', 'Reserved', 'Tax', 'Until', 'In stock'], [$row], $format);
        $file = (string) tempnam(sys_get_temp_dir(), 'export');

        try {
            ob_start();
            $response->sendContent();
            file_put_contents($file, (string) ob_get_clean());

            return IOFactory::createReader(ucfirst($format->value))->load($file)->getActiveSheet()->toArray(null, false, false)[1];
        } finally {
            unlink($file);
        }
    }
}
