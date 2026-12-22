<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Models\PlanRepo;
use App\Services\Audit;
use App\Services\Http;
use App\Services\Session;
use App\Services\Validator;

class PlanController extends Controller
{
    public function index(): void
    {
        $this->render('admin/plans', ['pageTitle' => 'Plans', 'rows' => PlanRepo::all()], 'admin');
    }

    public function store(): void
    {
        $input = Http::input();
        $v = Validator::make($input, [
            'slug' => 'required|max:60', 'name' => 'required|max:120',
            'monthly_credits' => 'int', 'price_amount' => 'max:20', 'currency_code' => 'max:3',
        ]);
        if ($v->fails()) {
            Session::flash('error', $v->firstError() ?? 'Invalid plan data.');
            redirect_to('/admin/plans');
        }
        $safe = $v->valid();
        PlanRepo::save([
            'slug' => $safe['slug'], 'name' => $safe['name'],
            'description' => $input['description'] ?? null,
            'monthly_credits' => (int)($safe['monthly_credits'] ?? 0),
            'price_amount' => (float)($safe['price_amount'] ?? 0),
            'currency_code' => $safe['currency_code'] ?: 'INR',
            'features_json' => !empty($input['features_json']) ? json_encode(array_filter(array_map('trim', explode("\n", (string)$input['features_json']))), JSON_UNESCAPED_UNICODE) : null,
            'is_active' => isset($input['is_active']) ? 1 : 0,
            'sort_order' => (int)($input['sort_order'] ?? 0),
        ]);
        Audit::log('admin.plan_create', 'plans', null, ['slug' => $safe['slug']]);
        Session::flash('success', 'Plan created.');
        redirect_to('/admin/plans');
    }

    public function update(array $params): void
    {
        $input = Http::input();
        PlanRepo::save([
            'name' => $input['name'] ?? null,
            'description' => $input['description'] ?? null,
            'monthly_credits' => (int)($input['monthly_credits'] ?? 0),
            'price_amount' => (float)($input['price_amount'] ?? 0),
            'currency_code' => $input['currency_code'] ?: 'INR',
            'is_active' => isset($input['is_active']) ? 1 : 0,
            'sort_order' => (int)($input['sort_order'] ?? 0),
        ], (int)$params['id']);
        Audit::log('admin.plan_update', 'plans', (int)$params['id']);
        Session::flash('success', 'Plan updated.');
        redirect_to('/admin/plans');
    }
}
