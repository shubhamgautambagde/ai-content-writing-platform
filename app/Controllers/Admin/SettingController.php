<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Services\Audit;
use App\Services\Db;
use App\Services\Http;
use App\Services\Session;
use App\Services\SettingService;

class SettingController extends Controller
{
    private const WHITELIST = ['site_name', 'tagline', 'support_email', 'brand_color', 'default_plan_slug', 'maintenance_mode'];

    public function index(): void
    {
        $rows = Db::all("SELECT * FROM settings WHERE scope = 'global' ORDER BY `key` ASC");
        $values = [];
        foreach ($rows as $row) {
            $values[$row['key']] = $row['value'];
        }
        $this->render('admin/settings', ['pageTitle' => 'Global settings', 'values' => $values], 'admin');
    }

    public function save(): void
    {
        $input = Http::input();
        foreach (self::WHITELIST as $key) {
            if (array_key_exists($key, $input)) {
                SettingService::set('global', null, $key, (string)$input[$key]);
            }
        }
        Audit::log('admin.settings_save', 'settings', null, ['keys' => self::WHITELIST]);
        Session::flash('success', 'Global settings saved.');
        redirect_to('/admin/settings');
    }
}
