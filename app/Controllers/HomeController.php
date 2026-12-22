<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\ContactRepo;
use App\Models\PlanRepo;
use App\Services\Config;
use App\Services\Db;
use App\Services\Http;
use App\Services\MailService;
use App\Services\Session;
use App\Services\Validator;

class HomeController extends Controller
{
    public function index(): void
    {
        $this->render('public/home', [
            'pageTitle' => (string)Config::get('app.name', 'Content Platform'),
            'plans'     => PlanRepo::active(),
        ]);
    }

    public function features(): void
    {
        $this->render('public/features', ['pageTitle' => 'Features']);
    }

    public function pricing(): void
    {
        $this->render('public/pricing', ['pageTitle' => 'Pricing', 'plans' => PlanRepo::active()]);
    }

    public function faq(): void
    {
        $faq = [
            ['q' => 'What are credits?', 'a' => 'Credits are consumed when a generation job succeeds: an outline costs 1, a draft costs 2. Failed jobs charge nothing. Balances and usage are visible on the Billing page.'],
            ['q' => 'Can I use the platform without an AI provider key?', 'a' => 'Yes. The local template assistant produces structured outlines and drafts from your brief; it is clearly labeled as non-AI content that you rewrite before review. Add a provider key in Settings → Provider when ready.'],
            ['q' => 'Who can approve content before publishing?', 'a' => 'Editors and workspace admins. A document must be approved while in review; publishing directly from draft or review is rejected by the system.'],
            ['q' => 'Are my drafts private?', 'a' => 'Yes. Every record is scoped to its workspace; members see only their own workspace, and external pages such as dashboards are marked non-indexable.'],
            ['q' => 'How are plans billed?', 'a' => 'Plans define monthly credit allowances and are enforced server-side. Live payment capture ships behind a configured, verified gateway; until then plan changes are recorded manually by an administrator.'],
        ];
        $this->render('public/faq', ['pageTitle' => 'FAQ', 'faq' => $faq]);
    }

    public function contactForm(): void
    {
        $this->render('public/contact', ['pageTitle' => 'Contact']);
    }

    public function contactSubmit(): void
    {
        $input = Http::input();
        $v = Validator::make($input, [
            'name'    => 'required|max:120',
            'email'   => 'required|email|max:190',
            'subject' => 'required|max:180',
            'body'    => 'required|max:4000',
        ]);
        if ($v->fails()) {
            $this->failValidation($v, '/contact');
        }
        $since = date('Y-m-d H:i:s', time() - 3600);
        $sent = (int)Db::value('SELECT COUNT(*) FROM contact_messages WHERE ip_address = :ip AND created_at >= :s',
            [':ip' => Http::ip(), ':s' => $since]);
        if ($sent >= 5) {
            Session::flash('error', 'Too many messages from this network in the last hour. Please try later.');
            redirect_to('/contact');
        }
        $safe = $v->valid();
        ContactRepo::create([
            'name' => $safe['name'], 'email' => $safe['email'], 'subject' => $safe['subject'],
            'body' => $safe['body'], 'ip_address' => Http::ip(),
        ]);
        $to = (string)Config::get('app.support_email', 'support@example.com');
        MailService::send($to, 'Contact: ' . $safe['subject'],
            "From: {$safe['name']} <{$safe['email']}>\n\n" . $safe['body']);
        Session::flash('success', 'Thanks — your message has been received. We reply within two business days.');
        redirect_to('/contact');
    }
}
