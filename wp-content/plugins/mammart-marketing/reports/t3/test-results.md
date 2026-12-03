# T3 test execution

SIMULATION ONLY contract tests. Live checks remain BLOCKED.

{"PASS":26,"FAIL":0,"BLOCKED":4,"PENDING_POLICY":7}

| ID | Case | Status | Assertions executed |
|---|---|---|---|
| I01 | YL maps child and owner; minimizes profile | PASS | yes |
| I02 | YL rejects cross-account and anonymous IDs | PASS | yes |
| I03 | Consent defaults false and refreshes after opt-out | PASS | yes |
| I04 | Audience scoped to requested parent | PASS | yes |
| I05 | Pending DOB does not replace current date | PASS | yes |
| I06 | Approved DOB and fingerprint, mismatch blocked | PASS | yes |
| I07 | Milestone and month-exclusive expiry | PASS | yes |
| I08 | Invalid, impossible and future DOB rejected | PASS | yes |
| I09 | 29/30/31 unresolved, including leap February | PENDING_POLICY | yes |
| I10 | Late signup requires policy; trial next-day and no catch-up | PENDING_POLICY | yes |
| I11 | Source timezone and missing timestamps do not get guessed | PENDING_POLICY | yes |
| I12 | Products use Woo source price and exact variation SKU | PASS | yes |
| I13 | Food excluded even if SKU erroneously listed | PASS | yes |
| I14 | No official whitelist: native writes and pricing blocked | PENDING_POLICY | yes |
| I15 | Mixed server-price preview; client price ignored; ship unchanged | PASS | yes |
| I16 | Sale server price, trial minimum/cap/rounding | PASS | yes |
| I17 | Owner, not-before, expired and one-code validation | PASS | yes |
| I18 | Repeated issue remains one benefit and coupon | PASS | yes |
| I19 | Crash after coupon save recovers same code and coupon | PASS | yes |
| I20 | DOB after issue never rewrites or creates another coupon | PENDING_POLICY | yes |
| I21 | Fake mail retry same code; opt-out stops resend only | PASS | yes |
| I22 | Order CRUD preserves before/after discount, ship, owner | PASS | yes |
| I23 | Cancel/refund/paid observed without changing order or coupon use | PENDING_POLICY | yes |
| I24 | Two PHP processes contend on same issue (simulation storage) | PASS | yes |
| I25 | Native writer remains disabled even under trial-ready policy | PASS | yes |
| I26 | Audit omits code, email and phone | PASS | yes |
| I27 | MySQL DDL contains own unique key; construction executes no SQL | PASS | yes |
| I28 | Woo coupon reader reads owner/expiry/ledger metadata | PASS | yes |
| I29 | New pending DOB request does not change current fingerprint | PASS | yes |
| I30 | Opt-out before first issue creates no reservation | PASS | yes |
| I31 | DOB changes during orphan recovery: quarantine, no replacement | PENDING_POLICY | yes |
| I32 | Two babies same parent receive distinct once-only benefits | PASS | yes |
| I33 | Variable parent cannot grant eligibility to every variation | PASS | yes |
| L01 | Real YL/Woo database, two customer sessions and source DOB approval | BLOCKED | no |
| L02 | MySQL issue unique constraint, cross-process lock and Woo save recovery | BLOCKED | no |
| L03 | Classic/Block checkout, HPOS and LI rendered order comparisons | BLOCKED | no |
| L04 | Official SKU/pricing/calendar/usage policy and 16-Nov approved input manifest | BLOCKED | no |
