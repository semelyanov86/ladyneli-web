<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Filament\Navigation\NavigationGroup;
use Filament\Support\Contracts\HasLabel;

enum AdminNavigationGroup: string implements HasLabel
{
    case LeadsAndCrm = 'Заявки и CRM';
    case Content = 'Контент';
    case Catalog = 'Каталог';
    case CompanyAndSettings = 'Компания и настройки';

    public function getLabel(): string
    {
        return $this->value;
    }

    /**
     * @return list<NavigationGroup>
     */
    public static function panelGroups(): array
    {
        return [
            NavigationGroup::make(self::LeadsAndCrm->value),
            NavigationGroup::make(self::Content->value),
            NavigationGroup::make(self::Catalog->value),
            NavigationGroup::make(self::CompanyAndSettings->value),
        ];
    }
}
