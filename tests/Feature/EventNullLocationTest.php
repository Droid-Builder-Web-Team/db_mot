<?php

namespace Tests\Feature;

use App\Event;
use App\Http\Controllers\EventController;
use App\Location;
use App\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Tests\TestCase;

class EventNullLocationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('members', function ($table) {
            $table->increments('id');
            $table->string('forename')->nullable();
            $table->string('surname')->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->string('active')->default('on');
            $table->boolean('accepted_gdpr')->default(1);
            $table->boolean('accepted_coc')->default(1);
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('last_activity')->nullable();
            $table->timestamp('created_on')->nullable();
            $table->timestamp('last_updated')->nullable();
            $table->rememberToken();
        });

        Schema::create('locations', function ($table) {
            $table->increments('id');
            $table->string('name');
            $table->string('town')->nullable();
            $table->string('postcode')->nullable();
            $table->string('latitude')->nullable();
            $table->string('longitude')->nullable();
            $table->timestamps();
        });

        Schema::create('events', function ($table) {
            $table->increments('id');
            $table->string('name');
            $table->text('description')->nullable();
            $table->integer('location_id')->nullable();
            $table->date('date');
            $table->integer('quantity')->default(0);
            $table->boolean('public')->default(1);
            $table->boolean('sw_only')->default(0);
            $table->boolean('is_stem')->default(0);
            $table->string('approved')->default('1');
            $table->integer('charity_raised')->default(0);
            $table->string('report_link')->nullable();
            $table->string('url')->nullable();
            $table->timestamps();
        });

        Schema::create('members_events', function ($table) {
            $table->increments('id');
            $table->integer('event_id');
            $table->integer('user_id');
            $table->string('status')->default('yes');
            $table->string('spotter')->default('no');
            $table->string('attended')->default('no');
            $table->string('mot_required')->default('no');
            $table->timestamp('date_added')->nullable();
            $table->timestamps();
        });

        Schema::create('event_views', function ($table) {
            $table->increments('id');
            $table->integer('event_id');
            $table->integer('user_id');
            $table->timestamp('last_viewed_at')->nullable();
        });

        Schema::create('comments', function ($table) {
            $table->increments('id');
            $table->integer('user_id')->nullable();
            $table->integer('commentable_id');
            $table->string('commentable_type');
            $table->text('body')->nullable();
            $table->boolean('broadcast')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('comments');
        Schema::dropIfExists('event_views');
        Schema::dropIfExists('members_events');
        Schema::dropIfExists('events');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('members');

        parent::tearDown();
    }

    private function createAuthenticatedUser(): User
    {
        $user = new User();
        $user->forename = 'Test';
        $user->surname = 'Builder';
        $user->email = 'builder@example.com';
        $user->password = bcrypt('secret');
        $user->active = 'on';
        $user->accepted_gdpr = 1;
        $user->accepted_coc = 1;
        $user->email_verified_at = now();
        $user->save();

        $this->actingAs($user);

        return $user;
    }

    public function testIndexHandlesEventWithNullLocation(): void
    {
        $this->createAuthenticatedUser();

        $event = new Event();
        $event->name = 'Orphaned Location Event';
        $event->description = 'Event pointing to a deleted location';
        $event->location_id = 99999;
        $event->date = Carbon::tomorrow()->toDateString();
        $event->approved = '1';
        $event->save();

        $controller = new EventController();
        $view = $controller->index();

        $this->assertInstanceOf(View::class, $view);
        $this->assertSame('event.index', $view->getName());
    }

    public function testMapSkipsEventsWithNullLocationAndIncludesValidLocations(): void
    {
        $this->createAuthenticatedUser();

        $location = new Location();
        $location->name = 'Exhibition Hall';
        $location->town = 'London';
        $location->latitude = '51.5074';
        $location->longitude = '-0.1278';
        $location->save();

        $validEvent = new Event();
        $validEvent->name = 'Valid Event';
        $validEvent->location_id = $location->id;
        $validEvent->date = Carbon::tomorrow()->toDateString();
        $validEvent->approved = '1';
        $validEvent->save();

        $nullLocationEvent = new Event();
        $nullLocationEvent->name = 'Missing Location Event';
        $nullLocationEvent->location_id = 99999;
        $nullLocationEvent->date = Carbon::tomorrow()->toDateString();
        $nullLocationEvent->approved = '1';
        $nullLocationEvent->save();

        $controller = new EventController();
        $view = $controller->map();

        $this->assertInstanceOf(View::class, $view);
        $eventlist = $view->getData()['eventlist'];
        $this->assertCount(1, $eventlist);
        $this->assertSame('Valid Event - (Exhibition Hall - London)', $eventlist[0]['title']);
    }
}
