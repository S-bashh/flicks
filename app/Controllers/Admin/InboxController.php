<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Core\{Auth, Request, View};
use App\Repositories\InboxRepository;
use App\Services\{ActivityLog, Mailer};

final class InboxController
{
    private InboxRepository $repo;

    public function __construct()
    {
        $this->repo = new InboxRepository();
    }

    public function index(Request $r): void
    {
        $tab = ($r->query()['tab'] ?? 'removal') === 'messages' ? 'messages' : 'removal';
        $status = (string) ($r->query()['status'] ?? '');
        $page = ctype_digit((string) ($r->query()['page'] ?? '')) ? (int) $r->query()['page'] : 1;
        $result = $tab === 'removal' ? $this->repo->removals($status, $page) : $this->repo->messages($status, $page);
        View::render('admin/inbox/index', [
            'title' => 'Inbox | FLICKS Admin', 'robots' => 'noindex,nofollow', 'nav' => 'inbox', 'tab' => $tab, 'status' => $status,
            'result' => $result, 'counts' => $this->repo->counts(), 'query' => array_filter(['tab' => $tab, 'status' => $status]), 'route' => 'admin/inbox',
        ], 'layouts/admin');
    }

    public function removal(Request $r, string $id): void
    {
        $req = ctype_digit($id) ? $this->repo->removal((int) $id) : null;
        if (!$req) { View::notFound(); return; }
        View::render('admin/inbox/removal', ['title' => $req['reference'] . ' | FLICKS Admin', 'robots' => 'noindex,nofollow', 'nav' => 'inbox', 'req' => $req, 'title_link' => $this->repo->titleForUrl($req['target_url'])], 'layouts/admin');
    }

    public function updateRemoval(Request $r, string $id): void
    {
        $req = ctype_digit($id) ? $this->repo->removal((int) $id) : null;
        if (!$req) { View::notFound(); return; }
        $status = (string) $r->input('status', '');
        $notes = str_cut(trim((string) $r->input('notes', '')), 3000);
        if (!in_array($status, ['open', 'reviewing', 'resolved', 'rejected'], true)) {
            flash('error', 'Choose a valid status.');
            redirect('admin/inbox/removal/' . $req['id']);
        }
        $this->repo->updateRemoval((int) $req['id'], $status, $notes !== '' ? $notes : null, (int) Auth::id());
        ActivityLog::log(Auth::id(), 'removal.updated', 'removal_request', (int) $req['id'], ['reference' => $req['reference'], 'from' => $req['status'], 'to' => $status]);
        if ($status !== $req['status'] && in_array($status, ['resolved', 'rejected'], true)) {
            (new Mailer())->send($req['requester_email'], "Update on your FLICKS request {$req['reference']}", "Your content removal request {$req['reference']} is now marked: $status.\n" . ($notes !== '' ? "\n$notes\n" : '') . "\nQuote the reference if you reply to this message.\n");
        }
        flash('success', 'Request updated.');
        redirect('admin/inbox/removal/' . $req['id']);
    }

    public function messageStatus(Request $r, string $id): void
    {
        $s = (string) $r->input('status', '');
        if (ctype_digit($id) && $this->repo->messageExists((int) $id) && in_array($s, ['new', 'read', 'archived'], true)) {
            $this->repo->setMessageStatus((int) $id, $s);
            flash('success', 'Message marked ' . $s . '.');
        }
        redirect('admin/inbox?tab=messages');
    }

    public function deleteMessage(Request $r, string $id): void
    {
        if (ctype_digit($id) && $this->repo->messageExists((int) $id)) {
            $this->repo->deleteMessage((int) $id);
            ActivityLog::log(Auth::id(), 'message.deleted', 'contact_message', (int) $id);
            flash('success', 'Message deleted.');
        }
        redirect('admin/inbox?tab=messages');
    }
}
