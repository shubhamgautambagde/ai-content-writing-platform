<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\BrandVoiceRepo;
use App\Services\Audit;
use App\Services\Http;
use App\Services\Session;
use App\Services\Validator;

class BrandVoiceController extends Controller
{
    public function index(): void
    {
        $this->render('app/brand-voices/index', [
            'pageTitle' => 'Brand voices', 'voices' => BrandVoiceRepo::list($this->wsId()),
        ], 'app');
    }

    public function createForm(): void
    {
        $this->render('app/brand-voices/form', ['pageTitle' => 'New brand voice', 'voice' => null], 'app');
    }

    public function store(): void
    {
        $input = Http::input();
        $v = Validator::make($input, [
            'name' => 'required|max:120', 'description' => 'max:1000', 'tone_rules' => 'max:3000',
            'do_say' => 'max:2000', 'dont_say' => 'max:2000', 'sample_text' => 'max:3000',
        ]);
        if ($v->fails()) {
            $this->failValidation($v, '/app/brand-voices/new');
        }
        $safe = $v->valid();
        $safe['workspace_id'] = $this->wsId();
        $safe['created_by'] = $this->userId();
        $safe['is_default'] = isset($input['is_default']) ? 1 : 0;
        $id = BrandVoiceRepo::create($safe);
        Audit::log('voice.create', 'brand_voices', $id, ['name' => $safe['name']]);
        Session::flash('success', 'Brand voice saved.');
        redirect_to('/app/brand-voices');
    }

    public function editForm(array $params): void
    {
        $voice = BrandVoiceRepo::find($this->wsId(), (int)$params['id']);
        if (!$voice) {
            Http::abort(404, 'Brand voice not found.');
        }
        $this->render('app/brand-voices/form', ['pageTitle' => 'Edit brand voice', 'voice' => $voice], 'app');
    }

    public function update(array $params): void
    {
        $voice = BrandVoiceRepo::find($this->wsId(), (int)$params['id']);
        if (!$voice) {
            Http::abort(404, 'Brand voice not found.');
        }
        $input = Http::input();
        $v = Validator::make($input, [
            'name' => 'required|max:120', 'description' => 'max:1000', 'tone_rules' => 'max:3000',
            'do_say' => 'max:2000', 'dont_say' => 'max:2000', 'sample_text' => 'max:3000',
        ]);
        if ($v->fails()) {
            $this->failValidation($v, '/app/brand-voices/' . $voice['id'] . '/edit');
        }
        $safe = $v->valid();
        $safe['is_default'] = isset($input['is_default']) ? 1 : 0;
        BrandVoiceRepo::update((int)$voice['id'], $safe);
        Audit::log('voice.update', 'brand_voices', (int)$voice['id']);
        Session::flash('success', 'Brand voice updated.');
        redirect_to('/app/brand-voices');
    }

    public function destroy(array $params): void
    {
        $voice = BrandVoiceRepo::find($this->wsId(), (int)$params['id']);
        if (!$voice) {
            Http::abort(404, 'Brand voice not found.');
        }
        BrandVoiceRepo::softDelete((int)$voice['id']);
        Audit::log('voice.delete', 'brand_voices', (int)$voice['id']);
        Session::flash('success', 'Brand voice removed from the active list.');
        redirect_to('/app/brand-voices');
    }
}
