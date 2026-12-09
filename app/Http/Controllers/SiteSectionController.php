<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

final class SiteSectionController extends Controller
{
    public function credits(string $locale): View
    {
        $creditsPath = public_path('assets/img/credits.json');
        /** @var list<array<string, mixed>> $credits */
        $credits = [];

        if (is_file($creditsPath)) {
            $decoded = json_decode((string) file_get_contents($creditsPath), true);
            $photos = is_array($decoded) ? ($decoded['photos'] ?? []) : [];

            if (is_array($photos)) {
                foreach ($photos as $entry) {
                    if (is_array($entry)) {
                        /** @var array<string, mixed> $entry */
                        $credits[] = $entry;
                    }
                }
            }
        }

        return view('pages.photo-credits', [
            'credits' => $credits,
        ]);
    }
}
