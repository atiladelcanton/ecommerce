<?php

declare(strict_types=1);

namespace App\Actions\Analytics;

use App\Actions\Catalog\Storefront\PublicProducts;
use App\Domain\Catalog\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;

final class RecordStoreSearch
{
    public function execute(Request $request, string $term, int $count): void
    {
        $intent = $request->query->all()['busca_id'] ?? null;
        $source = $request->query->all()['busca_origem'] ?? null;
        if (! is_string($intent) || strlen($intent) !== 36 || ! Str::isUuid($intent, 4)
            || ! in_array($source, ['header', 'autocomplete_results'], true) || trim($term) === '') {
            return;
        }

        AnalyticsGuard::attempt(function () use ($request, $term, $count, $intent, $source): void {
            $context = app(AnalyticsSessionContext::class);
            $context->withVisitor($request, function (int $visitorId) use ($context, $request, $term, $count, $intent, $source): void {
                $uuid = Uuid::uuid5(Uuid::NAMESPACE_URL, 'saba:store-search:'.$visitorId.':'.strtolower($intent))->toString();
                // The visitor lock serializes retries, including ones after the raw event was pruned.
                if (DB::table('analytics_events')->where('event_uuid', $uuid)->exists()
                    || DB::table('analytics_daily_events')->where('event_uuid', $uuid)->exists()) {
                    return;
                }

                $at = AnalyticsGuard::at();
                $session = $context->session($request, $visitorId, $at, '/produtos');
                if ($session === null) {
                    return;
                }
                $context->touch($visitorId, $session, $at);
                $properties = ['result_count' => min(2_147_483_647, $count), 'search_context' => $source];
                if (($label = $this->publicLabel($term)) !== null) {
                    $properties['search_term'] = $label;
                }

                DB::table('analytics_events')->insert([
                    'event_uuid' => $uuid,
                    'session_id' => $session->id,
                    'event_name' => $count === 0 ? 'search_no_results' : 'search',
                    'page_path' => '/produtos',
                    'properties' => json_encode($properties, JSON_THROW_ON_ERROR),
                    'occurred_at' => $at,
                    'received_at' => $at,
                ]);
            });
        });
    }

    private function publicLabel(string $term): ?string
    {
        $term = trim($term);
        if (mb_strlen($term) > 100 || ! preg_match('/\A\p{L}[\p{L}\p{M} -]*\z/u', $term)) {
            return null;
        }
        $slug = Str::slug($term);
        if (! preg_match('/\A[a-z]{1,80}(?:-[a-z]+)*\z/', $slug) || strlen($slug) > 80) {
            return null;
        }

        // Store only a confirmed public catalog label, never the submitted string.
        foreach ([app(PublicProducts::class)->query(), Category::query()->active()] as $catalog) {
            $label = $catalog->where('slug', $slug)->value('slug');
            if ($label === $slug) {
                return $label;
            }
        }

        return null;
    }
}
