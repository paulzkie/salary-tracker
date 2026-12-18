# Sales & Salary Tracker

A personal web app for tracking daily earnings, viewing sales and commission summaries, and drafting AI-assisted replies that avoid banned words.

Built with **Laravel 12 (PHP 8.2)**, **React**, **MySQL**, and **Vite**, and installable as a **Progressive Web App**.

## Features

- **Dashboard:** weekly, monthly, and total sales, converted from USD to PHP with live exchange rates (open.er-api.com).
- **Commission reports:** monthly totals with net sales and commission calculated per month.
- **Salary records:** add, edit, and delete daily earnings, browse them by month, and save daily totals.
- **Banned words:** keep a personal list of words to avoid.
- **AI reply helper:** generates a reply to a conversation using OpenRouter (with OpenAI as a fallback) and flags any banned words in the result.
- **Accounts:** registration, login, and profile settings, with each user seeing only their own data.
- **PWA:** web app manifest and service worker, so it can be installed on a phone or desktop.

## Tech stack

| Part | Tech |
| --- | --- |
| Backend | Laravel 12, PHP 8.2, Eloquent, form request validation |
| Frontend | React, Vite, context-based auth state, feature-based folders |
| Database | MySQL (InnoDB, utf8mb4), migrations with foreign keys and indexes |
| Integrations | OpenRouter / OpenAI API, exchange-rate API |

## Project structure

```
app/Http/Controllers   Salary, banned words, dashboard, profile, auth
app/Services           AiReplyService (AI provider calls and banned-word checks)
app/Models             Salary, SalaryTotalDateDay, BannedWord, User
resources/js/features  React features: home, salary, bannedWords, profile
resources/js/services  API calls used by the React features
database/migrations    Database schema
```

## Getting started

Requirements: PHP 8.2+, Composer, Node.js 20+, and MySQL.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Set your database details in `.env`, then:

```bash
php artisan migrate
npm run dev        # or: npm run build
php artisan serve
```

### Optional settings

Add these to `.env` to turn on the AI reply helper:

```
OPENROUTER_API_KEY=
OPENROUTER_MODEL=openai/gpt-4o-mini
OPENAI_API_KEY=
```

Never commit your `.env` file. It is already in `.gitignore`.

## Author

Paul Ezekhiele F. Fradejas, [github.com/paulzkie](https://github.com/paulzkie)
