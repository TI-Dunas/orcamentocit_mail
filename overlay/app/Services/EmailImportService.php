<?php

namespace App\Services;

use App\Models\AllowedSender;
use App\Models\EmailSetting;
use Illuminate\Support\Facades\Log;
use Webklex\PHPIMAP\ClientManager;

class EmailImportService
{
    public function __construct(private PdfImportService $pdfImporter)
    {
    }

    /**
     * Conecta na caixa de e-mail configurada, procura mensagens não lidas
     * vindas de remetentes autorizados, baixa os anexos PDF e importa cada
     * um usando o mesmo PdfImportService do upload manual.
     *
     * @return array{processed:int, imported:int, skipped:int, message:string}
     */
    public function run(): array
    {
        $settings = EmailSetting::first();

        if (!$settings || !$settings->active) {
            return [
                'processed' => 0,
                'imported' => 0,
                'skipped' => 0,
                'message' => 'Configuração de e-mail inativa ou não cadastrada.',
            ];
        }

        $allowedSenders = AllowedSender::where('active', true)
            ->pluck('email')
            ->map(fn ($email) => strtolower(trim($email)))
            ->all();

        if (empty($allowedSenders)) {
            return [
                'processed' => 0,
                'imported' => 0,
                'skipped' => 0,
                'message' => 'Nenhum remetente autorizado cadastrado.',
            ];
        }

        $processed = 0;
        $imported = 0;

        try {
            $clientManager = new ClientManager();

            $client = $clientManager->make([
                'host' => $settings->imap_host,
                'port' => $settings->imap_port,
                'encryption' => $settings->imap_encryption ?: 'ssl',
                'validate_cert' => true,
                'username' => $settings->username,
                'password' => $settings->password,
                'protocol' => 'imap',
            ]);

            $client->connect();

            $folder = $client->getFolder('INBOX');
            $messages = $folder->query()->unseen()->get();

            foreach ($messages as $message) {
                $processed++;

                if (!$this->subjectMatchesOrcamento($message)) {
                    unset($message);
                    continue;
                }

                $senderEmail = $this->extractSenderEmail($message);

                if (!$senderEmail || !in_array($senderEmail, $allowedSenders, true)) {
                    Log::info("E-mail import: mensagem ignorada - remetente '{$senderEmail}' não está na lista de autorizados.");
                    continue;
                }

                $senderRecord = AllowedSender::whereRaw('LOWER(email) = ?', [$senderEmail])->first();
                $selbName = ($senderRecord && $senderRecord->name) ? $senderRecord->name : $senderEmail;

                $attachmentCount = 0;

                try {
                    $attachmentCount = $message->getAttachments()->count();
                } catch (\Throwable $e) {
                    Log::warning('E-mail import: falha ao contar anexos - ' . $e->getMessage());
                }

                if ($attachmentCount === 0) {
                    Log::info("E-mail import: e-mail de '{$senderEmail}' não tinha nenhum anexo.");
                }

                $importedFromThisEmail = $this->processAttachments($message, $selbName);

                if ($attachmentCount > 0 && $importedFromThisEmail === 0) {
                    Log::info("E-mail import: e-mail de '{$senderEmail}' tinha {$attachmentCount} anexo(s), mas nenhum registro foi extraído (verifique se são PDFs com extensão .pdf e se o layout é reconhecível).");
                }

                $imported += $importedFromThisEmail;

                try {
                    $message->setFlag('Seen');
                } catch (\Throwable $e) {
                    Log::warning('E-mail import: falha ao marcar mensagem como lida - ' . $e->getMessage());
                }

                // Libera memória explicitamente antes de seguir para o próximo
                // e-mail, para reduzir o acúmulo em caixas com muitas mensagens.
                unset($message);
                gc_collect_cycles();
            }

            $client->disconnect();
        } catch (\Throwable $e) {
            Log::error('E-mail import: falha ao conectar/consultar a caixa via IMAP - ' . $e->getMessage());

            return [
                'processed' => $processed,
                'imported' => $imported,
                'skipped' => 0,
                'message' => 'Erro ao conectar: ' . $e->getMessage(),
            ];
        }

        return [
            'processed' => $processed,
            'imported' => $imported,
            'skipped' => max(0, $processed - $imported),
            'message' => 'Concluído.',
        ];
    }

    /**
     * Verifica se o assunto do e-mail contém "orçamento" ou "orçamentos",
     * com ou sem acento, em qualquer capitalização (ex: Orçamento, ORCAMENTOS).
     */
    private function subjectMatchesOrcamento($message): bool
    {
        try {
            $subject = (string) $message->getSubject();
        } catch (\Throwable $e) {
            Log::warning('E-mail import: falha ao ler assunto - ' . $e->getMessage());

            return false;
        }

        $subjectLower = mb_strtolower($subject, 'UTF-8');
        $matches = (bool) preg_match('/or[çc]amentos?/u', $subjectLower);

        if (!$matches) {
            Log::info("E-mail import: assunto lido foi \"{$subject}\" - não contém \"orçamento\"/\"orçamentos\".");
        }

        return $matches;
    }

    private function extractSenderEmail($message): ?string
    {
        try {
            $from = $message->getFrom();

            if ($from && count($from) > 0) {
                $address = $from[0];

                return strtolower(trim($address->mail ?? ''));
            }
        } catch (\Throwable $e) {
            Log::warning('E-mail import: falha ao ler remetente - ' . $e->getMessage());
        }

        return null;
    }

    private function processAttachments($message, string $selbName): int
    {
        $imported = 0;

        try {
            $attachments = $message->getAttachments();
        } catch (\Throwable $e) {
            Log::warning('E-mail import: falha ao ler anexos - ' . $e->getMessage());

            return 0;
        }

        $destinationDir = storage_path('app/pdfs');

        if (!is_dir($destinationDir)) {
            mkdir($destinationDir, 0775, true);
        }

        foreach ($attachments as $attachment) {
            try {
                $originalName = $attachment->getName() ?: (uniqid('anexo_') . '.pdf');
                $isPdfByExtension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) === 'pdf';

                $isPdfByMime = false;
                try {
                    $mime = method_exists($attachment, 'getMimeType') ? $attachment->getMimeType() : null;
                    $isPdfByMime = $mime && str_contains(strtolower($mime), 'pdf');
                } catch (\Throwable $e) {
                    // getMimeType pode não existir em todas as versões; ignora e segue só pela extensão
                }

                if (!$isPdfByExtension && !$isPdfByMime) {
                    Log::info("E-mail import: anexo '{$originalName}' ignorado (não reconhecido como PDF).");
                    continue;
                }

                $storedName = uniqid('email_') . '_' . preg_replace('/[^A-Za-z0-9_.\-]/', '_', $originalName);

                if (!str_ends_with(strtolower($storedName), '.pdf')) {
                    $storedName .= '.pdf';
                }

                $attachment->save($destinationDir . '/', $storedName);

                $fullPath = $destinationDir . '/' . $storedName;

                $count = $this->pdfImporter->importFromPath($fullPath, $originalName, $selbName);

                if ($count === 0) {
                    Log::info("E-mail import: anexo '{$originalName}' foi baixado, mas nenhum registro foi extraído dele.");
                }

                $imported += $count;
            } catch (\Throwable $e) {
                Log::warning('E-mail import: falha ao processar anexo - ' . $e->getMessage());
            }
        }

        return $imported;
    }
}
