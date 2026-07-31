<?php

namespace App\Http\Controllers;

use App\Models\Document;

class StatisticsController extends Controller
{
    private const MONTH_NAMES = [
        '01' => 'Janeiro', '02' => 'Fevereiro', '03' => 'Março', '04' => 'Abril',
        '05' => 'Maio', '06' => 'Junho', '07' => 'Julho', '08' => 'Agosto',
        '09' => 'Setembro', '10' => 'Outubro', '11' => 'Novembro', '12' => 'Dezembro',
    ];

    /**
     * Monta a página de estatísticas: total gasto por ano, detalhado por mês
     * e por item (produto/serviço danificado/reparado), sempre somando os
     * novos orçamentos aprovados que forem adicionados.
     */
    public function index()
    {
        $documents = Document::whereNotNull('document_date')
            ->whereNotNull('value')
            ->get();

        $grouped = $documents->groupBy(fn ($doc) => $doc->document_date->format('Y'));

        $years = [];

        foreach ($grouped->sortKeysDesc() as $year => $docsOfYear) {
            $months = $docsOfYear
                ->groupBy(fn ($doc) => $doc->document_date->format('m'))
                ->map(fn ($docsOfMonth) => (float) $docsOfMonth->sum('value'))
                ->sortKeysDesc();

            $items = $docsOfYear
                ->groupBy(fn ($doc) => $doc->product_name ?: 'Não identificado')
                ->map(fn ($group) => [
                    'quantidade' => $group->count(),
                    'total' => (float) $group->sum('value'),
                ])
                ->sortByDesc('total');

            $selbs = $docsOfYear
                ->groupBy(fn ($doc) => $doc->selb_name ?: 'Não informado')
                ->map(fn ($group) => [
                    'quantidade' => $group->count(),
                    'total' => (float) $group->sum('value'),
                ])
                ->sortByDesc('total');

            $years[$year] = [
                'total' => (float) $docsOfYear->sum('value'),
                'months' => $months,
                'items' => $items,
                'selbs' => $selbs,
            ];
        }

        $grandTotal = (float) $documents->sum('value');
        $monthNames = self::MONTH_NAMES;

        return view('statistics.index', compact('years', 'grandTotal', 'monthNames'));
    }
}
