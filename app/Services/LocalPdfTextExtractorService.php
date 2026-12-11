<?php

namespace App\Services;

/**
 * Pure-PHP Local PDF Text Extractor
 *
 * Extracts readable text from digital PDFs (including GeM Contracts and Bank Statements)
 * without requiring external API keys or shell binaries:
 * 1. Uses smalot/pdfparser if installed
 * 2. Uses pdftotext binary if available on Linux/cPanel
 * 3. Falls back to pure-PHP FlateDecode + ToUnicode CMap + Tj/TJ (literal & hex) parser
 */
class LocalPdfTextExtractorService
{
    public function extractText(string $filePath): string
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            return '';
        }

        // 1. Try smalot/pdfparser if installed
        try {
            if (class_exists(\Smalot\PdfParser\Parser::class)) {
                $parser = new \Smalot\PdfParser\Parser();
                $txt = $parser->parseFile($filePath)->getText();
                if ($this->hasMeaningfulText($txt)) {
                    return $txt;
                }
            }
        } catch (\Throwable $e) {
            // Fall through
        }

        // 2. Try pdftotext if available on Linux/cPanel
        if (function_exists('shell_exec')) {
            $out = @shell_exec('pdftotext -layout ' . escapeshellarg($filePath) . ' - 2>/dev/null');
            if (is_string($out) && $this->hasMeaningfulText($out)) {
                return $out;
            }
        }

        // 3. Pure-PHP PDF Stream + ToUnicode CMap Extractor
        $raw = @file_get_contents($filePath) ?: '';
        if ($raw === '') {
            return '';
        }

        $decodedStreams = [];
        $cmaps = [];

        if (preg_match_all('/stream\r?\n(.*?)\r?\n?endstream/s', $raw, $streams)) {
            foreach ($streams[1] as $streamData) {
                $decoded = $this->decompressStream($streamData);
                $decodedStreams[] = $decoded;

                if (str_contains($decoded, 'beginbfchar') || str_contains($decoded, 'beginbfrange')) {
                    $this->parseCMap($decoded, $cmaps);
                }
            }
        }

        $lines = [];
        foreach ($decodedStreams as $content) {
            // Skip CMap / non-page-content streams
            if (str_contains($content, 'begincmap') || !str_contains($content, 'BT')) {
                continue;
            }

            // Extract BT ... ET text blocks
            if (preg_match_all('/BT\s+(.*?)\s+ET/s', $content, $blocks)) {
                foreach ($blocks[1] as $block) {
                    $blockText = $this->extractTextFromBlock($block, $cmaps);
                    if (trim($blockText) !== '') {
                        $lines[] = trim($blockText);
                    }
                }
            }
        }

        $result = implode("\n", $lines);
        if ($this->hasMeaningfulText($result)) {
            return $result;
        }

        // Last-resort literal string scan
        preg_match_all('/\(([^\)]{2,250})\)/', $raw, $matches);
        return implode("\n", $matches[1] ?? []);
    }

    protected function decompressStream(string $data): string
    {
        $trimmed = ltrim($data, "\r\n");
        $res = @gzuncompress($trimmed);
        if ($res !== false) {
            return $res;
        }
        $res = @gzinflate($trimmed);
        if ($res !== false) {
            return $res;
        }
        if (strlen($trimmed) > 2) {
            $res = @gzinflate(substr($trimmed, 2));
            if ($res !== false) {
                return $res;
            }
        }
        return $data;
    }

    protected function parseCMap(string $cmapText, array &$cmaps): void
    {
        // Parse beginbfchar ... endbfchar: <srcHex> <dstHex>
        if (preg_match_all('/beginbfchar\s*(.*?)\s*endbfchar/s', $cmapText, $sections)) {
            foreach ($sections[1] as $sec) {
                if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $sec, $pairs, PREG_SET_ORDER)) {
                    foreach ($pairs as $p) {
                        $src = strtoupper($p[1]);
                        $cmaps[$src] = $this->hexToUtf8($p[2]);
                    }
                }
            }
        }

        // Parse beginbfrange ... endbfrange: <startHex> <endHex> <dstStartHex>
        if (preg_match_all('/beginbfrange\s*(.*?)\s*endbfrange/s', $cmapText, $sections)) {
            foreach ($sections[1] as $sec) {
                if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $sec, $ranges, PREG_SET_ORDER)) {
                    foreach ($ranges as $r) {
                        $start = hexdec($r[1]);
                        $end = hexdec($r[2]);
                        $dst = hexdec($r[3]);
                        $srcLen = strlen($r[1]);
                        $dstLen = strlen($r[3]);
                        if ($end - $start > 512) {
                            continue;
                        }
                        for ($code = $start; $code <= $end; $code++) {
                            $srcHex = strtoupper(str_pad(dechex($code), $srcLen, '0', STR_PAD_LEFT));
                            $dstHex = str_pad(dechex($dst + ($code - $start)), $dstLen, '0', STR_PAD_LEFT);
                            $cmaps[$srcHex] = $this->hexToUtf8($dstHex);
                        }
                    }
                }
            }
        }
    }

    protected function extractTextFromBlock(string $block, array $cmaps): string
    {
        $out = '';

        // Match TJ arrays, Tj literal strings, or Tj hex strings
        if (preg_match_all('/\[(.*?)\]\s*TJ|\(([^)]*(?:\\.[^)]*)*)\)\s*Tj|<([0-9A-Fa-f]+)>\s*Tj/s', $block, $ops, PREG_SET_ORDER)) {
            foreach ($ops as $op) {
                if (!empty($op[1])) {
                    // TJ array can contain (...) or <...>
                    if (preg_match_all('/\(([^)]*(?:\\.[^)]*)*)\)|<([0-9A-Fa-f]+)>|(-?\d+(?:\.\d+)?)/s', $op[1], $parts, PREG_SET_ORDER)) {
                        foreach ($parts as $pt) {
                            if (!empty($pt[1])) {
                                $out .= $this->unescapePdfLiteral($pt[1]);
                            } elseif (!empty($pt[2])) {
                                $out .= $this->decodeHexToken($pt[2], $cmaps);
                            } elseif (isset($pt[3]) && (float) $pt[3] < -120) {
                                $out .= ' ';
                            }
                        }
                    }
                } elseif (isset($op[2]) && $op[2] !== '') {
                    $out .= $this->unescapePdfLiteral($op[2]);
                } elseif (!empty($op[3])) {
                    $out .= $this->decodeHexToken($op[3], $cmaps);
                }
            }
        }

        // Clean up control chars while keeping ASCII + spaces
        $out = preg_replace('/[^\x20-\x7E]/', ' ', $out);
        return trim(preg_replace('/\s+/', ' ', $out));
    }

    protected function decodeHexToken(string $hex, array $cmaps): string
    {
        $hex = strtoupper($hex);
        if (!empty($cmaps)) {
            // Try 4-hex-digit (2-byte CID) chunks first, then 2-hex-digit chunks
            if (strlen($hex) % 4 === 0) {
                $mapped = '';
                $allMatched = true;
                for ($i = 0; $i < strlen($hex); $i += 4) {
                    $chunk = substr($hex, $i, 4);
                    if (isset($cmaps[$chunk])) {
                        $mapped .= $cmaps[$chunk];
                    } else {
                        $allMatched = false;
                        break;
                    }
                }
                if ($allMatched && $mapped !== '') {
                    return $mapped;
                }
            }
            if (strlen($hex) % 2 === 0) {
                $mapped = '';
                $hits = 0;
                for ($i = 0; $i < strlen($hex); $i += 2) {
                    $chunk = substr($hex, $i, 2);
                    if (isset($cmaps[$chunk])) {
                        $mapped .= $cmaps[$chunk];
                        $hits++;
                    }
                }
                if ($hits > 0) {
                    return $mapped;
                }
            }
        }

        // Direct UTF-16BE or ASCII hex decode
        return $this->hexToUtf8($hex);
    }

    protected function hexToUtf8(string $hex): string
    {
        if (strlen($hex) % 2 !== 0) {
            $hex = '0' . $hex;
        }
        $bin = @hex2bin($hex);
        if ($bin === false) {
            return '';
        }
        if (strlen($hex) >= 4 && str_contains($bin, "\x00") && function_exists('mb_convert_encoding')) {
            return (string) @mb_convert_encoding($bin, 'UTF-8', 'UTF-16BE');
        }
        return $bin;
    }

    protected function unescapePdfLiteral(string $str): string
    {
        return str_replace(
            ['\\(', '\\)', '\\\\', '\\n', '\\r', '\\t'],
            ['(', ')', '\\', "\n", ' ', ' '],
            $str
        );
    }

    protected function hasMeaningfulText(string $text): bool
    {
        $alphaNum = preg_replace('/[^A-Za-z0-9]/', '', $text);
        return strlen($alphaNum) >= 30;
    }
}
