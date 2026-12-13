<?php

namespace App\Enums;

enum SavingsEntryType: string
{
    case Allocation = 'allocation';
    case Release = 'release';
}