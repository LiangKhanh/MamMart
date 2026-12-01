# Native QA execution

Synthetic QA records, trial coupon only. No real payment/email.

{"PASS":14,"FAIL":0,"BLOCKED":4,"PENDING_POLICY":3}

| ID | Case | Status | Scope |
|---|---|---|---|
| Q01 | QA DB/site/marketing lock | PASS | NATIVE_QA_DATABASE_AND_APIS |
| Q02 | Email guard suppresses wp_mail | PASS | NATIVE_QA_DATABASE_AND_APIS |
| Q03 | Server HTTP guard rejects external call | PASS | NATIVE_QA_DATABASE_AND_APIS |
| Q04 | Real YL DOB and owner mapping | PASS | NATIVE_QA_DATABASE_AND_APIS |
| Q05 | Real consent source: B defaults false, A granted | PASS | NATIVE_QA_DATABASE_AND_APIS |
| Q06 | QA DB opt-out, retained coupon identity; restore by consent history | PASS | NATIVE_QA_FIXTURE_CONSENT_ROWS_NOT_BROWSER |
| Q07 | DOB approved-row fixture read; preserve source after test | PASS | NATIVE_QA_APPROVED_RECORD_FIXTURE_NOT_ADMIN_APPROVAL_WORKFLOW |
| Q08 | Woo SKU and current server price | PASS | NATIVE_QA_DATABASE_AND_APIS |
| Q09 | Woo variation explicit; variable parent blocked | PASS | NATIVE_QA_DATABASE_AND_APIS |
| Q10 | Coupon metadata reader: correct account and expiry | PASS | NATIVE_QA_DATABASE_AND_APIS |
| Q11 | Native Woo order totals: 520000 - 60000 + 20000 = 480000 | PASS | NATIVE_QA_DATABASE_AND_APIS |
| Q12 | Native order read blocks cross-account and anonymous | PASS | NATIVE_QA_DATABASE_AND_APIS |
| Q13 | Native Woo cart mixed discount and shipping HCM / other | PASS | NATIVE_WOO_CART_WITH_QA_ONLY_TRIAL_COUPON_NO_PAYMENT |
| Q14 | HPOS runtime observation | BLOCKED | NATIVE_QA_DATABASE_AND_APIS |
| Q15 | Native PH database unique/lock with two processes (no coupon issue) | PASS | NATIVE_QA_DATABASE_AND_APIS |
| Q16 | Native cancel observation leaves usage decision pending | PENDING_POLICY | NATIVE_QA_DATABASE_AND_APIS |
| Q17 | Official policy stays unresolved; native writer refuses | PENDING_POLICY | NATIVE_QA_DATABASE_AND_APIS |
| Q18 | Boundary and late rules with native DOB read, injected test clock | PENDING_POLICY | NATIVE_SOURCE_READ_PLUS_INJECTED_CLOCK_NOT_APPROVED_CALENDAR |
| M01 | Browser administrator/customer/anonymous sessions, nonce and LI rendered totals | BLOCKED | NOT_EXECUTED |
| M02 | Approved marketing checkout, native coupon issue/recovery and refund usage policy | BLOCKED | NOT_EXECUTED |
| M03 | Refund completed/partial workflow and real admin DOB approval UI | BLOCKED | NOT_EXECUTED |
