<?php

namespace App\Domain\Finance\Accounts\Exceptions;

/** Saldo berubah antara saat user melihatnya dan saat penyesuaian disimpan. */
class StaleBalanceException extends InvalidAdjustmentException {}