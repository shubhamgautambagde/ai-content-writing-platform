<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\BriefRepo;
use App\Models\DocumentRepo;
use App\Models\ProjectRepo;
use App\Services\Audit;
use App\Services\Http;
use App\Services\Session;
use App\Services\Validator;

class ProjectController extends Controller
{
    public function index(): void
    {
        $q = (string)($_GET['q'] ?? '');
        $page = max(1, (int)($_GET['page'] ?? 1));
        $result = ProjectRepo::list($this->wsId(), $q, $page, 10);
        $this->render('app/projects/index', [
            'pageTitle' => 'Projects', 'rows' => $result['rows'],
            'pager' => $this->paginate($result['total'], 10, $page), 'q' => $q,
        ], 'app');
    }

    public function createForm(): void
    {
        $this->render('app/projects/form', ['pageTitle' => 'New project', 'project' => null], 'app');
    }

    public function store(): void
    {
        $input = Http::input();
        $v = Validator::make($input, ['title' => 'required|max:180', 'audience' => 'max:120', 'tone' => 'max:60', 'format' => 'in:blog_post,landing_page,email,social_post,case_study,whitepaper', 'summary' => 'max:2000']);
        if ($v->fails()) {
            $this->failValidation($v, '/app/projects/new');
        }
        $safe = $v->valid();
        $wsId = $this->wsId();
        $slug = str_slug($safe['title']);
        $id = ProjectRepo::create([
            'workspace_id' => $wsId, 'owner_id' => $this->userId(), 'title' => $safe['title'], 'slug' => $slug,
            'audience' => $safe['audience'] ?? null, 'tone' => $safe['tone'] ?? null,
            'format' => $safe['format'] ?? null, 'summary' => $safe['summary'] ?? null,
        ]);
        Audit::log('project.create', 'content_project', $id, ['title' => $safe['title']]);
        Session::flash('success', 'Project created. Attach a brief to start generating.');
        redirect_to('/app/projects/' . $id);
    }

    public function show(array $params): void
    {
        $project = ProjectRepo::find($this->wsId(), (int)$params['id']);
        if (!$project) {
            Http::abort(404, 'Project not found.');
        }
        $briefs = BriefRepo::list($this->wsId(), '', 1, 50)['rows'];
        $documents = array_filter(
            DocumentRepo::list($this->wsId(), [], 1, 50)['rows'],
            fn($d) => (int)$d['project_id'] === (int)$project['id']
        );
        $this->render('app/projects/show', [
            'pageTitle' => $project['title'], 'project' => $project, 'briefs' => $briefs, 'documents' => $documents,
        ], 'app');
    }

    public function editForm(array $params): void
    {
        $project = ProjectRepo::find($this->wsId(), (int)$params['id']);
        if (!$project) {
            Http::abort(404, 'Project not found.');
        }
        $this->render('app/projects/form', ['pageTitle' => 'Edit project', 'project' => $project], 'app');
    }

    public function update(array $params): void
    {
        $project = ProjectRepo::find($this->wsId(), (int)$params['id']);
        if (!$project) {
            Http::abort(404, 'Project not found.');
        }
        $input = Http::input();
        $v = Validator::make($input, ['title' => 'required|max:180', 'audience' => 'max:120', 'tone' => 'max:60', 'format' => 'in:blog_post,landing_page,email,social_post,case_study,whitepaper', 'summary' => 'max:2000']);
        if ($v->fails()) {
            $this->failValidation($v, '/app/projects/' . $project['id'] . '/edit');
        }
        ProjectRepo::update((int)$project['id'], $v->valid());
        Audit::log('project.update', 'content_project', (int)$project['id']);
        Session::flash('success', 'Project updated.');
        redirect_to('/app/projects/' . $project['id']);
    }

    public function archive(array $params): void
    {
        $project = ProjectRepo::find($this->wsId(), (int)$params['id']);
        if (!$project) {
            Http::abort(404, 'Project not found.');
        }
        ProjectRepo::archive((int)$project['id']);
        Audit::log('project.archive', 'content_project', (int)$project['id']);
        Session::flash('success', 'Project archived.');
        redirect_to('/app/projects');
    }
}
