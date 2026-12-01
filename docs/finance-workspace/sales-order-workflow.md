# Sales Order Workflow

Orders can be created from existing client, quotation, and contract references with server-calculated line totals. A repeated request linked to the same quotation returns the existing order and does not insert a duplicate. Fulfillment state, billing state, and payment state remain separate columns in the existing schema.

Full order confirmation, fulfillment evidence, service-assignment event handling, and cancellation correction workflows remain future work.
