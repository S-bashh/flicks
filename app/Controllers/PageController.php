<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Request, View};
use App\Services\{FormGuard, PublicFormService};

final class PageController
{
    private const PAGES = [
        'about' => ['About FLICKS', 'What FLICKS is, how it works, and where its information comes from.'],
    ];

    public function show(Request $r, string $slug = ''): void
    {
        $slug = trim($r->path(), '/');
        if (!isset(self::PAGES[$slug])) { View::notFound(); return; }
        [$title, $desc] = self::PAGES[$slug];
        View::render('pages/static/' . $slug, ['title' => $title . ' | FLICKS', 'description' => $desc, 'canonical' => site_url($slug), 'heading' => $title]);
    }

    public function contact(Request $r): void
    {
        FormGuard::issue('contact');
        View::render('pages/static/contact', ['title' => 'Contact | FLICKS', 'description' => 'Get in touch with the FLICKS team.', 'canonical' => site_url('contact'), 'errors' => [], 'old' => []]);
    }

    public function sendContact(Request $r): void
    {
        $errors = (new PublicFormService())->submitContact($_POST);
        if ($errors) {
            http_response_code(422);
            View::render('pages/static/contact', ['title' => 'Contact | FLICKS', 'robots' => 'noindex', 'errors' => $errors, 'old' => $_POST]);
            return;
        }
        flash('success', 'Thank you. Your message has been sent.');
        redirect('contact');
    }
}
