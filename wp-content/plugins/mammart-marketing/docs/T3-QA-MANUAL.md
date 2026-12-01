# T3-PH browser evidence summary - 2026-12-01

Evidence: user-executed browser checks, screenshots and JSON pasted in conversation.
These are separate from automated CLI test counts. Agent did not control browser.

| Check | Result | Evidence / limitation |
|---|---|---|
| Admin PH inspector reads native QA profile, order, product | PASS | Customer 2 / baby 1 / order 16 / QA-T3-BOWL; 480000 VND total |
| Inspector wrong-owner mapping | PASS | Customer 3 with baby 1 and order 16 returns WRONG_OWNER without details |
| Customer A cannot access PH inspector | PASS | WordPress access denied screen |
| Anonymous cannot access PH inspector | PASS | Redirect to wp-login.php with inspector redirect_to |
| Admin missing nonce | PASS | HTTP 403, redirected false |
| Admin invalid nonce | PASS | HTTP 403, redirected false |
| Order A rendered amounts | PASS | 520000 - 60000 + 20000 = 480000 VND |
| Order B rendered amounts | PASS | 200000 + 30000 = 230000 VND, discount zero |
| A views B order details | PASS | Invalid order; no lines/address/totals |
| B views A order details | PASS | Invalid order; no lines/address/totals |
| Hide cross-owner order identifier in title | FAIL | Both denial pages expose QA order number in title; source attribution not verified, no external module edited |
| B child profile list | PASS | Only QA Child b visible; not a direct cross-ID request test |
| B DOB request remains pending | PASS | Existing DOB 2026-06-01; requested 2026-06-02 pending |
| PH reads unapproved DOB | PASS | Still reads 2026-06-01; does not adopt pending DOB |
| PH explicitly exposes pending request state | NOT VERIFIED | Output does not expose pending state; NO_CONSENT takes priority |
| Admin approves B DOB, PH reads updated source | PASS | 2026-06-02, CURRENT_DOB:2026-06-02, approval_request_id 5 |
| B remains opted out after DOB update | PASS | marketing_opt_in false; NO_CONSENT |
| B cancels unpaid order 17 through UI | PASS | Success screen, cancelled, unpaid |
| PH reads customer cancellation | PASS | order 17 cancelled, cancelled_by customer, Unpaid, no coupons, total 230000, usage_decision PENDING_POLICY |
| B cannot use A trial coupon through browser | BLOCKED | Instructions given; not executed/evidenced |
| A mixed-cart trial coupon through browser | BLOCKED | Not executed/evidenced; native Q13 is separate |
| Full/partial refund workflow through browser | BLOCKED | Not executed/evidenced |
| Approved campaign issue/recovery/usage lifecycle | PENDING_POLICY | Official policy and baseline approval missing; marketing remains locked |

## Automated checks (separate evidence)

- Latest user-run native QA result file: 14 PASS, 0 FAIL, 4 BLOCKED, 3 PENDING_POLICY.
  This is a historical run before subsequent browser DOB/cancellation changes.
- Agent regression rerun: T2 29 PASS / 0 FAIL / 1 BLOCKED;
  T3 26 PASS / 0 FAIL / 4 BLOCKED / 7 PENDING_POLICY.
- 29 PHP files linted successfully; 10 guard stub runs exit 0.
- QA plugin source matched regression snapshot before running (PHP/JSON/PS1,
  generated reports excluded). Snapshot execution is not live web execution.
- Agent direct TCP checks for localhost 8080 and 3307 denied with WinError 10013.
  No browser control tool available; native tests not rerun by agent.
- No email, real payment or approved live marketing test performed.
- Do not mark aggregate M01/M03 fully PASS based on only the subchecks above.

Conclusion: NOT READY for full end-to-end acceptance. Partial integration evidence
is available; unresolved policy, browser cases, HPOS and identifier leakage remain.

## Latest dependency review

GitHub review on 2026-12-01 found the title ownership fix in unmerged PR #6
(commit 7a2c81c), and YL dob_version/mm_cp_dob_approved in unmerged PR #9
(commit 70a7042). Neither is included in baseline bf4e8c0 or this QA test.
The observed title disclosure is a baseline finding; no claim that the LI PR
was retested or remains vulnerable. Policies have not been confirmed.
