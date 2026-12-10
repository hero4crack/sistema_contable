<?php
declare(strict_types=1);

namespace Core;

/**
 * Generador minimalista de archivos Excel nativos (.xlsx / OpenXML) en PHP puro.
 * No requiere ZipArchive (usa gzdeflate de zlib integrado en PHP).
 */
final class SimpleXlsx
{
    /**
     * Genera el binario .xlsx completo para una hoja de cálculo.
     *
     * @param string $sheetName Nombre de la pestaña en Excel
     * @param array<int, float|int> $colWidths Anchos por columna (1-based o 0-based en orden)
     * @param array<int, array<int, array{v?: mixed, s?: int, t?: string}|string|int|float|null>> $rows
     * @param array<int, string> $merges Rangos combinados (ej. 'A1:G1')
     */
    public static function build(string $sheetName, array $colWidths, array $rows, array $merges = []): string
    {
        return self::buildMultiSheet([[
            'name'      => $sheetName,
            'colWidths' => $colWidths,
            'rows'      => $rows,
            'merges'    => $merges,
        ]]);
    }

    /**
     * Genera un libro .xlsx con múltiples hojas individuales.
     *
     * @param array<int, array{name: string, colWidths?: array, rows: array, merges?: array}> $sheets
     */
    public static function buildMultiSheet(array $sheets): string
    {
        $entries = [
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                . '</Relationships>',
            'xl/styles.xml' => self::buildStylesXml(),
        ];

        $contentTypesOverrides = '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        $workbookSheetsXml = '';
        $workbookRelsXml   = '';

        foreach (array_values($sheets) as $i => $sheet) {
            $num       = $i + 1;
            $safeSheet = htmlspecialchars(mb_substr((string)($sheet['name'] ?? "Hoja{$num}"), 0, 31), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $colWidths = $sheet['colWidths'] ?? [];
            $rows      = $sheet['rows'] ?? [];
            $merges    = $sheet['merges'] ?? [];

            $entries["xl/worksheets/sheet{$num}.xml"] = self::buildWorksheetXml($colWidths, $rows, $merges, $num === 1);
            $contentTypesOverrides .= '<Override PartName="/xl/worksheets/sheet' . $num . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $workbookSheetsXml .= '<sheet name="' . $safeSheet . '" sheetId="' . $num . '" r:id="rId' . $num . '"/>';
            $workbookRelsXml   .= '<Relationship Id="rId' . $num . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $num . '.xml"/>';
        }

        $stylesRid = count($sheets) + 1;
        $workbookRelsXml .= '<Relationship Id="rId' . $stylesRid . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        $entries['[Content_Types].xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . $contentTypesOverrides
            . '</Types>';

        $entries['xl/workbook.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $workbookSheetsXml . '</sheets>'
            . '</workbook>';

        $entries['xl/_rels/workbook.xml.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $workbookRelsXml
            . '</Relationships>';

        return self::packZip($entries);
    }

    private static function buildWorksheetXml(array $colWidths, array $rows, array $merges, bool $selected): string
    {
        $colsXml = '';
        if (!empty($colWidths)) {
            $colsXml .= '<cols>';
            $idx = 1;
            foreach ($colWidths as $w) {
                $width = number_format((float)$w, 2, '.', '');
                $colsXml .= '<col min="' . $idx . '" max="' . $idx . '" width="' . $width . '" customWidth="1"/>';
                $idx++;
            }
            $colsXml .= '</cols>';
        }

        $sheetDataXml = '<sheetData>';
        foreach ($rows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $cellsXml = '';
            foreach ($row as $cIdx => $cell) {
                if ($cell === null) {
                    continue;
                }
                if (!is_array($cell)) {
                    $cell = ['v' => $cell, 's' => 0, 't' => is_int($cell) || is_float($cell) ? 'n' : 's'];
                }
                $val   = $cell['v'] ?? '';
                $style = (int)($cell['s'] ?? 0);
                $type  = (string)($cell['t'] ?? (is_int($val) || is_float($val) ? 'n' : 's'));

                if ($val === '' && $style === 0) {
                    continue;
                }

                $colRef = self::colName($cIdx) . $rowNum;
                if ($type === 'n' && $val !== '') {
                    $numStr = is_numeric($val) ? (string)$val : '0';
                    $cellsXml .= '<c r="' . $colRef . '" s="' . $style . '"><v>' . $numStr . '</v></c>';
                } elseif ($val === '') {
                    $cellsXml .= '<c r="' . $colRef . '" s="' . $style . '"/>';
                } else {
                    $esc = htmlspecialchars((string)$val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $cellsXml .= '<c r="' . $colRef . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . $esc . '</t></is></c>';
                }
            }
            $sheetDataXml .= $cellsXml !== ''
                ? '<row r="' . $rowNum . '">' . $cellsXml . '</row>'
                : '<row r="' . $rowNum . '"/>';
        }
        $sheetDataXml .= '</sheetData>';

        $mergesXml = '';
        if (!empty($merges)) {
            $mergesXml .= '<mergeCells count="' . count($merges) . '">';
            foreach ($merges as $ref) {
                $mergesXml .= '<mergeCell ref="' . htmlspecialchars($ref, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '"/>';
            }
            $mergesXml .= '</mergeCells>';
        }

        $selAttr = $selected ? ' tabSelected="1"' : '';
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView' . $selAttr . ' showGridLines="1" workbookViewId="0"/></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/>'
            . $colsXml
            . $sheetDataXml
            . $mergesXml
            . '</worksheet>';
    }

    private static function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1">'
            . '<numFmt numFmtId="164" formatCode="#,##0.00"/>'
            . '</numFmts>'
            . '<fonts count="3">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><u/><sz val="11"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE2E8F0"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="5">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FF000000"/></left><right style="thin"><color rgb="FF000000"/></right><top style="thin"><color rgb="FF000000"/></top><bottom style="thin"><color rgb="FF000000"/></bottom><diagonal/></border>'
            . '<border><left/><right/><top style="thin"><color rgb="FF000000"/></top><bottom/><diagonal/></border>'
            . '<border><left/><right/><top style="thin"><color rgb="FF000000"/></top><bottom style="double"><color rgb="FF000000"/></bottom><diagonal/></border>'
            . '<border><left/><right/><top/><bottom style="thin"><color rgb="FF000000"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="18">'
            // 0: Normal
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            // 1: Bold left
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0"/>'
            // 2: Bold center
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 3: Table header (bold center, fill E2E8F0, thin borders)
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 4: Cell text left, thin borders
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>'
            // 5: Cell text center, thin borders
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center"/></xf>'
            // 6: Cell number #,##0.00, thin borders
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>'
            // 7: Cell number bold #,##0.00, thin borders
            . '<xf numFmtId="164" fontId="1" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1"/>'
            // 8: Cell number bold #,##0.00, fill F1F5F9, thin borders
            . '<xf numFmtId="164" fontId="1" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>'
            // 9: Cell text bold right, thin borders
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right"/></xf>'
            // 10: Signature left (bold, top border)
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="2" xfId="0" applyFont="1" applyBorder="1"/>'
            // 11: Signature center (bold center, top border)
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="2" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center"/></xf>'
            // 12: Number #,##0.00 (no border)
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            // 13: Number bold #,##0.00, top border
            . '<xf numFmtId="164" fontId="1" fillId="0" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1"/>'
            // 14: Number bold #,##0.00, top thin + bottom double
            . '<xf numFmtId="164" fontId="1" fillId="0" borderId="3" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1"/>'
            // 15: Section underlined bold
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            // 16: Number bold #,##0.00 (no border)
            . '<xf numFmtId="164" fontId="1" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1"/>'
            // 17: Cell text bold left, fill F1F5F9, thin borders
            . '<xf numFmtId="0" fontId="1" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private static function colName(int $index): string
    {
        $name = '';
        $n = $index + 1;
        while ($n > 0) {
            $rem = ($n - 1) % 26;
            $name = chr(65 + $rem) . $name;
            $n = intdiv($n - 1, 26);
        }
        return $name;
    }

    /**
     * Empaqueta entradas en un archivo ZIP estándar usando compresión DEFLATE.
     *
     * @param array<string, string> $entries
     */
    private static function packZip(array $entries): string
    {
        $localData = '';
        $centralDir = '';
        $offset = 0;
        $count = 0;

        foreach ($entries as $filename => $content) {
            $crc  = crc32($content);
            $uLen = strlen($content);
            $comp = gzdeflate($content, 6);
            if ($comp === false) {
                $comp = $content;
                $method = 0;
            } else {
                $method = 8;
            }
            $cLen = strlen($comp);
            $nLen = strlen($filename);

            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034b50, // Local file header signature
                20,         // Version needed
                0x0800,     // UTF-8 flag
                $method,    // Compression method
                0,          // Mod time
                0,          // Mod date
                $crc,       // CRC-32
                $cLen,      // Compressed size
                $uLen,      // Uncompressed size
                $nLen,      // Filename length
                0           // Extra length
            );

            $localData .= $localHeader . $filename . $comp;

            $centralHeader = pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50, // Central file header signature
                20,         // Version made by
                20,         // Version needed
                0x0800,     // UTF-8 flag
                $method,    // Compression method
                0,          // Mod time
                0,          // Mod date
                $crc,       // CRC-32
                $cLen,      // Compressed size
                $uLen,      // Uncompressed size
                $nLen,      // Filename length
                0,          // Extra length
                0,          // Comment length
                0,          // Disk start
                0,          // Internal attrs
                0,          // External attrs
                $offset     // Offset of local header
            );

            $centralDir .= $centralHeader . $filename;
            $offset += strlen($localHeader) + $nLen + $cLen;
            $count++;
        }

        $eocd = pack(
            'VvvvvVVv',
            0x06054b50,          // End of central dir signature
            0,                   // Number of this disk
            0,                   // Disk where central dir starts
            $count,              // Entries on this disk
            $count,              // Total entries
            strlen($centralDir), // Size of central dir
            $offset,             // Offset of central dir
            0                    // Comment length
        );

        return $localData . $centralDir . $eocd;
    }
}
