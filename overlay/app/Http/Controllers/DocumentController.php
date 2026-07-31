<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Support\Facades\Auth;

class DocumentController extends Controller
{
    /**
     * Exibe a página principal com a tabela de orçamentos, ordenada por
     * data de aprovação (mais recentes primeiro).
     */
    public function index()
    {
        $documents = Document::orderBy('document_date', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(20);

        return view('documents.index', compact('documents'));
    }

    /**
     * Exclui um registro de orçamento. Restrito a administradores.
     */
    public function destroy(Document $document)
    {
        abort_unless(optional(Auth::user())->is_admin, 403, 'Apenas administradores podem excluir registros.');

        $document->delete();

        return back()->with('status', 'Registro excluído com sucesso.');
    }
}
