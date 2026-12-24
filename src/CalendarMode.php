<?php

declare(strict_types=1);

namespace GouveaTech\Calendar;

enum CalendarMode: string
{
    case Month = 'month';
    case Week = 'week';
    case Agenda = 'agenda';
}
