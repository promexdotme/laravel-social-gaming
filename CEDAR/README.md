# CEDAR Slot Engine

Cedarcules is the reference slot shipped with Gaming Suite. Its math and settlement run on the operator’s server. The browser assets are delivered through the separate games folder.

## Follow a spin

1. Inspect the [Cedarcules math definition](../casino/resources/cedar/math/Cedarcules.json) alongside the [PHP outcome engine](../casino/resources/cedar/outcome.php) to see how the configured rules produce a result.
2. Read the [slot service](../casino/app/Services/CedarSlotService.php) and the [settlement service](../casino/app/Services/PromexCedarSettlementService.php) to follow a request through wallet settlement, seed reveal and replay.
3. In a source checkout with dependencies installed, run `php casino/tests/Cedar/local-engine-regression.php` from the repository root. It verifies repeat settlement requests and seed reveals.

## Ideas and contributions

To propose a slot or report a payout discrepancy, open a GitHub issue with the game rules, an example grid and the expected payout. For a replay issue, use a completed test round. Keep live player records and unrevealed seeds private.

Build and test your own noncommercial slot using Cedarcules as the reference. To contribute a slot or related engine change, open a pull request in this repository with the game rules, a reproducible test grid, the expected payout and the origin of any assets.

Keep the original notices and credit **CEDAR Slot Engine by PROMEX DOT ME INC.** in your slot documentation or credits. Any direct or indirect use for profit requires a separate paid written agreement. A games-folder purchase gives the purchasing email one month of Drive downloads. [License, sections 2A–4](../LICENSE)
