<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\Controller;
use App\Models\DocumentRepo;
use App\Models\VersionRepo;
use App\Services\Audit;
use App\Services\Auth;
use App\Services\Http;
use App\Services\Markdown;

class DocumentApiController extends Controller
{
    public function save(array $params): void
    {
        $doc = DocumentRepo::find($this->wsId(), (int)$params['id']);
        if (!$doc) {
            $this->jsonFail('not_found', 'Document not found.', 404);
        }
        // Writers edit their own documents; editors may edit any in editable states.
        if ((int)$doc['created_by'] !== $this->userId() && !Auth::can('document.review')) {
            $this->jsonFail('forbidden', 'You cannot edit this document.', 403);
        }
        if (!in_array($doc['status'], ['draft', 'changes_requested'], true)) {
            $this->jsonFail('invalid_transition', 'This document is locked in status ' . $doc['status'] . '.', 422);
        }
        $input = Http::input();
        $title = trim((string)($input['title'] ?? ''));
        $body = (string)($input['body_md'] ?? '');
        if ($title === '') {
            $this->jsonFail('validation_failed', 'Title is required.', 422);
        }
        $note = trim((string)($input['change_note'] ?? '')) ?: 'Saved revision';
        $nextNo = VersionRepo::nextNo((int)$doc['id']);
        VersionRepo::add((int)$doc['id'], $nextNo, $title, $body, $note, $this->userId());
        DocumentRepo::applyPatch((int)$doc['id'], [
            'title' => $title,
            'body_md' => $body,
            'word_count' => Markdown::wordCount($body),
            'current_version_id' => $nextNo,
            'updated_by' => $this->userId(),
            'updated_at' => now_utc(),
        ]);
        Audit::log('document.autosave', 'documents', (int)$doc['id'], ['version' => $nextNo]);
        $this->jsonOk([
            'version_no' => $nextNo,
            'word_count' => Markdown::wordCount($body),
            'saved_at' => now_utc(),
        ]);
    }
}
