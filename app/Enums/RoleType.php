<?php

namespace App\Enums;

enum RoleType: string
{
    // Vse pravice modulov podjetja (izračunane, ne shranjene); ni je mogoče urejati ali izbrisati
    case Owner = 'owner';

    // Ustvarjena iz predloge ob nastanku podjetja; pravice in ime se urejajo, izbrisati je ni mogoče
    case System = 'system';

    // Ustvari jo podjetje
    case Custom = 'custom';
}
