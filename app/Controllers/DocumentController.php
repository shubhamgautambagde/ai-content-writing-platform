<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\BrandVoiceRepo;
use App\Models\BriefRepo;
use App\Models\DocumentRepo;
use App\Models\NotificationRepo;
use App\Models\ProjectRepo;
use App\Models\ReviewRepo;
use App\Models\VersionRepo;
use App\Services\Audit;
use App\Services\DocumentStateService;
use App\Services\ExportService;
use App\Services\Http;
use App\Services\Markdown;
use App\Services\Session;
use App\Services\Validator;

class DocumentController extends Controller
{
    public function index(): void
    {
        $filters = [
            'status' => (string)($_GET['status'] ?? ''),
            'q'      => (string)($_GET['q'] ?? ''),
            'mine'   => isset($_GET['mine']) ? '1' : '',
            'user_id' => $this->userId(),
        ];
        $page = max(1, (int)($_GET['page'] ?? 1));
        $result = DocumentRepo::list($this->wsId(), $filters, $page, 10);
        $this->render('app/documents/index', [
            'pageTitle' => 'Documents', 'rows' => $result['rows'],
            'pager' => $this->paginate($result['total'], 10, $page), 'filters' => $filters,
        ], 'app');
    }

    public function createForm(): void
    {
        $this->render('app/documents/form', [
            'pageTitle' => 'New document',
            'briefs'    => BriefRepo::list($this->wsId(), '', 1, 100)['rows'],
            'voices'    => BrandVoiceRepo::list($this->wsId()),
            'projects'  => ProjectRepo::list($this->wsId(), '', 1, 100)['rows'],
            'prefill'   => ['brief_id' => (int)($_GET['brief_id'] ?? 0), 'voice_id' => (int)($_GET['voice_id'] ?? 0), 'outline' => (string)($_GET['outline'] ?? '')],
        ], 'app');
    }

    public function store(): void
    {
        $input = Http::input();
        $v = Validator::make($input, ['title' => 'required|max:180', 'brief_id' => 'int', 'brand_voice_id' => 'int', 'project_id' => 'int']);
        if ($v->fails()) {
            $this->failValidation($v, '/app/documents/new');
        }
        $safe = $v->valid();
        $brief = !empty($safe['brief_id']) ? BriefRepo::find($this->wsId(), (int)$safe['brief_id']) : null;
        if (!empty($safe['brief_id']) && !$brief) {
            Http::abort(404, 'Brief not found in this workspace.');
        }
        $body = (string)($input['body_md'] ?? '');
        $id = DocumentRepo::create([
            'workspace_id' => $this->wsId(),
            'project_id' => !empty($safe['project_id']) ? (int)$safe['project_id'] : null,
            'brief_id' => !empty($safe['brief_id']) ? (int)$safe['brief_id'] : null,
            'brand_voice_id' => !empty($safe['brand_voice_id']) ? (int)$safe['brand_voice_id'] : null,
            'created_by' => $this->userId(),
            'title' => $safe['title'],
            'slug' => str_slug($safe['title']),
            'body_md' => $body,
        ]);
        $versionId = VersionRepo::add($id, 1, $safe['title'], $body, 'Initial version', $this->userId());
        DocumentRepo::applyPatch($id, ['current_version_id' => $versionId, 'word_count' => Markdown::wordCount($body)]);
        Audit::log('document.create', 'documents', $id, ['title' => $safe['title']]);
        Session::flash('success', 'Document created. Revise the Markdown, then submit for review.');
        redirect_to('/app/documents/' . $id);
    }

    public function edit(array $params): void
    {
        $doc = DocumentRepo::find($this->wsId(), (int)$params['id']);
        if (!$doc) {
            Http::abort(404, 'Document not found.');
        }
        $this->render('app/documents/editor', [
            'pageTitle' => $doc['title'],
            'doc'       => $doc,
            'versions'  => VersionRepo::list((int)$doc['id']),
            'reviews'   => ReviewRepo::forDocument((int)$doc['id']),
            'voices'    => BrandVoiceRepo::list($this->wsId()),
            'briefs'    => BriefRepo::list($this->wsId(), '', 1, 100)['rows'],
            'pageScript' => 'editor.js',
        ], 'app');
    }

