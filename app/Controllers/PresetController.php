<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\PresetRepo;
use App\Services\Audit;
use App\Services\Http;
use App\Services\Session;
use App\Services\Validator;

class PresetController extends Controller
{
    public function index(): void
    {
        $this->render('app/presets/index', [
            'pageTitle' => 'Prompt presets', 'presets' => PresetRepo::list($this->wsId()),
        ], 'app');
    }

    public function createForm(): void
    {
        $this->render('app/presets/form', ['pageTitle' => 'New preset', 'preset' => null], 'app');
    }

    public function store(): void
    {
        $input = Http::input();
        $v = Validator::make($input, [
            'name' => 'required|max:120', 'category' => 'in:outline,draft,rewrite,social',
            'description' => 'max:500', 'prompt_template' => 'required|max:6000',
        ]);
        if ($v->fails()) {
            $this->failValidation($v, '/app/presets/new');
        }
        $safe = $v->valid();
        $id = PresetRepo::create([
            'workspace_id' => $this->wsId(), 'created_by' => $this->userId(),
            'name' => $safe['name'], 'description' => $safe['description'] ?? null,
            'category' => $safe['category'] ?? 'outline', 'prompt_template' => $safe['prompt_template'],
        ]);
        Audit::log('preset.create', 'prompt_presets', $id);
        Session::flash('success', 'Preset saved.');
        redirect_to('/app/presets');
    }

    public function editForm(array $params): void
    {
        $preset = PresetRepo::find((int)$params['id']);
        if (!$preset || $preset['workspace_id'] !== $this->wsId()) {
            Http::abort(404, 'Preset not found or not editable.');
        }
        $this->render('app/presets/form', ['pageTitle' => 'Edit preset', 'preset' => $preset], 'app');
    }

    public function update(array $params): void
    {
        $preset = PresetRepo::find((int)$params['id']);
        if (!$preset || $preset['workspace_id'] !== $this->wsId()) {
            Http::abort(404, 'Preset not found or not editable.');
        }
        $input = Http::input();
        $v = Validator::make($input, [
            'name' => 'required|max:120', 'category' => 'in:outline,draft,rewrite,social',
            'description' => 'max:500', 'prompt_template' => 'required|max:6000',
        ]);
        if ($v->fails()) {
            $this->failValidation($v, '/app/presets/' . $preset['id'] . '/edit');
        }
        PresetRepo::update((int)$preset['id'], $v->valid());
        Audit::log('preset.update', 'prompt_presets', (int)$preset['id']);
        Session::flash('success', 'Preset updated.');
        redirect_to('/app/presets');
    }

    public function destroy(array $params): void
    {
        $preset = PresetRepo::find((int)$params['id']);
        if (!$preset || $preset['workspace_id'] !== $this->wsId()) {
            Http::abort(404, 'Preset not found or not deletable.');
        }
        PresetRepo::delete((int)$preset['id']);
        Audit::log('preset.delete', 'prompt_presets', (int)$preset['id']);
        Session::flash('success', 'Workspace preset deleted. System presets remain read-only.');
        redirect_to('/app/presets');
    }
}
