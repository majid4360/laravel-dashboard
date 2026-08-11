---
type: "query"
date: "2026-08-10T09:57:35.508333+00:00"
question: "How does CacheManager connect to CacheSetting and the rest of the app?"
contributor: "graphify"
source_nodes: ["CacheManager", "CacheEntry", "CacheManagementTest", "CheckoutTest"]
---

# Q: How does CacheManager connect to CacheSetting and the rest of the app?

## Answer

Based on the BFS graph traversal:

1. **CacheManager** (`app/Services/Cache/CacheManager.php`) is the central orchestrator providing methods like `.stats()`, `.registerEntry()`, `.clearExpired()`, and `.exploreEntries()`.
2. **CacheEntry** (`app/Models/CacheEntry.php`) acts as the data model representing cached items in the database, connecting `CacheManager` to Livewire admin components (`CacheExplorer.php`, `CacheDashboard.php`, `CachePerformance.php`).
3. **CacheManagementTest** (`tests/Feature/CacheManagementTest.php`) thoroughly tests this ecosystem with 20+ test methods covering backup/restore (`.test_backup_and_restore_round_trip()`), product warming (`.test_warm_products_does_not_throw()`), category lookups, and API authorization.
4. **Checkout Integration**: `CheckoutTest` connects order refunds (`.test_refund_restores_stock()`) and payment confirmation back to catalog inventory and cache invalidation.


## Source Nodes

- CacheManager
- CacheEntry
- CacheManagementTest
- CheckoutTest