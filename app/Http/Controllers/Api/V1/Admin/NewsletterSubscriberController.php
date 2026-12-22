<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NewsletterSubscriberController extends Controller
{
    public function export(): StreamedResponse
    {
        $rows = NewsletterSubscriber::orderByDesc('subscribed_at')
            ->get(['email', 'is_active', 'subscribed_at']);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['email', 'status', 'subscribed_at']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->email,
                    $r->is_active ? 'subscribed' : 'unsubscribed',
                    optional($r->subscribed_at)->toDateTimeString(),
                ]);
            }
            fclose($out);
        }, 'newsletter-subscribers-' . date('Y-m-d') . '.csv', ['Content-Type' => 'text/csv']);
    }
}
