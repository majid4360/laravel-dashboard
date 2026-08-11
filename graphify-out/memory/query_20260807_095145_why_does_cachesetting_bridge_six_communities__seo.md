---
type: "query"
date: "2026-08-07T09:51:45.958968+00:00"
question: "Why does CacheSetting bridge six communities (SEO, metrics, cleanup, explorer, model core, warming)?"
contributor: "graphify"
source_nodes: ["CacheSetting", "CacheManager", "CacheWarming", "CacheMetricsRecorder", "CacheNotifier", "CacheApiToken"]
---

# Q: Why does CacheSetting bridge six communities (SEO, metrics, cleanup, explorer, model core, warming)?

## Answer

CacheSetting (Models/CacheSetting.php) is the cache module single settings store. Exposes allSettings/getValue/setValue/setMany. CacheManager.setting()/setSetting() wrap it; CacheWarming, CacheMetricsRecorder.flush(), CacheNotifier.notify(), CacheApiToken middleware all read/write same table. It inherits Eloquent Model so links into model core community. Six communities = one config table fanning out to six operations (warming, metrics, alerts, cleanup, HTTP auth, model layer). Low cohesion (0.096) of Cache Core Management is the price of central CacheManager.

## Source Nodes

- CacheSetting
- CacheManager
- CacheWarming
- CacheMetricsRecorder
- CacheNotifier
- CacheApiToken