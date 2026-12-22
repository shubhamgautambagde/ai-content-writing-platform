<?php
declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;

/**
 * Document editorial state machine. All transitions are validated here; controllers
 * must not write status fields directly. Approval is mandatory before publish.
 */
class DocumentStateService
{
    public const STATUSES = [
        'draft', 'in_review', 'changes_requested', 'approved', 'published', 'archived',
    ];

    public const TRANSITIONS = [
        'submit'          => ['draft' => 'in_review', 'changes_requested' => 'in_review'],
        'request_changes' => ['in_review' => 'changes_requested'],
        'approve'         => ['in_review' => 'approved'],
        'publish'         => ['approved' => 'published'],
        'archive'         => ['draft' => 'archived', 'changes_requested' => 'archived', 'in_review' => 'archived', 'approved' => 'archived', 'published' => 'archived'],
    ];

    public static function can(string $action, string $from): bool
    {
        return isset(self::TRANSITIONS[$action][$from]);
    }

    /**
     * @return array field patches to persist (status, timestamps, approver...)
     * @throws InvalidArgumentException code invalid_transition
     */
    public static function transition(array $document, string $action, int $userId, ?string $comment = null): array
    {
        $from = (string)$document['status'];
        if (!self::can($action, $from)) {
            throw new InvalidArgumentException("invalid_transition: {$action} not allowed from {$from}", 422);
        }
        $to = self::TRANSITIONS[$action][$from];
        $patch = ['status' => $to, 'updated_at' => now_utc()];

        switch ($action) {
            case 'submit':
                $patch['submitted_at'] = now_utc();
                break;
            case 'approve':
                $patch['approved_at'] = now_utc();
                $patch['approved_by'] = $userId;
                break;
            case 'publish':
                if ($from !== 'approved') {
                    throw new InvalidArgumentException('invalid_transition: publish requires an approved document', 422);
                }
                $patch['published_at'] = now_utc();
                $patch['published_by'] = $userId;
                break;
        }
        return $patch;
    }
}
