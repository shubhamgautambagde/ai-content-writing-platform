<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\JobRepo;
use App\Services\Config;
use App\Services\Db;

class SystemController extends Controller
{
    public function index(): void
    {
        $requiredExts = ['pdo_mysql', 'curl', 'openssl', 'mbstring', 'json', 'fileinfo', 'gd'];
        $extensions = [];
        foreach ($requiredExts as $ext) {
            $extensions[$ext] = extension_loaded($ext);
        }
        $storageWritable = is_dir(APP_ROOT . '/storage/logs') && is_writable(APP_ROOT . '/storage/logs');
        $providerConnected = (int)Db::value(
            "SELECT COUNT(*) FROM settings WHERE scope = 'workspace' AND `key` = 'provider_base_url' AND value IS NOT NULL AND value <> ''"
        );
        $this->render('admin/system', [
            'pageTitle' => 'System status',
            'phpVersion' => PHP_VERSION,
            'debug' => (bool)Config::get('app.debug', false),
            'extensions' => $extensions,
            'storageWritable' => $storageWritable,
            'providerConnected' => $providerConnected,
            'jobCounts' => JobRepo::statusCounts(),
            'serverApi' => PHP_SAPI,
        ], 'admin');
    }
}
