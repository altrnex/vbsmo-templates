# Refresh external data periodically

Use when data from another service must be refreshed periodically. Laravel provides `Cache::flexible` and `defer()`, and the starter's `file` cache supports the refresh lock. Keep the starter free of `schedule:run`, schedulers, queue workers, cron setup and extra packages.

1. Call `Cache::flexible` when a visitor requests a page that uses the data. Its two times are the fresh period and the maximum age, in seconds. A visit during the fresh period reuses the stored copy. A visit after that period and before expiry gets the stored copy while Laravel refreshes it under a lock after sending the response. On hosts that cannot finish the response early, the visitor may wait for the work. A missing or expired entry refreshes inline. Refreshes depend on visits.
2. When the site needs history, write records to the database and read the page from those records. Use the cache only to decide when to refresh. Write only after validating the upstream response. On a timeout, upstream error or invalid payload, retain the last good rows and let the refresh fail so Laravel does not mark it fresh. The `catch` covers only the inline fill on a missing or expired entry. Laravel reports exceptions in the after-response refresh and keeps the stored copy.
3. Give each request a short timeout and bound the work to one list page and a few new items. Put follow-up work, such as fetching details for newly finished items, in `defer()`. Leave full backfills out of page requests.

For a feed with a bounded `items` list, configure its URL as `services.feed.url` and give the `FeedItem` model a unique `external_id`. Use this pattern in the page's controller method and show an unavailable state in the view when `$items` is empty and no refresh has succeeded. Define `refreshNewlyFinishedDetails` to process at most the given number of items, or delete the `defer()` line when the site has no follow-up steps.

```php
use App\Models\FeedItem;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\{ConnectionException, RequestException};
use Illuminate\Support\Facades\{Cache, Http};
use Illuminate\Validation\ValidationException;
use function Illuminate\Support\defer;

class FeedController extends Controller
{
    public function index(): View
    {
        try {
            Cache::flexible('feed:refresh', [3600, 86400], $this->refreshFeed(...), ['seconds' => 30]);
        } catch (ConnectionException | RequestException | ValidationException $exception) {
            report($exception);
        }

        $items = FeedItem::orderBy('name')->get();
        return view('feed', ['items' => $items]);
    }

    private function refreshFeed(): bool
    {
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
    }
}
```

If the customer wants fixed timing from the hoster's cron, expose an HTTPS route with a long random token in the URL path. Read the expected token through Laravel configuration from the environment. Return 404 if the configured token is empty or `hash_equals` finds a mismatch. After validation, have the route's action in `FeedController` call `refreshFeed()` directly.
