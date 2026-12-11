<?php

namespace App\Enums;

enum CycleType: string
{
    case CalendarMonthly = 'calendar_monthly';
    case Payday = 'payday';
    case Custom = 'custom';
}