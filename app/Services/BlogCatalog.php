<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Public travel-blog articles, merged with published CMS posts.
 * A CMS post with the same slug replaces the curated copy.
 */
final class BlogCatalog
{
    private const SEED_EXCERPT = 'Practical tips to save money and travel smarter.';

    private const SEED_CONTENT = "1) Book early\n2) Keep documents ready\n3) Compare deals\n4) Buy insurance\n5) Check visa rules";

    /**
     * @return list<array{key: string, label: string, icon: string}>
     */
    public static function categories(): array
    {
        return [
            ['key' => 'all', 'label' => 'All Articles', 'icon' => 'bi-grid'],
            ['key' => 'travel-tips', 'label' => 'Travel Tips', 'icon' => 'bi-lightbulb'],
            ['key' => 'destination-guides', 'label' => 'Destination Guides', 'icon' => 'bi-bookmark'],
            ['key' => 'special-offers', 'label' => 'Special Offers', 'icon' => 'bi-tag'],
            ['key' => 'visa-information', 'label' => 'Visa Information', 'icon' => 'bi-person-vcard'],
            ['key' => 'hotel-guides', 'label' => 'Hotel Guides', 'icon' => 'bi-building'],
            ['key' => 'flight-tips', 'label' => 'Flight Tips', 'icon' => 'bi-airplane'],
        ];
    }

    /**
     * @param list<array<string, mixed>> $dbPosts
     * @return list<array<string, mixed>>
     */
    public static function present(array $dbPosts): array
    {
        $bySlug = self::catalogBySlug();
        foreach ($dbPosts as $post) {
            if (!is_array($post)) {
                continue;
            }
            $slug = trim((string) ($post['slug'] ?? ''));
            if ($slug === '') {
                continue;
            }
            $bySlug[$slug] = self::merge($bySlug[$slug] ?? null, $post);
        }

        $articles = [];
        foreach ($bySlug as $article) {
            $articles[] = self::decorate($article);
        }
        usort($articles, static function (array $a, array $b): int {
            $byDate = ((int) $b['timestamp']) <=> ((int) $a['timestamp']);

            return $byDate !== 0 ? $byDate : strcmp((string) $a['title'], (string) $b['title']);
        });

        return $articles;
    }

