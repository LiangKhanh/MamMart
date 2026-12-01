# T3-PH QA update - 2026-12-01

Status: PARTIAL HANDOFF FOR REVIEW; NOT READY FOR FULL END-TO-END ACCEPTANCE.
Candidate baseline bf4e8c0; leader acceptance and campaign policy not confirmed.

| Evidence set | Actual result | Scope |
|---|---|---|
| T2 automated | 29 PASS, 0 FAIL, 1 BLOCKED | Simulation; T30 CLI blocked |
| T3 automated | 26 PASS, 0 FAIL, 4 BLOCKED, 7 PENDING_POLICY | Contract mock/stub |
| Native isolated QA | 14 PASS, 0 FAIL, 4 BLOCKED, 3 PENDING_POLICY | User-run WP/Woo/YL APIs and QA DB, synthetic records |
| PHP syntax | 29 files passed | Agent rerun on QA-matching source snapshot |
| Guard runners | 10 process runs passed | WP API stubs, separate from browser evidence |
| Browser | See T3-QA-MANUAL.md | User screenshots and pasted JSON; not automated |

Native QA timestamp is preserved in reports/t3/qa/native-results.json. This run
preceded browser changes: child B DOB was approved to 2026-06-02 (request 5)
and order 17 was cancelled by customer. Do not treat old fixtures as unchanged.

The QA coupons are persisted WC_Coupon fixture records, NOT coupons issued by
the PH campaign service. QA orders are persisted WC_Order records with mock
payment; there was no real payment or email. Official marketing stays locked.
Native Q15 exercised PH MySQL unique/lock reservation with two processes;
it did not test campaign coupon issuance/recovery. HPOS was disabled.

Browser checks established inspector admin/customer/guest access, missing/invalid
nonce rejection, owner mapping, totals A=480000/B=230000, approved DOB read and
customer cancellation read. Cross-owner order details were blocked, but titles
exposed identifiers. PR #6 has a source fix not merged/tested on this QA. PR #9
adds DOB version/event but is not part of the tested week-2 baseline.

Not executed: browser coupon ownership/cart cases, full/partial refund workflow,
approved campaign issuance/recovery/redemption and complete coupon usage lifecycle.
No aggregate all-PASS claim. Policy PENDING_POLICY remains mandatory.

## Dependency links

- https://github.com/LiangKhanh/MamMart/pull/6
- https://github.com/LiangKhanh/MamMart/pull/7
- https://github.com/LiangKhanh/MamMart/pull/9

## Evidence and precedence

This update and T3-QA-MANUAL.md describe the later QA session. Earlier statements
in build reports about no native execution refer to the initial implementation
session and are historical. Do not rewrite their timestamps or mark old blocked
cases passed retroactively. CLI and manual evidence remain separate.
