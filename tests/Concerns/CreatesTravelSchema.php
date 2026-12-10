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
 * Trait này tạo bản tối giản của countries / places / hotels, đủ cho test chatbot.
 */
trait CreatesTravelSchema
{
    protected function createTravelSchema(): void
    {
        Schema::create('countries', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->nullable();
            $t->timestamps();
        });

        Schema::create('places', function (Blueprint $t) {
            $t->id();
            $t->integer('country_id')->nullable();
            $t->string('name');
            $t->string('slug')->nullable();
            $t->string('address')->default('');
            $t->timestamps();
        });

        Schema::create('hotels', function (Blueprint $t) {
            $t->id();
            $t->integer('place_id')->nullable();
            $t->string('name');
            $t->string('slug')->default('');
            $t->string('thumbnail')->nullable();
            $t->string('image')->nullable();
            $t->text('description')->nullable();
            $t->integer('price');
            $t->tinyInteger('rating')->nullable();
            $t->integer('rating_count')->nullable();
            $t->text('amenities')->nullable();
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
