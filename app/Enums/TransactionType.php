<?php

namespace App\Enums;

enum TransactionType: string
{
    case Income = 'income';
    case Expense = 'expense';
    case Transfer = 'transfer';
    case Adjustment = 'adjustment';
    case OpeningBalance = 'opening_balance';
    case LoanDisbursement = 'loan_disbursement';
    case LoanRepayment = 'loan_repayment';
    case Borrowing = 'borrowing';
    case BorrowingRepayment = 'borrowing_repayment';
}