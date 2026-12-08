# Secret Santa — Bitrix24 On-Prem module

Bitrix24 on-premise local module for a Secret Santa gift exchange, built in the
same format as [`bitrix.timeclock`](https://github.com/vadikonline1/bitrix.timeclock).

- module: [`bitrix.secretsanta/`](bitrix.secretsanta/README.md)
- package: `bitrix.secretsanta.zip`
- module ID: `bitrix.secretsanta`, namespace `Bitrix\Secretsanta`
- admin: **Servicii → Secret Santa** (Setări + Participanți)
- public: `/secretsanta/`

## What it does

- Public, authenticated page where users choose **Particip** or **Nu particip**
  during the configured registration period (default **01.12 – 31.12** of the
  current year).
- Users can change their vote until the registration end; after that only an
  administrator can correct votes.
- The day after registration ends, the module randomly splits participants into
  pairs and each pair exchanges gifts. The number of participants must be even.
- Portal notifications plus an email copy with the assigned person and event details.
- Event-day notification with the free-text date/time/location instructions.
- Admin has exactly two pages: **Setări** and **Participanți**, in a full-width modern dashboard with a 12-column form grid.
- Public page shows the assignment only to the authenticated participant.

See [`bitrix.secretsanta/README.md`](bitrix.secretsanta/README.md) for install,
configuration, structure and notification details.

## Install

Copy `bitrix.secretsanta` to `/local/modules/bitrix.secretsanta` and install it
from **Marketplace / Settings → Modules**. The installer creates the tables,
admin page, public page `/secretsanta/` and the current year's event with the
default 01.12 – 31.12 period.
