# Payment Methods

Payment methods are stored in finance_payment_methods. Client proof submission now accepts only methods that are active and visible, supports the invoice currency, and accepts amounts within configured minimum/maximum bounds. Historical payment records retain their original method reference.

Provider secrets and raw credentials are not exposed through the client portal. Bank destination changes require a future elevated configuration and audit workflow.