    /**
     * @param array<string, mixed>|null $dbPost
     * @return array<string, mixed>|null
     */
    public static function find(string $slug, ?array $dbPost): ?array
    {
        $slug = trim($slug);
        $catalog = self::catalogBySlug()[$slug] ?? null;
        if ($dbPost === null && $catalog === null) {
            return null;
        }
        $post = $dbPost ?? ['slug' => $slug];
        if (trim((string) ($post['slug'] ?? '')) === '') {
            $post['slug'] = $slug;
        }

        return self::decorate(self::merge($catalog, $post));
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function catalogBySlug(): array
    {
        $bySlug = [];
        foreach (self::catalog() as $article) {
            $bySlug[(string) $article['slug']] = $article;
        }

        return $bySlug;
    }

    /**
     * @param array<string, mixed>|null $catalog
     * @param array<string, mixed> $post
     * @return array<string, mixed>
     */
    private static function merge(?array $catalog, array $post): array
    {
        $slug = trim((string) ($post['slug'] ?? ($catalog['slug'] ?? '')));
        $title = trim((string) ($post['title'] ?? ''));
        if ($title === '') {
            $title = trim((string) ($catalog['title'] ?? 'Article'));
        }

        $excerpt = trim((string) ($post['excerpt'] ?? ''));
        if ($excerpt === '' || self::sameText($excerpt, self::SEED_EXCERPT)) {
            $excerpt = trim((string) ($catalog['excerpt'] ?? $excerpt));
        }

        $content = (string) ($post['content'] ?? '');
        if (trim($content) === '' || self::sameText($content, self::SEED_CONTENT)) {
            $content = (string) ($catalog['content'] ?? $content);
        }

        $image = trim((string) ($post['cover_image_path'] ?? ''));
        if ($image === '') {
            $image = trim((string) ($catalog['image'] ?? ''));
        }

        $published = trim((string) ($post['published_at'] ?? ''));
        if ($published === '') {
            $published = trim((string) ($catalog['published_at'] ?? ''));
        }

        return [
            'slug' => $slug,
            'title' => $title,
            'excerpt' => $excerpt,
            'content' => $content,
            'image' => $image,
            'published_at' => $published,
            'category' => trim((string) ($catalog['category'] ?? '')),
            'rating' => $catalog['rating'] ?? null,
        ];
    }

    /**
     * @param array<string, mixed> $article
     * @return array<string, mixed>
     */
    private static function decorate(array $article): array
    {
        $slug = trim((string) ($article['slug'] ?? ''));
        $title = trim((string) ($article['title'] ?? 'Article'));
        $excerpt = trim((string) ($article['excerpt'] ?? ''));
        $content = trim((string) ($article['content'] ?? ''));
        $category = trim((string) ($article['category'] ?? ''));
        if ($category === '' || self::categoryLabel($category) === '') {
            $category = self::inferCategory($title, $excerpt, $content);
        }

        $rating = $article['rating'] ?? null;
        $rating = is_numeric($rating) ? (float) $rating : self::fallbackRating($slug);
        $rating = max(1.0, min(5.0, $rating));

        $image = trim((string) ($article['image'] ?? ''));
        if ($image === '') {
            $image = self::fallbackImage($category);
        }

        $published = trim((string) ($article['published_at'] ?? ''));
        $timestamp = $published !== '' ? strtotime($published) : false;
        $timestamp = $timestamp === false ? 0 : $timestamp;

        $label = self::categoryLabel($category);

        return [
            'slug' => $slug,
            'title' => $title,
            'excerpt' => $excerpt,
            'content' => $content,
            'image' => $image,
            'published_at' => $published,
            'date' => $timestamp > 0 ? date('Y-m-d', $timestamp) : '',
            'timestamp' => $timestamp,
            'category' => $category,
            'category_label' => $label !== '' ? $label : 'Travel Tips',
            'rating' => $rating,
            'rating_label' => number_format($rating, 1, '.', ''),
            'search' => strtolower($title . ' ' . $excerpt . ' ' . $label),
        ];
    }

    private static function categoryLabel(string $key): string
    {
        foreach (self::categories() as $category) {
            if ($category['key'] === $key) {
                return $category['label'];
            }
        }

        return '';
    }

    private static function inferCategory(string $title, string $excerpt, string $content): string
    {
        $haystack = strtolower($title . ' ' . $excerpt . ' ' . $content);
        $rules = [
            'visa-information' => ['visa', 'passport'],
            'hotel-guides' => ['hotel', 'resort', 'stay'],
            'flight-tips' => ['flight', 'airfare', 'airline'],
            'special-offers' => ['deal', 'offer', 'discount', 'package'],
            'destination-guides' => ['destination', 'visiting', 'guide to', 'dubai', 'maldives', 'singapore', 'thailand', 'island'],
            'travel-tips' => ['tip', 'pack', 'budget', 'plan'],
        ];
        foreach ($rules as $category => $needles) {
            foreach ($needles as $needle) {
                if (str_contains($haystack, $needle)) {
                    return $category;
                }
            }
        }

        return 'travel-tips';
    }

    private static function fallbackRating(string $slug): float
    {
        $slot = abs(crc32($slug !== '' ? $slug : 'article')) % 6;

        return 4.3 + ($slot / 10);
    }

    private static function fallbackImage(string $category): string
    {
        return match ($category) {
            'destination-guides' => '/images/dest-maldives.jpg',
            'special-offers' => '/images/footer-gallery-bungalow.jpg',
            'visa-information' => '/images/news-visa.jpg',
            'hotel-guides' => '/images/footer-gallery-hotel.jpg',
            'flight-tips' => '/images/flight-emirates.jpg',
            default => '/images/news-tips.jpg',
        };
    }

    private static function sameText(string $left, string $right): bool
    {
        $normalize = static function (string $value): string {
            $value = str_replace(["\r\n", "\r"], "\n", trim($value));
            $value = preg_replace('/\s+/', ' ', $value) ?? $value;

            return $value;
        };

        return $normalize($left) === $normalize($right);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function catalog(): array
    {
        return [
            [
                'slug' => 'top-5-travel-tips-2026',
                'title' => 'Top 5 Travel Tips for 2026',
                'category' => 'destination-guides',
                'rating' => 4.8,
                'image' => '/images/dest-maldives.jpg',
                'published_at' => '2026-03-15 10:00:00',
                'excerpt' => 'Practical tips to save money and travel smarter this year. From booking the best deals to packing efficiently, here\'s everything you need to know for a smoother journey.',
                'content' => <<<'TXT'
Start with the dates, not the photos. Midweek departures and the weeks just outside school holidays are often easier on the fare and on the hotel.

Compare the whole trip. A cheap ticket with paid bags, a distant hotel, and a paid airport transfer can cost more than a clearer fare that includes what you actually need.

Check the documents before you pay. Passport validity, visa rules, and travel insurance should be settled while changes are still free.

Pack from a short list. Clothes that work more than once, any medicine you already use, and copies of your bookings cover most trips.

Leave a little slack in the plan. One free morning is more useful than a timetable that only works if every transfer is on time.
TXT,
            ],
            [
                'slug' => 'how-to-plan-a-budget-friendly-holiday',
                'title' => 'How to Plan a Budget-Friendly Holiday',
                'category' => 'travel-tips',
                'rating' => 4.6,
                'image' => '/images/visa-family.jpg',
                'published_at' => '2026-03-12 10:00:00',
                'excerpt' => 'Learn how to plan an amazing trip without overspending. Tips on flights, hotels, and activities.',
                'content' => <<<'TXT'
Set a number before you open a booking site. Split it into flights, stay, food, local transport, and activities so one exciting find does not use the whole trip.

Be flexible on the airport and the day. A nearby city or a Tuesday departure is often the difference between a fare that fits and one that does not.

Choose the stay for the location. A simpler room near the places you will visit can cost less overall than a larger room that needs a taxi every evening.

Mix paid sights with free ones. Markets, waterfront walks, and public beaches fill a day without a ticket for every hour.

Keep a small buffer for the last day. Airport food and a change of plan are easier when they are already in the budget.
TXT,
            ],
            [
                'slug' => 'a-complete-guide-to-visiting-dubai',
                'title' => 'A Complete Guide to Visiting Dubai',
                'category' => 'destination-guides',
                'rating' => 4.7,
                'image' => '/images/dest-dubai.jpg',
                'published_at' => '2026-03-08 10:00:00',
                'excerpt' => 'Explore top attractions, best time to visit, visa tips and more.',
                'content' => <<<'TXT'
Dubai works in every season, and the months from November to March are the most comfortable for walking and desert time. Summer is hotter, with stronger indoor plans and lower hotel rates.

Old Dubai, the Creek, and the souks are easy to pair with a modern district such as Downtown or Dubai Marina. You do not need a new hotel every night to see both sides of the city.

Check the visa before you book the non-refundable parts. Requirements depend on your passport, and a complete application is faster than a corrected one.

Plan outdoor time for the morning. Malls, museums, and the fountain area are the better afternoon and evening stops.

A car is useful for the desert and the farther beaches. The metro and taxis cover most of the central stay.
TXT,
            ],
            [
                'slug' => 'choosing-the-perfect-hotel-for-your-stay',
                'title' => 'Choosing the Perfect Hotel for Your Stay',
                'category' => 'hotel-guides',
                'rating' => 4.5,
                'image' => '/images/footer-gallery-hotel.jpg',
                'published_at' => '2026-03-05 10:00:00',
                'excerpt' => 'Key factors to consider when booking a hotel abroad for a comfortable and memorable experience.',
                'content' => <<<'TXT'
Start with the map. The right neighbourhood saves more time than a longer list of room amenities you will not use.

Read the cancellation line before the photos. A rate you can change is worth more when flights are still moving.

Check what the price includes. Breakfast, taxes, resort fees, and airport pickup change the number you will actually pay.

Match the hotel to the trip. A quiet stay matters for a long-haul arrival. A central stay matters when you are out from morning until late.

Confirm the room type in writing if you need connecting rooms, a crib, or a lower floor. Those details are easier to fix before you travel.
TXT,
            ],
            [
                'slug' => 'best-travel-deals-for-2026',
                'title' => 'Best Travel Deals for 2026',
                'category' => 'special-offers',
                'rating' => 4.4,
                'image' => '/images/footer-gallery-bungalow.jpg',
                'published_at' => '2026-03-01 10:00:00',
                'excerpt' => 'Discover exclusive holiday offers and discounts on flights, hotels, and holiday packages.',
                'content' => <<<'TXT'
The useful deals are the ones that match dates you can actually travel. A low package for the wrong week is not a saving.

Look at flights and hotels together. Some packages include bags and transfers that a separate booking would add back later.

Ask what is excluded. Peak-night supplements, visa fees, and travel insurance are often outside the headline price.

Early-bird space goes first on school holidays and long weekends. If those are your dates, decide sooner and keep the cancellation terms.

APX can compare the current flight, hotel, and package options for the same trip so the offer is clear before you pay.
TXT,
            ],
            [
                'slug' => 'visa-requirements-for-popular-destinations',
                'title' => 'Visa Requirements for Popular Destinations',
                'category' => 'visa-information',
                'rating' => 4.6,
                'image' => '/images/news-visa.jpg',
                'published_at' => '2026-02-25 10:00:00',
                'excerpt' => 'Get the latest visa information and document checklist for your next trip.',
                'content' => <<<'TXT'
Visa rules follow your passport, not the hotel you like. Check the current requirement for every country on the ticket, including transit if you leave the airport.

A practical file includes the passport bio page, photos to the stated size, travel dates, accommodation details, and proof of funds or employment when the form asks for them.

Names should match the passport on every booking. A small spelling difference is harder to fix after a visa is issued.

Apply with time to spare. Processing days on a website are a guide, not a promise during busy seasons.

If a destination is still being chosen, shortlist two and check both visa paths before you pay a non-refundable fare. APX can help you prepare the application.
TXT,
            ],
            [
                'slug' => 'what-to-pack-for-an-international-trip',
                'title' => 'What to Pack for an International Trip',
                'category' => 'travel-tips',
                'rating' => 4.5,
                'image' => '/images/dest-thailand.jpg',
                'published_at' => '2026-02-18 10:00:00',
                'excerpt' => 'A complete packing checklist for a stress-free and enjoyable journey.',
                'content' => <<<'TXT'
Pack for the first and last day, then the weather in between. One extra layer covers most air-conditioned restaurants and overnight flights.

Keep documents, medicine, and a change of clothes in the bag that stays with you. Checked luggage is the wrong place for anything you need on arrival night.

Liquids, power banks, and sharp items belong in the bags the airline allows. Check the airline page for the route you booked, not a general list from an older trip.

Shoes take the most space. One comfortable pair for walking and the shoes you wear to the airport are enough for most holidays.

Leave a little room on the way out. Shopping is easier to bring home when the bag was not full at departure.
TXT,
            ],
            [
                'slug' => 'city-breaks-that-stay-within-budget',
                'title' => 'City Breaks That Stay Within Budget',
                'category' => 'travel-tips',
                'rating' => 4.5,
                'image' => '/images/dest-singapore.jpg',
                'published_at' => '2026-02-10 10:00:00',
                'excerpt' => 'How to enjoy a short city holiday with smarter stays, local transport, and free sights.',
                'content' => <<<'TXT'
A city break is easier to price when you pick the neighbourhood first. Stay where you will spend the evenings, and use one transit day for the farther sight.

Public transport passes usually beat a stack of short taxi rides. Buy the pass that matches the number of days you are actually there.

Many cities are at their best outdoors and free: waterfronts, viewpoints, markets, and neighbourhood walks.

Eat where the office crowds eat at lunch. The same kitchen is often cheaper before the dinner menu starts.

Two or three booked sights are enough. The rest of a short trip is better left open.
TXT,
            ],
            [
                'slug' => 'island-escapes-worth-planning',
                'title' => 'Island Escapes Worth Planning',
                'category' => 'destination-guides',
                'rating' => 4.7,
                'image' => '/images/news-islands.jpg',
                'published_at' => '2026-02-04 10:00:00',
                'excerpt' => 'How to choose an island stay, the right season, and the transfers that make the trip easy.',
                'content' => <<<'TXT'
Island trips are won on the transfer. Check the flight, ferry, and seaplane times together so you are not stranded between them overnight unless you mean to be.

The season matters more than the brochure photo. Ask about rain, wind, and seaweed for the exact weeks you want, not the island in general.

A split stay can work: one night near the airport and the rest on the island. It is often calmer than a same-day connection that has no slack.

Bring reef-safe sunscreen, a dry bag, and sandals that can get wet. Those three items cover most of the days you came for.

APX can line up the flights and the stay so the island time is the long part of the trip.
TXT,
            ],
            [
                'slug' => 'early-bird-holiday-packages',
                'title' => 'Early-Bird Holiday Packages Worth Booking',
                'category' => 'special-offers',
                'rating' => 4.3,
                'image' => '/images/footer-gallery-beach.jpg',
                'published_at' => '2026-01-28 10:00:00',
                'excerpt' => 'Seasonal packages that combine flights and stays when you book ahead.',
                'content' => <<<'TXT'
Early prices are most useful when your dates are already fixed. School holidays and long weekends reward people who book before the cheap seats are gone.

Read the package as a list, not a headline. Note the airline, baggage, hotel name, meal plan, and the nights that carry a supplement.

A refundable deposit is a better early booking than a cheap rate you cannot change. Plans move, especially six months out.

Compare the package with the same hotel and flights booked separately. Sometimes the package wins. Sometimes it only looks lower.

Ask APX for the current early-bird space on the route you want. The useful offer is the one that still has seats.
TXT,
            ],
            [
                'slug' => 'small-habits-for-a-smoother-journey',
                'title' => 'Small Habits for a Smoother Journey',
                'category' => 'travel-tips',
                'rating' => 4.4,
                'image' => '/images/news-tips.jpg',
                'published_at' => '2026-01-20 10:00:00',
                'excerpt' => 'Simple routines that make airport days, transfers, and long travel days easier.',
                'content' => <<<'TXT'
Check in the day before and save the boarding pass offline. Airport wifi is a poor moment to discover that the app needs a code.

Keep passport, phone, and cards in the same pocket through security so you are not rebuilding your kit at the belt.

Drink water and set a rough meal time on long flights. Arriving hungry and dehydrated makes the first evening harder than the jet lag does.

Screenshot the hotel address in the local language and the driver's number. You will want both when you land.

Build a 20-minute buffer you do not plan to use. Most delays fit inside it, and the trip feels calmer when they do.
TXT,
            ],
            [
                'slug' => 'how-to-book-flights-without-overpaying',
                'title' => 'How to Book Flights Without Overpaying',
                'category' => 'flight-tips',
                'rating' => 4.5,
                'image' => '/images/flight-emirates.jpg',
                'published_at' => '2026-01-12 10:00:00',
                'excerpt' => 'Timing, routes, and baggage choices that keep airfares closer to the fare you expected.',
                'content' => <<<'TXT'
Search the trip a few ways: nearby dates, a day each side, and the airports you can actually reach. The fare graph is more honest than a single search.

Price the bag before you celebrate the fare. A basic ticket plus a checked bag can pass a regular fare that already includes it.

Longer connections are not always worse. A sensible layover can cut the fare without adding a hotel night.

Avoid a separate ticket for the risky connection unless you are happy to buy a new onward flight if the first one is late.

When the fare looks right, book it. Waiting for one more drop often costs the seat you already found. APX can hold the comparison and issue the ticket once you are ready.
TXT,
            ],
        ];
    }
}
