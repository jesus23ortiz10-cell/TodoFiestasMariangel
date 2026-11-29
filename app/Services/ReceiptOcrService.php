<?php

namespace App\Services;

class ReceiptOcrService
{
    public function extractText(string $absoluteImagePath): string
    {
        if (!file_exists($absoluteImagePath)) {
            return '';
        }

        $scriptPath = storage_path('app/ocr_reader.ps1');
        if (!file_exists($scriptPath)) {
            return '';
        }

        $cmd = sprintf(
            'powershell -NoProfile -NonInteractive -ExecutionPolicy Bypass -File %s -ImagePath %s 2>&1',
            escapeshellarg($scriptPath),
            escapeshellarg($absoluteImagePath)
        );

        $output = shell_exec($cmd);
        return is_string($output) ? trim($output) : '';
    }

    public function extractAmountFromImage(string $absoluteImagePath): array
    {
        $text = $this->extractText($absoluteImagePath);
        $amount = $this->parseAmountFromText($text);

        return [
            'amount' => $amount,
            'text' => $text,
        ];
    }

    public function parseAmountFromText(string $text): float
    {
        if (trim($text) === '') {
            return 0.0;
        }

        // Normalizar espacios y saltos de línea
        $normalized = str_replace(["\r\n", "\r"], "\n", $text);
        $lines = array_values(array_filter(array_map('trim', explode("\n", $normalized)), fn ($l) => $l !== ''));

        $keywordCandidates = [];
        $currencyCandidates = [];
        $formattedCandidates = [];

        $amountKeywords = '/(cu[aá]nto|valor|monto|total|enviaste|pagaste|transferencia|recibiste|importe)/iu';
        $ignoreLineKeywords = '/(costo\s+de|comisi[oó]n|iva\s|saldo\s+disponible|celular|tel[eé]fono|referencia|comprobante|aprobaci[oó]n|cuenta\s+n|documento|nit|c[eé]dula)/iu';

        // 1. Buscar montos en la misma línea o la línea inmediatamente siguiente a palabras clave de valor
        foreach ($lines as $i => $line) {
            if (preg_match($amountKeywords, $line) && !preg_match('/(costo|comisi[oó]n)/iu', $line)) {
                $valSame = $this->extractBestNumberFromString($line, true);
                if ($valSame > 0) {
                    $keywordCandidates[] = $valSame;
                }
                if (isset($lines[$i + 1])) {
                    $valNext = $this->extractBestNumberFromString($lines[$i + 1], true);
                    if ($valNext > 0) {
                        $keywordCandidates[] = $valNext;
                    }
                }
                if (isset($lines[$i + 2]) && $valSame <= 0 && ($valNext ?? 0) <= 0) {
                    $valNext2 = $this->extractBestNumberFromString($lines[$i + 2], true);
                    if ($valNext2 > 0) {
                        $keywordCandidates[] = $valNext2;
                    }
                }
            }
        }

        // 2. Buscar todos los montos con símbolo $ en cualquier línea que no sea comisión/costo $0
        foreach ($lines as $line) {
            if (preg_match($ignoreLineKeywords, $line) && !preg_match($amountKeywords, $line)) {
                continue;
            }
            if (preg_match_all('/\$\s*([0-9]{1,3}(?:[.\s,][0-9]{3})+(?:[.,][0-9]{1,2})?|[0-9]{3,8}(?:[.,][0-9]{1,2})?)/u', $line, $matches)) {
                foreach ($matches[1] as $raw) {
                    $val = $this->parseColombianNumber($raw);
                    if ($val >= 100 && $val <= 100000000) {
                        $currencyCandidates[] = $val;
                    }
                }
            }
        }

        if (!empty($keywordCandidates)) {
            return (float) max($keywordCandidates);
        }

        if (!empty($currencyCandidates)) {
            return (float) max($currencyCandidates);
        }

        // 3. Buscar números con formato de miles colombiano (ej. 35.000 o 120.000,00)
        foreach ($lines as $line) {
            if (preg_match($ignoreLineKeywords, $line)) {
                continue;
            }
            if (preg_match_all('/(?<![0-9.\-])([1-9][0-9]{0,2}(?:\.[0-9]{3})+(?:,[0-9]{1,2})?)(?![0-9.])/u', $line, $matches)) {
                foreach ($matches[1] as $raw) {
                    // Si tiene 2 puntos (ej. cédula 1.090.458.231 tiene 3 puntos), solo aceptar hasta millones razonables
                    if (substr_count($raw, '.') <= 2) {
                        $val = $this->parseColombianNumber($raw);
                        if ($val >= 500 && $val <= 50000000) {
                            $formattedCandidates[] = $val;
                        }
                    }
                }
            }
        }

        if (!empty($formattedCandidates)) {
            return (float) max($formattedCandidates);
        }

        // 4. Respaldo: números enteros limpios (ej. 35000) que no sean años (2020-2035) ni celulares (10 dígitos empezando en 3)
        $plainCandidates = [];
        foreach ($lines as $line) {
            if (preg_match($ignoreLineKeywords, $line)) {
                continue;
            }
            if (preg_match_all('/\b([1-9][0-9]{2,7})\b/', $line, $matches)) {
                foreach ($matches[1] as $numStr) {
                    $val = (float) $numStr;
                    if ($val >= 2020 && $val <= 2035) {
                        continue;
                    }
                    if ($val >= 500 && $val <= 50000000) {
                        $plainCandidates[] = $val;
                    }
                }
            }
        }

        if (!empty($plainCandidates)) {
            return (float) max($plainCandidates);
        }

        return 0.0;
    }

    private function extractBestNumberFromString(string $str, bool $allowPlain = false): float
    {
        if (preg_match('/\$\s*([0-9]{1,3}(?:[.\s,][0-9]{3})+(?:[.,][0-9]{1,2})?|[0-9]{3,8}(?:[.,][0-9]{1,2})?)/u', $str, $m)) {
            $val = $this->parseColombianNumber($m[1]);
            if ($val >= 100 && $val <= 100000000) {
                return $val;
            }
        }

        if (preg_match('/(?<![0-9.\-])([1-9][0-9]{0,2}(?:\.[0-9]{3})+(?:,[0-9]{1,2})?)(?![0-9.])/u', $str, $m)) {
            if (substr_count($m[1], '.') <= 2) {
                $val = $this->parseColombianNumber($m[1]);
                if ($val >= 100 && $val <= 100000000) {
                    return $val;
                }
            }
        }

        if ($allowPlain && preg_match('/\b([1-9][0-9]{2,7}(?:[.,][0-9]{1,2})?)\b/', $str, $m)) {
            $val = $this->parseColombianNumber($m[1]);
            if (($val < 2020 || $val > 2035) && $val >= 500 && $val <= 50000000) {
                return $val;
            }
        }

        return 0.0;
    }

    private function parseColombianNumber(string $raw): float
    {
        $s = trim($raw);
        // Quitar espacios internos que el OCR a veces inserta entre puntos de miles (ej. "35. 000")
        $s = preg_replace('/\s+/', '', $s);

        // Si termina en ,00 o .00 (centavos), quitar los centavos o conservarlos como decimal
        if (preg_match('/^(.+)[,.]([0-9]{1,2})$/', $s, $m)) {
            $intPart = preg_replace('/\D/', '', $m[1]);
            return (float) ($intPart . '.' . $m[2]);
        }

        // Si son bloques de miles separados por punto o coma (ej. 35.000 o 35,000)
        $digits = preg_replace('/\D/', '', $s);
        return (float) $digits;
    }
}
