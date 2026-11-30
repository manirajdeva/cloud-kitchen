<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;

/** Static information pages whose body text is edited in Admin → Settings → Policies. */
final class PageController extends Controller
{
    private const PAGES = [
        'about'    => ['about_content', 'About Us'],
        'privacy'  => ['policy_privacy', 'Privacy Policy'],
        'terms'    => ['policy_terms', 'Terms & Conditions'],
        'refund'   => ['policy_refund', 'Cancellation & Refund Policy'],
        'delivery' => ['policy_delivery', 'Delivery Policy'],
    ];

    public function about(Request $r): void    { $this->show('about'); }
    public function privacy(Request $r): void  { $this->show('privacy'); }
    public function terms(Request $r): void    { $this->show('terms'); }
    public function refund(Request $r): void   { $this->show('refund'); }
    public function delivery(Request $r): void { $this->show('delivery'); }

    private function show(string $page): void
    {
        [$settingKey, $title] = self::PAGES[$page];
        $this->view('pages/policy', [
            'pageTitle' => $title . ' | ' . setting('business_name'),
            'title'     => $title,
            'body'      => setting($settingKey),
        ]);
    }
}
