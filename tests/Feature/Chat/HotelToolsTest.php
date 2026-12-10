<?php

namespace Tests\Feature\Chat;

use App\Services\Chat\HotelTools;
use Tests\Concerns\CreatesTravelSchema;
use Tests\TestCase;

class HotelToolsTest extends TestCase
{
    use CreatesTravelSchema;

    private HotelTools $tools;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createTravelSchema();
        $this->tools = new HotelTools;
    }

    private function seedThree(): void
    {
        $this->makeHotel(['name' => 'Son Tra Riverside', 'country' => 'Vietnam', 'city' => 'Da Nang', 'price' => 85, 'rating' => 4,
            'amenities' => ['Infinity pool', 'Free Wi-Fi'], 'description' => 'Near My Khe beach.']);
        $this->makeHotel(['name' => 'Old Quarter Inn', 'country' => 'Vietnam', 'city' => 'Hanoi', 'price' => 40, 'rating' => 3,
            'amenities' => ['Free Wi-Fi'], 'description' => 'In the old quarter.']);
        $this->makeHotel(['name' => 'Le Grand', 'country' => 'France', 'city' => 'Paris', 'price' => 200, 'rating' => 5,
            'amenities' => ['Spa'], 'description' => 'Luxury hotel.']);
    }

    private function names(array $result): array
    {
        return array_column($result['hotels'], 'name');
    }

    public function test_filters_by_country_and_max_price(): void
    {
        $this->seedThree();

        $result = $this->tools->run('search_hotels', ['country' => 'vietnam', 'max_price' => 60]);

        $this->assertSame(['Old Quarter Inn'], $this->names($result));
        $this->assertSame(['id', 'name', 'city', 'country', 'price', 'stars', 'reviews', 'amenities'], array_keys($result['hotels'][0]));
        $this->assertSame('Hanoi', $result['hotels'][0]['city']);
        $this->assertSame(40, $result['hotels'][0]['price']);
    }

    public function test_search_is_case_insensitive_and_empty_is_ok(): void
    {
        $this->seedThree();

        $this->assertSame(['Son Tra Riverside'], $this->names($this->tools->run('search_hotels', ['city' => 'DA NANG'])));
        $this->assertSame(['hotels' => []], $this->tools->run('search_hotels', ['country' => 'Japan']));
    }

    public function test_keywords_match_amenities_or_description(): void
    {
        $this->seedThree();

        $this->assertSame(['Son Tra Riverside'], $this->names($this->tools->run('search_hotels', ['keywords' => 'pool'])));
        $this->assertSame(['Son Tra Riverside'], $this->names($this->tools->run('search_hotels', ['keywords' => 'pool wi-fi'])));
        $this->assertSame(['Son Tra Riverside'], $this->names($this->tools->run('search_hotels', ['keywords' => 'beach'])));
    }

    public function test_min_price_and_min_stars(): void
    {
        $this->seedThree();

        $this->assertSame(['Le Grand', 'Son Tra Riverside'], $this->names($this->tools->run('search_hotels', ['min_price' => 80])));
        $this->assertSame(['Le Grand'], $this->names($this->tools->run('search_hotels', ['min_stars' => 5])));
    }

    public function test_sorted_by_stars_then_reviews_and_limited_to_15(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $this->makeHotel(['name' => "H$i", 'rating' => $i === 7 ? 5 : 3, 'rating_count' => $i,
                'amenities' => ['a', 'b', 'c', 'd', 'e', 'f', 'g']]);
        }

        $hotels = $this->tools->run('search_hotels', [])['hotels'];

        $this->assertCount(15, $hotels);
        $this->assertSame('H7', $hotels[0]['name']);
        $this->assertSame('H20', $hotels[1]['name']);  // cùng 3 sao -> nhiều đánh giá hơn đứng trước
        $this->assertCount(5, $hotels[0]['amenities']);
    }

    public function test_skips_zero_price_and_broken_amenities(): void
    {
        $this->makeHotel(['name' => 'Free', 'price' => 0]);
        $this->makeHotel(['name' => 'Broken', 'price' => 30, 'amenities' => 'not json']);

        $hotels = $this->tools->run('search_hotels', [])['hotels'];

        $this->assertSame(['Broken'], array_column($hotels, 'name'));
        $this->assertSame([], $hotels[0]['amenities']);
    }

    public function test_list_destinations_with_budget(): void
    {
        $this->seedThree();
        $this->makeHotel(['name' => 'Da Nang Budget', 'country' => 'Vietnam', 'city' => 'Da Nang', 'price' => 30]);

        $result = $this->tools->run('list_destinations', ['max_price' => 100]);
        $byCity = array_column($result['destinations'], null, 'city');

        $this->assertSame(['city' => 'Da Nang', 'country' => 'Vietnam', 'hotels' => 2, 'min_price' => 30, 'avg_price' => 58, 'within_budget' => 2], $byCity['Da Nang']);
        $this->assertSame(0, $byCity['Paris']['within_budget']);
    }

    public function test_list_destinations_without_budget_has_no_within_budget(): void
    {
        $this->seedThree();

        $result = $this->tools->run('list_destinations', []);

        $this->assertCount(3, $result['destinations']);
        $this->assertArrayNotHasKey('within_budget', $result['destinations'][0]);
    }

    public function test_definitions_declare_both_tools(): void
    {
        $names = array_column($this->tools->definitions(), 'name');

        $this->assertSame(['search_hotels', 'list_destinations'], $names);
    }

    public function test_unknown_tool(): void
    {
        $this->assertSame(['error' => 'Unknown tool'], $this->tools->run('foo', []));
    }
}
