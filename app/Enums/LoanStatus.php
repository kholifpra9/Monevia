<?php

namespace App\Enums;

enum LoanStatus: string
{
    case Outstanding = 'outstanding';
    case PartiallyPaid = 'partially_paid';
    case FullyPaid = 'fully_paid';
    case Overdue = 'overdue';      // hanya dihitung saat dibaca, tidak pernah disimpan
    case Cancelled = 'cancelled';
}