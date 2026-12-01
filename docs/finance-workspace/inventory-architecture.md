# Inventory architecture

The authoritative physical inventory foundation uses finance_inventory_items, finance_inventory_warehouses, finance_inventory_movements and finance_inventory_valuation_layers. Current quantity is derived from remaining valuation layers, not directly editable balances.

The item selects FIFO or weighted-average valuation. Ownership and financial control-account integration remain explicit follow-up work.

