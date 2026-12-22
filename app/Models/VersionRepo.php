<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Db;

class VersionRepo
{
    public static function nextNo(int $documentId): int
    {
        return (int)Db::value('SELECT COALESCE(MAX(version_no),0)+1 FROM document_versions WHERE document_id = :d',
            [':d' => $documentId]);
    }

    public static function add(int $documentId, int $versionNo, string $title, string $body, ?string $note, int $userId): int
    {
        return Db::insert('document_versions', [
            'document_id' => $documentId,
            'version_no'  => $versionNo,
            'title'        => $title,
            'body_md'      => $body,
            'change_note'  => $note,
            'created_by'   => $userId,
            'created_at'   => now_utc(),
        ]);
    }

    public static function list(int $documentId): array
    {
        return Db::all('SELECT v.*, u.full_name AS author_name FROM document_versions v
                        LEFT JOIN users u ON u.id = v.created_by
                        WHERE v.document_id = :d ORDER BY v.version_no DESC', [':d' => $documentId]);
    }

    public static function find(int $documentId, int $versionNo): ?array
    {
        return Db::one('SELECT * FROM document_versions WHERE document_id = :d AND version_no = :v LIMIT 1',
            [':d' => $documentId, ':v' => $versionNo]);
    }
}
