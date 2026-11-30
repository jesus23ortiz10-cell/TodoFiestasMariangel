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

    public function extractSupplierInvoiceData(string $absoluteImagePath): array
    {
        $text = $this->extractText($absoluteImagePath);
        return $this->parseSupplierInvoiceFromText($text);
    }

    public function parseSupplierInvoiceFromText(string $text): array
    {
        $result = [
            'supplier' => '',
            'phone' => '',
            'document' => '',
            'type' => 'Crédito',
            'credit_amount' => 0.0,
            'cash_amount' => 0.0,
            'amount' => 0.0,
            'invoice' => '',
            'date' => '',
            'due_date' => '',
            'text' => $text,
        ];

        if (trim($text) === '') {
            return $result;
        }

        $normalized = str_replace(["\r\n", "\r"], "\n", $text);
        $lines = array_values(array_filter(array_map('trim', explode("\n", $normalized)), fn ($l) => $l !== ''));

        // 1. Documento / NIT / Cédula
        foreach ($lines as $line) {
            if (preg_match('/(?:nit|documento|doc|cc|c\.?c\.?|c[eé]dula|rut)[\s.:#-]*([0-9]{1,3}(?:[.\s][0-9]{3}){1,3}(?:\s*-\s*[0-9])?|[0-9]{6,12}(?:\s*-\s*[0-9])?)/iu', $line, $m)) {
                $result['document'] = preg_replace('/\s+/', '', trim($m[1]));
                break;
            }
        }
        if ($result['document'] === '') {
            foreach ($lines as $line) {
                if (preg_match('/\b([0-9]{8,10}-[0-9])\b/', $line, $m)) {
                    $result['document'] = $m[1];
                    break;
                }
            }
        }

        // 2. Teléfono / Celular
        foreach ($lines as $line) {
            if (preg_match('/(?:tel[eé]fono|tel|cel|celular|whatsapp|m[oó]vil|contacto)[\s.:#-]*(\+?57[\s-]*)?(3[0-9]{2}[\s.-]?[0-9]{3}[\s.-]?[0-9]{4}|[0-9]{7,10})/iu', $line, $m)) {
                $result['phone'] = trim($m[2]);
                break;
            }
        }
        if ($result['phone'] === '') {
            foreach ($lines as $line) {
                if (preg_match('/\b(3[0-9]{2}[\s.-]?[0-9]{3}[\s.-]?[0-9]{4})\b/', $line, $m)) {
                    $result['phone'] = trim($m[1]);
                    break;
                }
            }
        }

        // 3. Número de factura
        foreach ($lines as $line) {
            if (preg_match('/(?:factura(?:\s+de\s+venta)?|fv|fac|nro|n\.?[o°]|recibo|comprobante)[\s.:#-]*([A-Z]{1,4}\s*-\s*[0-9]{1,8}|[A-Z]{1,4}[0-9]{2,8}|[0-9]{3,10})/iu', $line, $m)) {
                $candidate = preg_replace('/\s+/', '', strtoupper(trim($m[1])));
                if ($candidate !== '' && $candidate !== preg_replace('/\D/', '', $result['document'])) {
                    $result['invoice'] = $candidate;
                    break;
                }
            }
        }
        if ($result['invoice'] === '') {
            foreach ($lines as $line) {
                if (preg_match('/\b(FV-?[0-9]{2,8}|FE-?[0-9]{2,8}|FP-?[0-9]{2,8}|FAC-?[0-9]{2,8})\b/i', $line, $m)) {
                    $result['invoice'] = strtoupper($m[1]);
                    break;
                }
            }
        }

        // 4. Fechas (emisión y vencimiento del crédito)
        $allDates = [];
        foreach ($lines as $line) {
            $isoDate = $this->extractIsoDateFromLine($line);
            if ($isoDate !== '') {
                if (preg_match('/(venc|vence|plazo|l[ií]mite|pago\s+hasta)/iu', $line)) {
                    $result['due_date'] = $isoDate;
                } elseif (preg_match('/(fecha|emisi[oó]n|expedici[oó]n)/iu', $line) && $result['date'] === '') {
                    $result['date'] = $isoDate;
                }
                $allDates[] = $isoDate;
            }
        }
        if ($result['date'] === '' && !empty($allDates)) {
            $result['date'] = $allDates[0];
        }
        if ($result['due_date'] === '' && count($allDates) >= 2) {
            $result['due_date'] = $allDates[1];
        }

        // 5. Modalidad (Crédito / Contado) y valores
        $totalAmount = $this->parseAmountFromText($text);
        $creditVal = 0.0;
        $cashVal = 0.0;
        $foundCreditWord = false;
        $foundCashWord = false;

        foreach ($lines as $i => $line) {
            if (preg_match('/cr[eé]dito|saldo|pendiente|por\s+pagar|debe/iu', $line)) {
                $foundCreditWord = true;
                $v = $this->extractBestNumberFromString($line, true);
                if ($v <= 0 && isset($lines[$i + 1])) {
                    $v = $this->extractBestNumberFromString($lines[$i + 1], true);
                }
                if ($v > 0) {
                    $creditVal = max($creditVal, $v);
                }
            }
            if (preg_match('/contado|efectivo|abono|pagado|recibido/iu', $line)) {
                $foundCashWord = true;
                $v = $this->extractBestNumberFromString($line, true);
                if ($v <= 0 && isset($lines[$i + 1])) {
                    $v = $this->extractBestNumberFromString($lines[$i + 1], true);
                }
                if ($v > 0) {
                    $cashVal = max($cashVal, $v);
                }
            }
        }

        if ($creditVal <= 0 && $cashVal <= 0 && $totalAmount > 0) {
            if ($foundCashWord && !$foundCreditWord) {
                $cashVal = $totalAmount;
                $result['type'] = 'Contado';
            } else {
                $creditVal = $totalAmount;
                $result['type'] = 'Crédito';
            }
        } elseif ($creditVal > 0) {
            $result['type'] = 'Crédito';
        } elseif ($cashVal > 0) {
            $result['type'] = 'Contado';
        }

        $result['credit_amount'] = $creditVal;
        $result['cash_amount'] = $cashVal;
        $result['amount'] = max($totalAmount, $creditVal + $cashVal);

        // 6. Nombre del proveedor
        foreach ($lines as $line) {
            if (preg_match('/(?:proveedor|empresa|raz[oó]n\s+social|distribuidora|comercializadora|nombre)[\s.:#-]+(.+)/iu', $line, $m)) {
                $cand = trim($m[1]);
                if (mb_strlen($cand) >= 3) {
                    $result['supplier'] = $cand;
                    break;
                }
            }
        }
        if ($result['supplier'] === '') {
            $skipWords = '/^(factura|nit|rut|fecha|vencimiento|telefono|tel|celular|direccion|total|valor|subtotal|iva|credito|contado|cliente|todo\s+fiestas|mariangel|[0-9\s.$,-]+)$/iu';
            foreach ($lines as $line) {
                $clean = trim($line);
                if (mb_strlen($clean) >= 4 && mb_strlen($clean) <= 55 && !preg_match($skipWords, $clean) && !preg_match('/todo\s*fiestas\s*mariangel/iu', $clean)) {
                    if (preg_match('/[A-Za-zÁÉÍÓÚÑáéíóúñ]{3,}/u', $clean)) {
                        $result['supplier'] = $clean;
                        break;
                    }
                }
            }
        }

        return $result;
    }

    private function extractIsoDateFromLine(string $line): string
    {
        if (preg_match('/\b(20[2-3][0-9])[\/\-](0[1-9]|1[0-2])[\/\-](0[1-9]|[12][0-9]|3[01])\b/', $line, $m)) {
            return "{$m[1]}-{$m[2]}-{$m[3]}";
        }
        if (preg_match('/\b(0?[1-9]|[12][0-9]|3[01])[\/\-](0?[1-9]|1[0-2])[\/\-](20[2-3][0-9])\b/', $line, $m)) {
            $d = str_pad($m[1], 2, '0', STR_PAD_LEFT);
            $mo = str_pad($m[2], 2, '0', STR_PAD_LEFT);
            return "{$m[3]}-{$mo}-{$d}";
        }
        return '';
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
