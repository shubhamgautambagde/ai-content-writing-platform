<?php
declare(strict_types=1);

namespace App\Controllers;

class PageController extends Controller
{
    public function privacy(): void
    {
        $this->render('public/legal', [
            'pageTitle' => 'Privacy Policy',
            'docType'   => 'privacy',
            'intro'     => 'This page is a placeholder draft for the site owner to review with counsel before launch. It is not a completed legal policy.',
        ]);
    }

    public function terms(): void
    {
        $this->render('public/legal', [
            'pageTitle' => 'Terms of Service',
            'docType'   => 'terms',
            'intro'     => 'This page is a placeholder draft for the site owner to review with counsel before launch. It is not binding terms.',
        ]);
    }
}