    public function submit(array $params): void
    {
        $doc = DocumentRepo::find($this->wsId(), (int)$params['id']);
        if (!$doc) {
            Http::abort(404, 'Document not found.');
        }
        try {
            $patch = DocumentStateService::transition($doc, 'submit', $this->userId());
        } catch (\InvalidArgumentException $e) {
            Session::flash('error', 'This document cannot be submitted from its current status.');
            redirect_to('/app/documents/' . $doc['id']);
        }
        DocumentRepo::applyPatch((int)$doc['id'], $patch);
        Audit::log('document.submit', 'documents', (int)$doc['id']);
        $this->notifyReviewers($doc, 'Ready for review', '"' . $doc['title'] . '" was submitted for editorial review.');
        Session::flash('success', 'Submitted for review. Editors can now approve or request changes.');
        redirect_to('/app/documents/' . $doc['id']);
    }

    public function publish(array $params): void
    {
        $doc = DocumentRepo::find($this->wsId(), (int)$params['id']);
        if (!$doc) {
            Http::abort(404, 'Document not found.');
        }
        try {
            $patch = DocumentStateService::transition($doc, 'publish', $this->userId());
        } catch (\InvalidArgumentException $e) {
            Session::flash('error', 'Only an approved document can be published. Approval is required first.');
            redirect_to('/app/documents/' . $doc['id']);
        }
        DocumentRepo::applyPatch((int)$doc['id'], $patch);
        Audit::log('document.publish', 'documents', (int)$doc['id']);
        Session::flash('success', 'Document published.');
        redirect_to('/app/documents/' . $doc['id']);
    }

    public function archive(array $params): void
    {
        $doc = DocumentRepo::find($this->wsId(), (int)$params['id']);
        if (!$doc) {
            Http::abort(404, 'Document not found.');
        }
        try {
            $patch = DocumentStateService::transition($doc, 'archive', $this->userId());
        } catch (\InvalidArgumentException $e) {
            Session::flash('error', 'This document cannot be archived now.');
            redirect_to('/app/documents/' . $doc['id']);
        }
        DocumentRepo::applyPatch((int)$doc['id'], $patch);
        Audit::log('document.archive', 'documents', (int)$doc['id']);
        Session::flash('success', 'Document archived.');
        redirect_to('/app/documents');
    }

    public function export(array $params): void
    {
        $doc = DocumentRepo::find($this->wsId(), (int)$params['id']);
        if (!$doc) {
            Http::abort(404, 'Document not found.');
        }
        $format = (string)($_GET['format'] ?? 'md');
        if (!in_array($format, ['md', 'html', 'txt'], true)) {
            Http::abort(422, 'Unsupported export format.');
        }
        $body = (string)$doc['body_md'];
        if ($format === 'md') {
            $content = ExportService::markdown($doc, $body);
        } elseif ($format === 'html') {
            $content = ExportService::html($doc, $body);
        } else {
            $content = ExportService::plainText($doc, $body);
        }
        foreach (ExportService::downloadHeaders(ExportService::filename($doc['title'], $format), $format) as $header) {
            header($header);
        }
        echo $content;
        Audit::log('document.export', 'documents', (int)$doc['id'], ['format' => $format]);
        exit;
    }

    private function notifyReviewers(array $doc, string $title, string $body): void
    {
        $members = \App\Models\WorkspaceRepo::members($this->wsId());
        foreach ($members as $m) {
            if (in_array($m['role_name'], ['editor', 'workspace_admin'], true)) {
                NotificationRepo::create((int)$m['user_id'], 'doc_review', $title, $body, '/app/reviews');
            }
        }
    }
}
