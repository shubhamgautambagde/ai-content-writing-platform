<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\DocumentRepo;
use App\Models\VersionRepo;
use App\Services\Audit;
use App\Services\Http;
use App\Services\Markdown;
use App\Services\Session;

class VersionController extends Controller
{
    public function index(array $params): void
    {
        $doc = DocumentRepo::find($this->wsId(), (int)$params['id']);
        if (!$doc) {
            Http::abort(404, 'Document not found.');
        }
        $this->render('app/documents/versions', [
            'pageTitle' => 'Version history — ' . $doc['title'],
            'doc' => $doc, 'versions' => VersionRepo::list((int)$doc['id']),
        ], 'app');
    }

    public function show(array $params): void
    {
        $doc = DocumentRepo::find($this->wsId(), (int)$params['id']);
        if (!$doc) {
            Http::abort(404, 'Document not found.');
        }
        $version = VersionRepo::find((int)$doc['id'], (int)$params['v']);
        if (!$version) {
            Http::abort(404, 'Version not found.');
        }
        $this->render('app/documents/version_show', [
            'pageTitle' => 'Version ' . $version['version_no'],
            'doc' => $doc, 'version' => $version,
        ], 'app');
    }

    public function restore(array $params): void
    {
        $doc = DocumentRepo::find($this->wsId(), (int)$params['id']);
        if (!$doc) {
            Http::abort(404, 'Document not found.');
        }
        $version = VersionRepo::find((int)$doc['id'], (int)$params['v']);
        if (!$version) {
            Http::abort(404, 'Version not found.');
        }
        if (!in_array($doc['status'], ['draft', 'changes_requested'], true)) {
            Session::flash('error', 'Only drafts or requested-changes documents can be restored to an earlier version.');
            redirect_to('/app/documents/' . $doc['id'] . '/versions');
        }
        $nextNo = VersionRepo::nextNo((int)$doc['id']);
        VersionRepo::add((int)$doc['id'], $nextNo, $version['title'], $version['body_md'],
            'Restored from version ' . $version['version_no'], $this->userId());
        DocumentRepo::applyPatch((int)$doc['id'], [
            'body_md' => $version['body_md'],
            'title' => $version['title'],
            'word_count' => Markdown::wordCount($version['body_md']),
            'current_version_id' => $nextNo,
            'updated_by' => $this->userId(),
        ]);
        Audit::log('document.version_restore', 'documents', (int)$doc['id'], ['from' => (int)$version['version_no'], 'to' => $nextNo]);
        Session::flash('success', "Version {$version['version_no']} restored as a new version {$nextNo}; history is preserved.");
        redirect_to('/app/documents/' . $doc['id']);
    }
}
