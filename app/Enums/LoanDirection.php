<?php

namespace App\Enums;

enum LoanDirection: string
{
    case Lending = 'lending';
    case Borrowing = 'borrowing';
}