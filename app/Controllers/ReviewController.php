<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\DocumentRepo;
use App\Models\NotificationRepo;
use App\Models\ReviewRepo;
use App\Services\Audit;
use App\Services\DocumentStateService;
use App\Services\Http;
use App\Services\Session;

class ReviewController extends Controller
{
    public function pending(): void
    {
        $this->render('app/reviews/index', [
            'pageTitle' => 'Reviews to approve', 'rows' => ReviewRepo::pending($this->wsId()),
        ], 'app');
    }

    public function requestChanges(array $params): void
    {
        $doc = DocumentRepo::find($this->wsId(), (int)$params['id']);
        if (!$doc) {
            Http::abort(404, 'Document not found.');
        }
        $comment = trim((string)(Http::input()['comment'] ?? ''));
        try {
            $patch = DocumentStateService::transition($doc, 'request_changes', $this->userId());
        } catch (\InvalidArgumentException $e) {
            Session::flash('error', 'Changes can only be requested on a document in review.');
            redirect_to('/app/documents/' . $doc['id']);
        }
        ReviewRepo::add($this->wsId(), (int)$doc['id'], $this->userId(), 'changes_requested', $comment);
        DocumentRepo::applyPatch((int)$doc['id'], $patch);
        Audit::log('review.request_changes', 'documents', (int)$doc['id']);
        NotificationRepo::create((int)$doc['created_by'], 'review_requested', 'Revision requested',
            $comment ?: 'A reviewer requested changes before approval.', '/app/documents/' . $doc['id']);
        Session::flash('success', 'Changes requested; the document returned to draft.');
        redirect_to('/app/documents/' . $doc['id']);
    }

    public function approve(array $params): void
    {
        $doc = DocumentRepo::find($this->wsId(), (int)$params['id']);
        if (!$doc) {
            Http::abort(404, 'Document not found.');
        }
        $comment = trim((string)(Http::input()['comment'] ?? ''));
        try {
            $patch = DocumentStateService::transition($doc, 'approve', $this->userId());
        } catch (\InvalidArgumentException $e) {
            Session::flash('error', 'Only a document in review can be approved.');
            redirect_to('/app/documents/' . $doc['id']);
        }
        ReviewRepo::add($this->wsId(), (int)$doc['id'], $this->userId(), 'approved', $comment ?: 'Approved. Ready to publish.');
        DocumentRepo::applyPatch((int)$doc['id'], $patch);
        Audit::log('review.approve', 'documents', (int)$doc['id']);
        NotificationRepo::create((int)$doc['created_by'], 'doc_approved', 'Document approved',
            '"' . $doc['title'] . '" is approved and can be published.', '/app/documents/' . $doc['id']);
        Session::flash('success', 'Approved. It can now be published by an authorized user.');
        redirect_to('/app/documents/' . $doc['id']);
    }
}
