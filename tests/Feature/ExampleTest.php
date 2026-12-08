<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ExampleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $schema = Schema::connection('sqlite');
        $schema->create('sliders', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedSmallInteger('order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('about_contents', function (Blueprint $table) {
            $table->increments('id');
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('about_sliders', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedSmallInteger('order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('site_metas', function (Blueprint $table) {
            $table->increments('id');
            $table->string('meta_key');
            $table->text('meta_value')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('app_metas', function (Blueprint $table) {
            $table->increments('id');
            $table->string('meta_key');
            $table->text('meta_value')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('testimonials', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedSmallInteger('order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
        $schema->create('events', function (Blueprint $table) {
            $table->increments('id');
            $table->timestamp('event_time')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        DB::table('app_metas')->insert([
            'meta_key' => 'frontend_website',
            'meta_value' => '1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * A basic test example.
     *
     * @return void
     */
    public function testBasicTest()
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
