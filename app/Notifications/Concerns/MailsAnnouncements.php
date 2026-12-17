<?php

namespace App\Notifications\Concerns;

use App\Models\User;
use Illuminate\Support\Facades\URL;

/**
 * Footer of the announcement emails. A follower gets a one-click "stop advance warnings" link; an extra
 * address from Admin → Mail has no account to stop, so it is told where the list is kept instead.
 */
trait MailsAnnouncements
{
    use MailsIssues;

    protected function stopUrl(object $notifiable): ?string
    {
        return $notifiable instanceof User
            ? URL::signedRoute('unsubscribe.advance-warnings', ['user' => $notifiable->id])
            : null;
    }

    protected function whyLine(string $language, ?string $stopUrl): string
    {
        if ($stopUrl === null) {
            return "You get this because this address is on the list for $language security announcements. "
                .'An administrator of '.config('app.name').' can take it off in Admin → Mail.';
        }

        return "You get this because you follow $language and advance warnings are on. [Stop advance warnings]($stopUrl) · [Email settings](".route('my.settings').')';
    }
}
