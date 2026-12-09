<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Services\SiteSettingsService;
use Illuminate\Contracts\View\View;

final class ContactsController extends Controller
{
    public function __construct(
        private readonly SiteSettingsService $siteSettings,
    ) {}

    public function __invoke(string $locale): View
    {
        $currentLocale = Locale::fromString($locale);
        $settings = $this->siteSettings->get();

        return view('pages.contacts', [
            'phone' => $this->siteSettings->phone(),
            'email' => $this->siteSettings->email(),
            'whatsappUrl' => $this->siteSettings->whatsappUrl(),
            'telegramUrl' => $this->siteSettings->telegramUrl(),
            'viberUrl' => $this->siteSettings->viberUrl(),
            'workingHours' => $this->siteSettings->workingHours($currentLocale),
            'legalName' => $this->siteSettings->legalName(),
            'legalRegistrationNumber' => $settings->legal_registration_number,
            'legalAddress' => $this->siteSettings->legalAddress($currentLocale),
            'legalNotice' => $this->siteSettings->legalNotice($currentLocale),
            'socialLinks' => $this->siteSettings->socialLinks(),
        ]);
    }
}
