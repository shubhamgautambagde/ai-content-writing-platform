<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Db;

class ContactRepo
{
    public static function create(array $data): int
    {
        return Db::insert('contact_messages', [
            'name'    => $data['name'],
            'email'   => $data['email'],
            'subject' => $data['subject'],
            'body'    => $data['body'],
            'status'  => 'new',
            'ip_address' => $data['ip_address'],
            'created_at' => now_utc(),
        ]);
    }

    public static function recent(int $limit = 20): array
    {
        return Db::all('SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT ' . (int)$limit);
    }
}
