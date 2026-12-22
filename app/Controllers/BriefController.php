<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\BriefRepo;
use App\Models\ProjectRepo;
use App\Services\Audit;
use App\Services\Http;
use App\Services\Session;
use App\Services\Validator;

class BriefController extends Controller
{
    private const FORMATS = 'blog_post,landing_page,email,social_post,case_study,whitepaper';

    public function index(): void
    {
        $q = (string)($_GET['q'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $result = BriefRepo::list($this->wsId(), $q, $page, 10);
        $this->render('app/briefs/index', [
            'pageTitle' => 'Briefs', 'rows' => $result['rows'],
            'pager' => $this->paginate($result['total'], 10, $page), 'q' => $q,
        ], 'app');
    }

    public function createForm(): void
    {
        $this->render('app/briefs/form', [
            'pageTitle' => 'New brief', 'brief' => null,
            'projects' => ProjectRepo::list($this->wsId(), '', 1, 100)['rows'],
        ], 'app');
    }

    public function store(): void
    {
        $input = Http::input();
        $v = Validator::make($input, [
            'title' => 'required|max:180', 'audience' => 'max:120', 'tone' => 'max:60',
            'format' => 'in:' . self::FORMATS, 'key_points' => 'max:6000', 'sources_text' => 'max:6000',
            'call_to_action' => 'max:200', 'target_word_count' => 'int',
        ]);
        if ($v->fails()) {
            $this->failValidation($v, '/app/briefs/new');
        }
        $safe = $v->valid();
        $safe['workspace_id'] = $this->wsId();
        $safe['created_by'] = $this->userId();
        $safe['project_id'] = !empty($input['project_id']) ? (int)$input['project_id'] : null;
        $id = BriefRepo::create($safe);
        Audit::log('brief.create', 'briefs', $id, ['title' => $safe['title']]);
        Session::flash('success', 'Brief saved. Use “Generate outline” on the brief to start a job.');
        redirect_to('/app/briefs/' . $id . '/edit');
    }

    public function editForm(array $params): void
    {
        $brief = BriefRepo::find($this->wsId(), (int)$params['id']);
        if (!$brief) {
            Http::abort(404, 'Brief not found.');
        }
        $this->render('app/briefs/form', [
            'pageTitle' => 'Edit brief', 'brief' => $brief,
            'projects' => ProjectRepo::list($this->wsId(), '', 1, 100)['rows'],
        ], 'app');
    }

    public function update(array $params): void
    {
        $brief = BriefRepo::find($this->wsId(), (int)$params['id']);
        if (!$brief) {
            Http::abort(404, 'Brief not found.');
        }
        $input = Http::input();
        $v = Validator::make($input, [
            'title' => 'required|max:180', 'audience' => 'max:120', 'tone' => 'max:60',
            'format' => 'in:' . self::FORMATS, 'key_points' => 'max:6000', 'sources_text' => 'max:6000',
            'call_to_action' => 'max:200', 'target_word_count' => 'int', 'status' => 'in:draft,ready,archived',
        ]);
        if ($v->fails()) {
            $this->failValidation($v, '/app/briefs/' . $brief['id'] . '/edit');
        }
        BriefRepo::update((int)$brief['id'], $this->userId(), $v->valid());
        Audit::log('brief.update', 'briefs', (int)$brief['id']);
        Session::flash('success', 'Brief updated.');
        redirect_to('/app/briefs/' . $brief['id'] . '/edit');
    }

    public function softDelete(array $params): void
    {
        $brief = BriefRepo::find($this->wsId(), (int)$params['id']);
        if (!$brief) {
            Http::abort(404, 'Brief not found.');
        }
        BriefRepo::softDelete((int)$brief['id']);
        Audit::log('brief.delete', 'briefs', (int)$brief['id']);
        Session::flash('success', 'Brief archived (soft-deleted).');
        redirect_to('/app/briefs');
    }
}
