@extends('layouts.app')

@section('title', 'Página Principal')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Orçamentos Importados</h1>
        <a href="{{ route('upload.create') }}" class="btn btn-success">+ Novo Upload</a>
    </div>

    @if ($documents->isEmpty())
        <div class="alert alert-info">
            Nenhum orçamento importado ainda.
            <a href="{{ route('upload.create') }}">Fazer upload de um PDF</a>.
        </div>
    @else
        <div class="table-responsive bg-white rounded shadow-sm">
            <table class="table table-striped table-bordered mb-0 align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Data de Aprovação</th>
                        <th>Nome</th>
                        <th>Produto</th>
                        <th>Serviço</th>
                        <th>Valor Orçado</th>
                        <th>Aprovação</th>
                        <th>Arquivo de origem</th>
                        @if (optional(auth()->user())->is_admin)
                            <th>Ações</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($documents as $doc)
                        <tr>
                            <td>{{ optional($doc->document_date)->format('d/m/Y') ?? '-' }}</td>
                            <td>{{ $doc->selb_name ?? '-' }}</td>
                            <td>{{ $doc->product_name ?? '-' }}</td>
                            <td>{{ $doc->service ?? '-' }}</td>
                            <td>
                                @if ($doc->value !== null)
                                    R$ {{ number_format($doc->value, 2, ',', '.') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                @if ($doc->approved === true)
                                    <span class="badge bg-success">Aprovado</span>
                                @elseif ($doc->approved === false)
                                    <span class="badge bg-danger">Reprovado</span>
                                @else
                                    <span class="badge bg-secondary">-</span>
                                @endif
                            </td>
                            <td class="text-muted small">{{ $doc->original_filename ?? '-' }}</td>
                            @if (optional(auth()->user())->is_admin)
                                <td>
                                    <form action="{{ route('documents.destroy', $doc) }}" method="POST"
                                          onsubmit="return confirm('Tem certeza que deseja excluir este registro?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Excluir</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $documents->links() }}
        </div>
    @endif
@endsection
