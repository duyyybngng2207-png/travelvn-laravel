<?php

namespace Tests\Concerns;

use App\Models\Country;
use App\Models\Hotel;
use App\Models\Place;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Database test (SQLite trong RAM) không có bảng của TravelVN (bảng thật tạo từ file .sql).
 * Trait này tạo lại các bảng chính (cùng tên cột với database/travel_hn.sql) cho test chatbot và test trang chủ.
 */
trait CreatesTravelSchema
{
    protected function createTravelSchema(): void
    {
        // Cột giống database/travel_hn.sql (kiểu dữ liệu rút gọn cho SQLite)
        Schema::create('continents', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->nullable();
            $t->string('image')->nullable();
            $t->text('content')->nullable();
            $t->integer('sort_order')->default(0);
            $t->string('crawler_href')->nullable();
            $t->string('crawler_credit')->nullable();
            $t->timestamps();
        });

        Schema::create('countries', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->nullable();
            $t->integer('continent_id')->nullable();
            $t->string('code')->nullable();
            $t->string('image')->nullable();
            $t->text('content')->nullable();
            $t->boolean('is_featured')->default(false);
            $t->string('crawler_href')->nullable();
            $t->string('crawler_credit')->nullable();
            $t->timestamps();
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->nullable();
            $t->text('description')->nullable();
            $t->timestamps();
        });

        Schema::create('places', function (Blueprint $t) {
            $t->id();
            $t->integer('category_id')->nullable();
            $t->integer('country_id')->nullable();
            $t->string('name');
            $t->string('slug')->nullable();
            $t->string('address')->default('');
            $t->string('image')->nullable();
            $t->text('content')->nullable();
            $t->tinyInteger('rating')->nullable();
            $t->boolean('is_featured')->default(false);
            $t->string('crawler_href')->nullable();
            $t->string('crawler_credit')->nullable();
            $t->timestamps();
        });

        Schema::create('hotels', function (Blueprint $t) {
            $t->id();
            $t->integer('place_id')->nullable();
            $t->string('name');
            $t->string('slug')->default('');
            $t->string('thumbnail')->nullable();
            $t->text('description')->nullable();
            $t->string('address')->nullable();
            $t->string('phone')->nullable();
            $t->integer('price');
            $t->tinyInteger('rating')->nullable();
            $t->integer('rating_count')->nullable();
            $t->text('albums')->nullable();
            $t->string('image')->nullable();
            $t->string('crawler_href')->nullable();
            $t->text('amenities')->nullable();
            $t->boolean('is_trending')->default(false);
            $t->text('faqs')->nullable();
            $t->text('guest_insights')->nullable();
            $t->timestamps();
        });

        Schema::create('reviews', function (Blueprint $t) {
            $t->id();
            $t->integer('hotel_id')->nullable();
            $t->string('name')->nullable();
            $t->string('email')->nullable();
            $t->text('content')->nullable();
            $t->tinyInteger('rating')->nullable();
            $t->boolean('is_approved')->default(false);
            $t->timestamps();
        });

        Schema::create('authors', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->nullable();
            $t->string('avatar')->nullable();
            $t->string('job_title')->nullable();
            $t->text('bio')->nullable();
            $t->text('social_links')->nullable();
            $t->string('crawler_href')->nullable();
            $t->string('crawler_credit')->nullable();
            $t->timestamps();
        });

        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->nullable();
            $t->integer('author_id')->nullable();
            $t->text('content')->nullable();
            $t->string('image')->nullable();
            $t->boolean('is_published')->default(true);
            $t->string('crawler_href')->nullable();
            $t->string('crawler_credit')->nullable();
            $t->timestamps();
        });
    }

    /**
     * Tạo 1 khách sạn. 'country' và 'city' là tên, tự tạo quốc gia / thành phố nếu chưa có.
     * Ví dụ: makeHotel(['name' => 'A', 'country' => 'Vietnam', 'city' => 'Hanoi', 'price' => 40]).
     */
    protected function makeHotel(array $attrs): Hotel
    {
        $country = Country::firstOrCreate(['name' => $attrs['country'] ?? 'Vietnam'], ['slug' => Str::slug($attrs['country'] ?? 'Vietnam')]);
        $place = Place::firstOrCreate(
            ['name' => $attrs['city'] ?? 'Hanoi', 'country_id' => $country->id],
            ['slug' => Str::slug($attrs['city'] ?? 'Hanoi'), 'address' => ''],
        );

        unset($attrs['country'], $attrs['city']);
        if (isset($attrs['amenities']) && is_array($attrs['amenities'])) {
            $attrs['amenities'] = json_encode($attrs['amenities']);
        }

        return Hotel::create($attrs + [
            'place_id' => $place->id,
            'name' => 'Hotel ' . Str::random(5),
            'slug' => Str::slug($attrs['name'] ?? 'hotel'),
            'price' => 50,
            'rating' => 3,
            'rating_count' => 10,
            'description' => '',
        ]);
    }
}
