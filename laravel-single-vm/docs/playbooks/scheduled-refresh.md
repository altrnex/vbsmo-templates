# Refresh external data periodically

Use when data from another service must be refreshed periodically. Laravel provides `Cache::flexible` and `defer()`, and the starter's `file` cache supports the refresh lock. Keep the starter free of `schedule:run`, schedulers, queue workers, cron setup and extra packages.

1. Call `Cache::flexible` when a visitor requests a page that uses the data. Its two times are the fresh period and the maximum age, in seconds. A visit during the fresh period reuses the stored copy. A visit after that period and before expiry gets the stored copy while Laravel refreshes it under a lock after sending the response. On hosts that cannot finish the response early, the visitor may wait for the work. A missing or expired entry refreshes inline. Refreshes depend on visits.
2. When the site needs history, write records to the database and read the page from those records. Use the cache only to decide when to refresh. Write only after validating the upstream response. On a timeout, upstream error or invalid payload, retain the last good rows and let the refresh fail so Laravel does not mark it fresh. If there has never been a successful refresh, show an unavailable state.
3. Give each request a short timeout and bound the work to one list page and a few new items. Put follow-up work, such as fetching details for newly finished items, in `defer()`. Leave full backfills out of page requests.

For a feed with a bounded `items` list, configure its URL as `services.feed.url` and give the `FeedItem` model a unique `external_id`. Implement `refreshNewlyFinishedDetails` only if needed, selecting at most the given number of items.

```php
use App\Models\FeedItem;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use function Illuminate\Support\defer;

try {
    Cache::flexible('feed:refresh', [3600, 86400], function () {
        $payload = Http::timeout(3)->get(config('services.feed.url'), ['limit' => 50])
            ->throw()->json();
        $data = validator(is_array($payload) ? $payload : [], [
            'items' => 'present|array|max:50',
            'items.*.id' => 'required|integer|distinct',
            'items.*.name' => 'required|string|max:255',
        ])->validate();

        FeedItem::upsert(array_map(fn (array $item) => [
            'external_id' => $item['id'],
            'name' => $item['name'],
        ], $data['items']), ['external_id'], ['name']);

        defer(fn () => refreshNewlyFinishedDetails(limit: 3));

        return true;
    }, ['seconds' => 30]);
} catch (ConnectionException | RequestException | ValidationException $exception) {
    report($exception);
}

$items = FeedItem::orderBy('name')->get();
```

If the customer wants fixed timing from the hoster's cron, expose an HTTPS route that calls the same bounded refresh routine directly. Require a bearer token read through Laravel configuration from the environment. Keep the token out of the URL and reject requests if the token is unconfigured or does not match.
