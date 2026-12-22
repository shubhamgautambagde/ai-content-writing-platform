<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Db;

class ReviewRepo
{
    public static function add(int $wsId, int $documentId, int $reviewerId, string $decision, ?string $comment): int
    {
        return Db::insert('editorial_reviews', [
            'workspace_id' => $wsId,
            'document_id'  => $documentId,
            'reviewer_id'  => $reviewerId,
            'decision'     => $decision,
            'comment'      => $comment,
            'created_at'   => now_utc(),
        ]);
    }

    public static function forDocument(int $documentId): array
    {
        return Db::all('SELECT r.*, u.full_name AS reviewer_name FROM editorial_reviews r
                        LEFT JOIN users u ON u.id = r.reviewer_id
                        WHERE r.document_id = :d ORDER BY r.created_at DESC', [':d' => $documentId]);
    }

    public static function pending(int $wsId): array
    {
        return Db::all("SELECT d.id, d.title, d.status, d.updated_at, u.full_name AS author_name,
                        (SELECT COUNT(*) FROM editorial_reviews r WHERE r.document_id = d.id) AS review_count
                        FROM documents d LEFT JOIN users u ON u.id = d.created_by
                        WHERE d.workspace_id = :w AND d.status = 'in_review'
                        ORDER BY d.updated_at ASC", [':w' => $wsId]);
    }
}
