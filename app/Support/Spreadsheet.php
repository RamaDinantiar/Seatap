<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\Common\Entity\Sheet;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options as XlsxOptions;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Tulis & baca file Excel (.xlsx) dan CSV dengan OpenSpout — streaming, hemat memori.
 *
 * Nominal rupiah ditulis sebagai angka (bukan teks) berformat "#,##0" agar bisa langsung dijumlahkan di Excel.
 */
class Spreadsheet
{
    public const MONEY = '#,##0';

    public const DATE = 'dd/mm/yyyy';

    /**
     * @param  array<string, array{headers: list<string>, rows: iterable<list<mixed>>, formats?: array<int, string>}>  $sheets
     *                                                                                                                          nama sheet → kolom, baris, format per indeks kolom (mis. [3 => self::MONEY])
     */
    public static function download(string $filename, array $sheets): StreamedResponse
    {
        return response()->streamDownload(function () use ($sheets) {
            $options = new XlsxOptions;
            $options->DEFAULT_COLUMN_WIDTH = 20;
            $writer = new Writer($options);
            $writer->openToFile('php://output');
            self::write($writer, $sheets);
            $writer->close();
        }, $filename, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * Tulis ke file lokal (dipakai tes).
     *
     * @param  array<string, array{headers: list<string>, rows: iterable<list<mixed>>, formats?: array<int, string>}>  $sheets
     */
    public static function save(string $path, array $sheets): void
    {
        $writer = new Writer;
        $writer->openToFile($path);
        self::write($writer, $sheets);
        $writer->close();
    }

    /** @param  array<string, array{headers: list<string>, rows: iterable<list<mixed>>, formats?: array<int, string>}>  $sheets */
    private static function write(Writer $writer, array $sheets): void
    {
        $header = (new Style)->setFontBold()->setBackgroundColor('EFF1F2');
        $first = true;

        foreach ($sheets as $name => $sheet) {
            if (! $first) {
                $writer->addNewSheetAndMakeItCurrent();
            }
            $first = false;

            /** @var Sheet $current */
            $current = $writer->getCurrentSheet();
            $current->setName(mb_substr($name, 0, 31));
            $current->setSheetView((new SheetView)->setFreezeRow(2));

            $writer->addRow(Row::fromValues($sheet['headers'], $header));
            $formats = $sheet['formats'] ?? [];

            foreach ($sheet['rows'] as $values) {
                $cells = [];

                foreach ($values as $i => $value) {
                    if ($value instanceof DateTimeInterface) {
                        $value = CarbonImmutable::instance($value)->startOfDay()->toDateTimeImmutable();
                    }

                    $format = $formats[$i] ?? ($value instanceof DateTimeInterface ? self::DATE : null);
                    $style = $format ? (new Style)->setFormat($format) : null;

                    // Teks dari pengguna (nama, keterangan) selalu ditulis sebagai teks biasa, bukan rumus:
                    // Cell::fromValue() mengubah "=..." menjadi rumus aktif (injeksi rumus / CSV injection).
                    $cells[] = is_string($value) ? new Cell\StringCell(self::neutralize($value), $style) : Cell::fromValue($value, $style);
                }

                $writer->addRow(new Row($cells));
            }
        }
    }

    /** Awali dengan tanda kutip bila teks diawali karakter pemicu rumus di Excel/Sheets/LibreOffice. */
    private static function neutralize(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    /**
     * Baca sheet pertama file .xlsx atau .csv menjadi daftar baris berkunci judul kolom (huruf kecil, spasi → _).
     * CSV boleh berpemisah koma atau titik koma (Excel berbahasa Indonesia memakai titik koma).
     *
     * @return list<array<string, mixed>> setiap baris diberi kunci `_row` = nomor baris di file
     */
    public static function read(string $path, string $extension, int $maxRows = 500): array
    {
        $reader = strtolower($extension) === 'xlsx' ? new XlsxReader : new CsvReader(self::csvOptions($path));
        $reader->open($path);

        $headers = null;
        $rows = [];

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $index => $row) {
                    $values = $row->toArray();

                    if ($headers === null) {
                        $headers = array_map(fn ($h) => self::key(is_scalar($h) ? (string) $h : ''), $values);

                        continue;
                    }

                    if (collect($values)->every(fn ($v) => $v === null || trim((string) (is_scalar($v) ? $v : 'x')) === '')) {
                        continue;
                    }

                    $assoc = ['_row' => $index];
                    foreach ($headers as $i => $h) {
                        if ($h !== '') {
                            $assoc[$h] = $values[$i] ?? null;
                        }
                    }
                    $rows[] = $assoc;

                    if (count($rows) > $maxRows) {
                        break 2;
                    }
                }

                break;
            }
        } finally {
            $reader->close();
        }

        return $rows;
    }

    private static function key(string $header): string
    {
        // Buang BOM UTF-8 dan keterangan dalam kurung, mis. "Tanggal mulai (dd/mm/yyyy)".
        $header = preg_replace(['/^\x{FEFF}/u', '/\(.*\)/'], '', $header) ?? '';

        return trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower(trim($header))), '_');
    }

    private static function csvOptions(string $path): CsvOptions
    {
        $options = new CsvOptions;
        $firstLine = (string) fgets(fopen($path, 'r') ?: throw new \RuntimeException('File tidak bisa dibaca.'));
        $options->FIELD_DELIMITER = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        return $options;
    }
}
