<?php

namespace App\Services;

use App\Models\Document;
use Carbon\Carbon;
use Smalot\PdfParser\Parser;

class PdfImportService
{
    /**
     * Importa um arquivo PDF e cria os registros de Document correspondentes.
     * Retorna a quantidade de registros criados.
     *
     * Estratégia de extração (heurística, ajuste conforme o layout real dos
     * seus PDFs — veja o README para orientações de customização):
     *
     * 1. Tenta localizar linhas no formato "Nome do produto/serviço ... R$ 123,45"
     *    (comum em tabelas de orçamento linearizadas como texto).
     * 2. Se nenhuma linha nesse formato for encontrada, tenta extrair por
     *    rótulos conhecidos (Produto:, Serviço:, Valor:, Data:).
     * 3. Em ambos os casos, tenta identificar a data e o status de aprovação
     *    do orçamento (procurando por "aprovado" / "reprovado" / "data de
     *    aprovação" em qualquer parte do texto).
     */
    public function importFromPath(string $filePath, ?string $originalFilename = null, ?string $selbName = null): int
    {
        $parser = new Parser();
        $pdf = $parser->parseFile($filePath);
        $text = $pdf->getText();

        $approval = $this->extractApproval($text);
        $documentDate = $approval['date'] ?? $this->extractFirstDate($text);

        $created = $this->importTabularRows($text, $documentDate, $approval['approved'], $originalFilename, $selbName);

        if ($created === 0) {
            $created = $this->importLabeledFallback($text, $documentDate, $approval['approved'], $originalFilename, $selbName);
        }

        return $created;
    }

    /**
     * Tenta extrair linhas no padrão "Descrição ... R$ valor".
     */
    private function importTabularRows(string $text, ?string $documentDate, ?bool $approved, ?string $originalFilename, ?string $selbName = null): int
    {
        $lines = preg_split('/\r\n|\r|\n/', $text);
        $lines = array_map('trim', $lines);
        $lines = array_filter($lines, fn ($line) => $line !== '');

        // Linhas de totalização/resumo não devem virar itens da tabela
        $ignoredLabels = '/^(sub\s*-?total|total\s*(geral|final)?|desconto|frete|impostos?|valor\s*total)$/iu';

        $created = 0;

        foreach ($lines as $line) {
            if (preg_match('/^(.*?)\s+R\$\s*([\d\.]+,\d{2}|\d+(?:,\d{2})?)\s*$/u', $line, $matches)) {
                $name = trim($matches[1], " \t\-:.");
                $rawValue = $matches[2];

                if ($name === '' || preg_match($ignoredLabels, $name)) {
                    continue;
                }

                $lineDate = $this->extractFirstDate($line) ?? $documentDate;

                Document::create([
                    'product_name' => $name,
                    'service' => null,
                    'value' => $this->normalizeValue($rawValue),
                    'document_date' => $lineDate,
                    'approved' => $approved,
                    'original_filename' => $originalFilename,
                    'selb_name' => $selbName,
                ]);

                $created++;
            }
        }

        return $created;
    }

    /**
     * Fallback: extrai um único registro procurando por rótulos comuns
     * (Produto:, Serviço:, Valor:, Data:) em qualquer lugar do texto.
     */
    private function importLabeledFallback(string $text, ?string $documentDate, ?bool $approved, ?string $originalFilename, ?string $selbName = null): int
    {
        $product = $this->extractLabeled($text, ['produto', 'item', 'descrição', 'descricao']);
        $service = $this->extractLabeled($text, ['serviço', 'servico']);
        $value = $this->extractLabeled($text, ['valor total', 'valor', 'total']);

        if (!$product && !$service && !$value) {
            return 0;
        }

        Document::create([
            'product_name' => $product,
            'service' => $service,
            'value' => $value ? $this->normalizeValue($value) : null,
            'document_date' => $documentDate,
            'approved' => $approved,
            'original_filename' => $originalFilename,
            'selb_name' => $selbName,
        ]);

        return 1;
    }

    /**
     * Procura por indicação de aprovação/reprovação no texto e, se possível,
     * a data específica de aprovação (rótulo "Aprovação:" ou "Aprovado em:").
     *
     * @return array{approved: ?bool, date: ?string}
     */
    private function extractApproval(string $text): array
    {
        $approved = null;

        if (preg_match('/n[ãa]o\s+aprovado|reprovado/iu', $text)) {
            $approved = false;
        } elseif (preg_match('/aprovado/iu', $text)) {
            $approved = true;
        }

        $approvalDate = null;

        if (preg_match('/aprova[çc][ãa]o\s*[:\-]?\s*(\d{2}[\/\-]\d{2}[\/\-]\d{4})/iu', $text, $m)) {
            $approvalDate = $this->parseDate($m[1]);
        } elseif (preg_match('/aprovado\s*(?:em)?\s*[:\-]?\s*(\d{2}[\/\-]\d{2}[\/\-]\d{4})/iu', $text, $m)) {
            $approvalDate = $this->parseDate($m[1]);
        }

        return ['approved' => $approved, 'date' => $approvalDate];
    }

    /**
     * Extrai a primeira data no formato dd/mm/yyyy ou dd-mm-yyyy encontrada no texto.
     */
    private function extractFirstDate(string $text): ?string
    {
        if (preg_match('/\b(\d{2})[\/\-](\d{2})[\/\-](\d{4})\b/', $text, $m)) {
            return $this->parseDate("{$m[1]}/{$m[2]}/{$m[3]}");
        }

        return null;
    }

    private function parseDate(string $raw): ?string
    {
        $raw = str_replace('-', '/', $raw);

        try {
            return Carbon::createFromFormat('d/m/Y', $raw)->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Procura por um rótulo (ex: "Produto:") seguido de um valor na mesma linha.
     */
    private function extractLabeled(string $text, array $labels): ?string
    {
        foreach ($labels as $label) {
            $pattern = '/' . preg_quote($label, '/') . '\s*[:\-]\s*(.+)/iu';

            if (preg_match($pattern, $text, $m)) {
                $firstLine = explode("\n", trim($m[1]))[0];

                return trim($firstLine);
            }
        }

        return null;
    }

    /**
     * Converte um valor no formato brasileiro (1.234,56) para float (1234.56).
     */
    private function normalizeValue(string $raw): float
    {
        $raw = str_replace('.', '', $raw);
        $raw = str_replace(',', '.', $raw);

        return (float) $raw;
    }
}
