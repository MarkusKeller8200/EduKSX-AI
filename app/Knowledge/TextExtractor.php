<?php

namespace App\Knowledge;

use DOMDocument;
use DOMElement;
use OpenSpout\Reader\XLSX\Reader;
use RuntimeException;
use Smalot\PdfParser\Config;
use Smalot\PdfParser\Parser;
use Throwable;
use ZipArchive;

/**
 * Text aus PDF, Word, Excel und Textdateien, je Stelle (Seite, Tabellenblatt, Abschnitt). Der Typ kommt aus dem Inhalt der
 * Datei, nicht aus Angaben des Browsers.
 */
final class TextExtractor
{
    public const IMAGES = ['image/png', 'image/jpeg', 'image/webp'];

    private const DOCX = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

    private const XLSX = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    /** Entpackte Grösse von Word- und Excel-Dateien, gegen «Zip-Bomben». */
    private const MAX_UNPACKED = 60 * 1024 * 1024;

    private const MAX_CHARACTERS = 1_500_000;

    /** Dateityp nach Inhalt und Endung; null = nicht unterstützt. */
    public static function type(string $path, string $name): ?string
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: '';
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

        return match (true) {
            $mime === 'application/pdf' => $mime,
            in_array($mime, self::IMAGES, true) => $mime,
            $extension === 'docx' && self::zipHas($path, 'word/document.xml') => self::DOCX,
            $extension === 'xlsx' && self::zipHas($path, 'xl/workbook.xml') => self::XLSX,
            in_array($extension, ['txt', 'md', 'csv'], true) && (str_starts_with($mime, 'text/') || $mime === 'application/csv' || $mime === 'application/x-empty') => match ($extension) {
                'md' => 'text/markdown', 'csv' => 'text/csv', default => 'text/plain',
            },
            default => null,
        };
    }

    /** @return list<array{label: string|null, text: string}> */
    public static function extract(string $path, string $mime): array
    {
        try {
            $parts = match (true) {
                $mime === 'application/pdf' => self::pdf($path),
                $mime === self::DOCX => self::docx($path),
                $mime === self::XLSX => self::xlsx($path),
                str_starts_with($mime, 'text/') => [['label' => null, 'text' => self::utf8((string) file_get_contents($path))]],
                default => [],
            };
        } catch (Throwable $e) {
            // Meldungen der Bibliotheken können Text der Datei enthalten, darum nur die Art weitergeben
            throw new RuntimeException('Datei nicht lesbar: '.$e::class);
        }
        $total = 0;
        $result = [];
        foreach ($parts as $part) {
            $text = trim(preg_replace(["/\r\n?/", '/[^\S\n]+/u', "/\n{3,}/"], ["\n", ' ', "\n\n"], self::utf8($part['text'])) ?? '');
            if ($text === '' || $total > self::MAX_CHARACTERS) {
                continue;
            }
            $total += mb_strlen($text);
            $result[] = ['label' => $part['label'], 'text' => $text];
        }

        return $result;
    }

    /** @return list<array{label: string|null, text: string}> */
    private static function pdf(string $path): array
    {
        $config = new Config;
        $config->setRetainImageContent(false);
        $config->setDecodeMemoryLimit(self::MAX_UNPACKED);
        $pages = [];
        foreach ((new Parser([], $config))->parseFile($path)->getPages() as $i => $page) {
            $pages[] = ['label' => 'Seite '.($i + 1), 'text' => $page->getText()];
        }

        return $pages;
    }

    /** @return list<array{label: string|null, text: string}> */
    private static function docx(string $path): array
    {
        self::assertUnpackedSize($path);
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::RDONLY);
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        $document = new DOMDocument;
        if (stripos($xml, '<!DOCTYPE') !== false || ! $document->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_PARSEHUGE)) {
            throw new RuntimeException('docx');
        }
        $ns = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
        $sections = [];
        $label = null;
        $body = '';
        foreach ($document->getElementsByTagNameNS($ns, 'p') as $paragraph) {
            $text = '';
            foreach ($paragraph->getElementsByTagNameNS($ns, '*') as $node) {
                $text .= match ($node->localName) {
                    't' => $node->textContent, 'tab' => ' ', 'br' => "\n", default => '',
                };
            }
            $style = $paragraph->getElementsByTagNameNS($ns, 'pStyle')->item(0);
            if (trim($text) !== '' && $style instanceof DOMElement && preg_match('/^(heading|berschrift|überschrift|titel|title)/iu', $style->getAttributeNS($ns, 'val')) === 1) {
                $sections[] = ['label' => $label, 'text' => $body];
                $label = mb_strimwidth('Abschnitt «'.trim($text), 0, 90, '…').'»';
                $body = '';
            }
            $body .= $text."\n";
        }
        $sections[] = ['label' => $label, 'text' => $body];

        return $sections;
    }

    /** @return list<array{label: string|null, text: string}> */
    private static function xlsx(string $path): array
    {
        self::assertUnpackedSize($path);
        $reader = new Reader;
        $reader->open($path);
        $sheets = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $text = '';
            foreach ($sheet->getRowIterator() as $n => $row) {
                $cells = array_map(fn (mixed $v): string => $v instanceof \DateTimeInterface ? $v->format('d.m.Y') : (is_scalar($v) ? (string) $v : ''), $row->toArray());
                if (trim(implode('', $cells)) !== '') {
                    $text .= implode(' | ', $cells)."\n";
                }
                if ($n > 20000) {
                    break;
                }
            }
            $sheets[] = ['label' => mb_strimwidth('Tabelle «'.$sheet->getName(), 0, 90, '…').'»', 'text' => $text];
        }
        $reader->close();

        return $sheets;
    }

    private static function assertUnpackedSize(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('zip');
        }
        $size = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $size += (int) ($zip->statIndex($i)['size'] ?? 0);
        }
        $zip->close();
        if ($size > self::MAX_UNPACKED) {
            throw new RuntimeException('zu gross');
        }
    }

    private static function zipHas(string $path, string $entry): bool
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            return false;
        }
        $found = $zip->locateName($entry) !== false;
        $zip->close();

        return $found;
    }

    private static function utf8(string $text): string
    {
        $text = mb_check_encoding($text, 'UTF-8') ? $text : mb_convert_encoding($text, 'UTF-8', 'Windows-1252');

        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x{FEFF}]/u', '', $text) ?? '';
    }
}
