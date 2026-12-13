<?php

namespace App\Domain\Finance\Savings\Exceptions;

/** Nominal melebihi saldo bebas (saat alokasi) atau melebihi dana terlindungi (saat rilis). */
class InsufficientFundException extends InvalidSavingsOperationException {}