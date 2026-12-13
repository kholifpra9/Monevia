<?php

namespace App\Domain\Finance\Transactions\Exceptions;

/** Turunan InsufficientBalanceException, jadi controller yang sudah ada otomatis memetakannya ke field nominal. */
class ProtectedFundsInUseException extends InsufficientBalanceException {}