# Commission Engine

Commission entries are created only for confirmed finance payments associated with an attributed or active partner agency. Each entry records the eligible amount, commission amount, rate, currency, payment/subscription references, holding date, evidence, and an idempotency key.

The current release supports pending and immediately available entries through `holding_days`. A scheduled release process, refund/chargeback reversal policy, and reconciliation report are intentionally still required before automated production settlement.

