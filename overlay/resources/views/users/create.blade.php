@extends('layouts.app')

@section('title', 'Novo Usuário')

@section('content')
    <h1 class="h3 mb-4">Novo Usuário</h1>

    <div class="bg-white p-4 rounded shadow-sm" style="max-width: 480px;">
        <form action="{{ route('users.store') }}" method="POST">
            @csrf
            <div class="mb-3">
                <label for="name" class="form-label">Nome</label>
                <input type="text" name="name" id="name" class="form-control" value="{{ old('name') }}" required>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">E-mail</label>
                <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Senha</label>
                <input type="password" name="password" id="password" class="form-control" required minlength="6">
            </div>
            <div class="mb-3 form-check">
                <input type="checkbox" name="is_admin" id="is_admin" class="form-check-input" value="1">
                <label for="is_admin" class="form-check-label">Administrador</label>
            </div>
            <button type="submit" class="btn btn-success">Criar Usuário</button>
        </form>
    </div>
@endsection
