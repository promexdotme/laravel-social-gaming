# PROMEX Gaming Suite

> This page previews the **2.5 prepack** shown on the demo. The current published source baseline is **2.0.0**.

## Build your own slots with CEDAR

**Build, test, share and contribute noncommercial slots for free.** Keep the notices and credit **CEDAR Slot Engine by PROMEX DOT ME INC.** in your slot documentation or credits. Any direct or indirect use for profit requires a separate paid agreement.

**Cedarcules is the working slot example.** Start with its PHP engine and math definition, then define your own symbols, reels and payouts. The source includes tests for settlement and replay so you can check a game's results as you build. Start with `CEDAR/README.md` in the 2.5 prepack.

## Get the game packs

**Express USDT gives you one month of Google Drive access to the Gaming Suite games folder.** Pay in USDT and provide a Gmail address to accept the share. Download the packs during your access month. Installed packs can keep running locally under their applicable terms.

[Buy one month of Drive access with USDT](https://0xgate.org/pay/3182) · [PROMEX product page](https://promex.me/platforms/promex-gaming-suite/)

| Access | What it includes |
| --- | --- |
| Free core download | Gaming Suite, the CEDAR engine and Cedarcules math for personal, noncommercial use under the license included with the 2.5 prepack. |
| Paid games-folder access | One month of Google Drive downloads for the purchasing email. Installed game packs continue to run locally. |
| Paid commercial use | A separate written agreement with PROMEX for any use for profit, including commercial use of a slot you create. |

**2.5.0 · Laravel 13 · PHP 8.5+**

[Live demo](https://casinoduliban.com/) · [Product and licensing](https://promex.me/platforms/promex-gaming-suite/) · [GitHub releases](https://github.com/promexdotme/laravel-social-gaming/releases) · [License for the published source](LICENSE)

## Make it your own

Customize your platform name, tagline and logo for your own operation. Give players
a responsive, dark-themed lobby and manage the experience through Liteback.
Player and operator Help pages support English, French, Spanish, Russian, Turkish,
Arabic and Hebrew; this does not imply every interface string is translated.

## One operator console, many experiences

- **Players and virtual balances:** user administration, balance controls,
  transaction visibility and operator tools.
- **Slots and arcade games:** host game packs on your server, build original slots
  with Cedarcules as your reference, and run CEDAR arcade titles such as Crash,
  Plinko, Mines and Dice.
- **Sportsbook:** sports/event management, odds configuration, betslips and
  settlement workflows. Live feeds require a configured provider/service.
- **Prediction markets:** event-based virtual predictions and market management.
- **Jackpot Zone:** lotto games, ticket purchases, scheduled draws and results.
- **Crypto and stock simulations:** virtual positions with market-data-backed
  experiences—not brokerage or exchange accounts.
- **VIP and referrals:** player progression, bonus/rakeback controls and referral
  features for community engagement.
- **Payments and top-ups:** configurable Stripe, PayPal and BTCPay integrations,
  plus manual-deposit review. Provider accounts, approvals and fees are separate.
- **Delivery settings:** connect your own transactional email through Brevo,
  Resend, Postmark or a compatible custom API. Configure WhatsApp OTP with your Meta account or custom delivery endpoint.

## Core and game downloads

The core includes the operator console, PHP game handlers, CEDAR outcome engines,
and payout tables. Operators run the engines and settle rounds on their own server.
The separate games download supplies browser assets. Install it using the folder
layout supplied with the pack. Existing legacy titles use `games/<GameName>/`.
Purchasing one month of Drive access gives the purchasing email access to game
downloads. An installed copy runs independently of that access period.

## Source terms

Keep the PROMEX DOT ME INC. attribution. Personal, noncommercial use and visual
UI changes are free. Obtain a separate paid written license before modifying
core code beyond the UI, except for the noncommercial CEDAR slot work permitted
in section 2A. Any direct or indirect use for profit requires a paid agreement.
Third-party notices and earlier license grants remain in effect. See the terms supplied with 2.5.

## Installation and updates

Use PHP 8.5 or later with MySQL or MariaDB. Configure any external data or message
providers with your own credentials. Back up the site's database, files, and
configuration before applying a new release. [Installation guide](INSTALL.md)
