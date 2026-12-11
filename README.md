# Personal Finance Manager

A personal finance management application to track, organize, and manage money across multiple accounts in one place.

> **Status: Ongoing Development** 🚧

## Overview

Personal Finance Manager is a web-based application designed to help users manage their personal finances, monitor account balances, track transactions, and organize financial goals.

The application supports multiple financial accounts, flexible financial periods, budgeting, savings allocation, and loan management.

## Features

- **Dashboard** — Overview of total balance and financial condition.
- **Account Management** — Manage bank accounts, e-wallets, and cash.
- **Transaction Management** — Record income, expenses, transfers, and adjustments.
- **Financial Cycle** — Configure monthly, payday-based, or custom financial periods.
- **Budget Management** — Set budgets and monitor spending.
- **Savings Management** — Organize savings and protected funds.
- **Loan Management** — Track money lent, borrowed, and repayments.
- **Financial Reports** — Review income, expenses, and financial activities.

## Tech Stack

| Technology | Purpose |
|---|---|
| Laravel 13 | Backend |
| React 19 | Frontend |
| Inertia.js 3 | Backend–frontend integration |
| TypeScript | Type safety |
| PostgreSQL | Database |
| Tailwind CSS | Styling |
| shadcn/ui | UI components |

## Getting Started

### Prerequisites

- PHP 8.3+
- Composer
- Node.js (LTS)
- npm
- PostgreSQL
- Git

### Installation

**1. Clone the repository**

```bash
git clone <repository-url>
cd personal-finance-manager
```

**2. Install dependencies**

```bash
composer install
npm install
```

**3. Configure environment**

```bash
cp .env.example .env
php artisan key:generate
```

Configure your PostgreSQL credentials in `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=personal_finance_manager
DB_USERNAME=postgres
DB_PASSWORD=your_password
```

**4. Run migrations**

```bash
php artisan migrate
```

**5. Start development servers**

```bash
composer run dev
```

The application will be available at:

```text
http://localhost:8000
```

## Project Principles

- Financial accuracy and data integrity.
- Every transaction must be properly recorded.
- Transfers must not be counted as income or expenses.
- Financial periods must be flexible.
- User financial data must remain private.
- Responsive experience across desktop and mobile browsers.

## Roadmap

- [ ] Establish project foundation.
- [ ] Implement authentication.
- [ ] Build account management.
- [ ] Implement financial ledger.
- [ ] Build transaction management.
- [ ] Develop dashboard.
- [ ] Implement financial cycle management.
- [ ] Add budgeting and savings.
- [ ] Add loan management.
- [ ] Develop financial reports.
- [ ] Improve responsive UI.
- [ ] Prepare production deployment.

## Project Status

This project is being developed as a personal finance management solution, with an initial focus on individual use.

The architecture is designed to support future improvements and potential expansion.

---

**Personal Finance Manager**

*Every Rupiah Has a Place, a Purpose, and a Record.*