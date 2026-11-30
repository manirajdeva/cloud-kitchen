<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Services\LoginThrottle;

final class NewsletterController extends Controller
{
    public function subscribe(Request $r): void
    {
        $email = mb_strtolower((string) $r->input('email', ''));
        $ip = $r->ip();

        // Honeypot: real users never fill this hidden field.
        if ((string) $r->input('website', '') !== '') {
            Session::flash('success', 'Thanks for subscribing!');
            Response::back('/');
        }

        if (LoginThrottle::tooManyAttempts('newsletter', $ip, $ip)) {
            Session::flash('error', 'Too many attempts. Please try again later.');
            Response::back('/');
        }
        LoginThrottle::record('newsletter', $ip, $ip, false);

        $v = Validator::make(['email' => $email], ['email' => 'required|email|max:190']);
        if ($v->fails()) {
            Session::flash('error', $v->errors()['email']);
            Response::back('/');
        }

        // Same message whether or not the address was already subscribed (no enumeration).
        Database::query(
            "INSERT INTO newsletter_subscribers (email, ip_address) VALUES (:e, :ip)
             ON DUPLICATE KEY UPDATE status = 'subscribed'",
            ['e' => $email, 'ip' => $ip]
        );
        Session::flash('success', 'Thanks for subscribing! We will email you about new catches and offers.');
        Response::back('/');
    }
}
