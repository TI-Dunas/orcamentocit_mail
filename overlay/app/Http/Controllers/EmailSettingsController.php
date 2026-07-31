<?php

namespace App\Http\Controllers;

use App\Models\AllowedSender;
use App\Models\EmailSetting;
use App\Services\EmailImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EmailSettingsController extends Controller
{
    public function index()
    {
        $this->ensureAdmin();

        $settings = EmailSetting::first();
        $senders = AllowedSender::orderBy('email')->get();

        return view('email-settings.index', compact('settings', 'senders'));
    }

    public function update(Request $request)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'imap_host' => ['required', 'string', 'max:255'],
            'imap_port' => ['required', 'integer'],
            'imap_encryption' => ['nullable', 'string', 'in:ssl,tls'],
            'username' => ['required', 'string', 'max:255'],
            'password' => ['nullable', 'string'],
        ]);

        $settings = EmailSetting::first() ?? new EmailSetting();
        $settings->imap_host = $data['imap_host'];
        $settings->imap_port = $data['imap_port'];
        $settings->imap_encryption = $data['imap_encryption'] ?? null;
        $settings->username = $data['username'];

        // Só sobrescreve a senha se um novo valor foi digitado
        if (!empty($data['password'])) {
            $settings->password = $data['password'];
        }

        $settings->active = $request->boolean('active');
        $settings->save();

        return back()->with('status', 'Configurações de e-mail salvas com sucesso.');
    }

    public function storeSender(Request $request)
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', 'unique:allowed_senders,email'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        AllowedSender::create([
            'email' => strtolower($data['email']),
            'name' => $data['name'] ?? null,
            'active' => true,
        ]);

        return back()->with('status', 'Remetente cadastrado com sucesso.');
    }

    public function destroySender(AllowedSender $sender)
    {
        $this->ensureAdmin();

        $sender->delete();

        return back()->with('status', 'Remetente removido.');
    }

    /**
     * Dispara uma verificação manual imediata, sem esperar o agendamento.
     */
    public function runNow(EmailImportService $service)
    {
        $this->ensureAdmin();

        $result = $service->run();

        return back()->with(
            'status',
            "Verificação manual concluída: {$result['processed']} e-mail(s) verificado(s), {$result['imported']} registro(s) importado(s). {$result['message']}"
        );
    }

    private function ensureAdmin(): void
    {
        abort_unless(optional(Auth::user())->is_admin, 403, 'Apenas administradores podem acessar esta página.');
    }
}
