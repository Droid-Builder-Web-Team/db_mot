<?php

/**
 * Event Controller
 * php version 7.4
 *
 * @category Controller
 * @package  Controllers
 * @author   Darren Poulson <darren.poulson@gmail.com>
 * @license  https://opensource.org/licenses/MIT MIT License
 * @link     https://portal.droidbuilders.uk/
 */

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\EventRequest;
use Illuminate\Support\Carbon;
use App\Event;
use App\User;
use App\Location;
use App\Comment;
use App\Contact;
use DateTime;
use App\Notifications\EventUpdated;
use App\Notifications\UserEventCreated;
use Spatie\CalendarLinks\Link;
use DPoulson\LaravelCalendar\Calendar;
use CountryState;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Flasher\Prime\FlasherInterface;

/**
 * EventController
 *
 * @category Class
 * @package  Controllers
 * @author   Darren Poulson <darren.poulson@gmail.com>
 * @license  https://opensource.org/licenses/MIT MIT License
 * @link     https://portal.droidbuilders.uk/
 */
class EventController extends Controller
{
    /**
     * __construct
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('verified');
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        if (auth()->user()->accepted_coc == 0) {
            return redirect('codeofconduct');
        }

        $userId = Auth::id();
        $events = Event::with('location')
            ->whereDate('events.date', '>=', Carbon::today())
            ->where('events.approved', '1')
            ->leftJoin('event_views', function ($join) use ($userId) {
                $join->on('events.id', '=', 'event_views.event_id')
                    ->where('event_views.user_id', '=', $userId);
            })
            ->select('events.*')
            ->selectSub(function ($query) use ($userId) {
                $query->from('comments')
                    ->selectRaw('count(*)')
                    ->whereColumn('comments.commentable_id', 'events.id')
                    ->where('comments.commentable_type', 'App\\Event')
                    ->where('comments.user_id', '!=', $userId)
                    ->whereNotNull('event_views.last_viewed_at')
                    ->whereColumn('comments.created_at', '>', 'event_views.last_viewed_at');
            }, 'new_comments_count')
            ->orderBy('events.date', 'asc')->get();

        $calevents = [];

        foreach ($events as $event) {
            $locationLabel = $this->formatLocationParts(
                [$event->location?->name, $event->location?->town],
                ' - '
            );
            $title = $locationLabel !== ''
                ? $event->name . ' - (' . $locationLabel . ')'
                : $event->name;
            $background = "lightgrey";
            if (Auth()->user()->event($event->id)) {
                $background = "green";
            }
            $calevents[] = Calendar::event(
                $event->name,
                true,
                $event->date,
                $event->date,
                $event->id,
                [
                    'url' => 'event/' . $event->id,
                    'title' => $title,
                    'borderColor' => $background,
                    'is_stem' => (int) $event->is_stem,
                    'is_full' => $event->isFull() ? 1 : 0,
                    'is_limited' => ($event->quantity != 0 && !$event->isFull()) ? 1 : 0,
                    'is_private' => $event->isPublic() ? 0 : 1,
                    'is_sw_only' => (int) $event->sw_only,
                    'has_new_comments' => $event->new_comments_count > 0 ? 1 : 0,
                    'new_comments_count' => (int) $event->new_comments_count,
                ]
            );
        }


        $calendar = new Calendar();
        $calendar->addEvents($calevents)
            ->setCallbacks([
                'eventDidMount' => 'function(info) {
                    let titleEl = info.el.querySelector(".fc-list-event-title") || info.el.querySelector(".fc-event-title");
                    if (titleEl) {
                        if (info.event.extendedProps.is_stem == 1 || info.event.extendedProps.is_stem === true) {
                            let badge = document.createElement("span");
                            badge.className = "badge badge-info ml-1";
                            badge.innerText = "STEM";
                            titleEl.appendChild(badge);
                        }
                        if (info.event.extendedProps.is_private == 1 || info.event.extendedProps.is_private === true) {
                            let badge = document.createElement("span");
                            badge.className = "badge badge-secondary ml-1";
                            badge.innerText = "Private";
                            titleEl.appendChild(badge);
                        }
                        if (info.event.extendedProps.is_sw_only == 1 || info.event.extendedProps.is_sw_only === true) {
                            let badge = document.createElement("span");
                            badge.className = "badge badge-primary ml-1";
                            badge.innerText = "SW Only";
                            titleEl.appendChild(badge);
                        }
                        if (info.event.extendedProps.is_full == 1 || info.event.extendedProps.is_full === true) {
                            let badge = document.createElement("span");
                            badge.className = "badge badge-danger ml-1";
                            badge.innerText = "FULL";
                            titleEl.appendChild(badge);
                        } else if (info.event.extendedProps.is_limited == 1 || info.event.extendedProps.is_limited === true) {
                            let badge = document.createElement("span");
                            badge.className = "badge badge-warning ml-1";
                            badge.innerText = "Limited Spaces";
                            titleEl.appendChild(badge);
                        }
                        if (info.event.extendedProps.has_new_comments == 1) {
                            let badge = document.createElement("span");
                            badge.className = "badge badge-success ml-1";
                            let count = info.event.extendedProps.new_comments_count;
                            badge.innerHTML = "<i class=\"fas fa-comment\"></i> " + (count > 1 ? count + " New" : "New Comment");
                            titleEl.appendChild(badge);
                        }
                    }
                }'
            ])
            ->setOptions(
                [
                    'locale' => 'en',
                    'themeSystem' => 'bootstrap',
                    'aspectRatio' => 2.5,
                    'height' => 'auto',
                    'firstDay' => 0,
                    'titleFormat' => [
                        'month' => 'short',
                        'year' => 'numeric'
                    ],
                    'views' => [
                        'listYear' => [
                            'titleFormat' => [
                                'year' => 'numeric',
                            ]
                        ],
                    ],
                    'displayEventTime' => false,
                    'selectable' => true,
                    'initialView' => 'listYear',
                    'bootstrapFontAwesome' => [
                        'today' => 'calendar-day',
                        'dayGridMonth' => 'fa-calendar-alt',
                        'listMonth' => 'fa-list'
                    ],
                    'buttonText' => [
                        'listYear' => 'Year',
                    ],
                    'buttonIcons' => [

                    ],
                    'customButtons' => [
                        'map' => [
                            'text' => 'View as Map',
                            'click' => 'function() {
                        window.open("event/map","_self")
                    }'
                        ]
                    ],
                    'headerToolbar' => [
                        'end' => 'map today,prev,next dayGridMonth,listMonth,listYear'
                    ]
                ]
            );
        $calendar->setId('1');

        return view('event.index', compact('calendar'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $locations = Location::all()->sortBy('name');
        $countries = CountryState::getCountries();
        rsort($countries);
        return view('event.create', compact(['locations', 'countries']));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(EventRequest $request)
    {
        $request->validate(
            [
                'name' => 'required',
                'description' => 'required',
                'date' => 'required',
            ]
        );

        if ($request->location_id == "new") {
            // Create a new location
            if ($request['postcode'] != "") {
                $address = str_replace(' ', '+', $request['postcode']) . '+' . str_replace(' ', '+', $request['country']);
                $url = "https://maps.google.com/maps/api/geocode/json?key=" . config('gmap.google_api_key') . "&address=" . $address . "&sensor=false";
                $geocode = file_get_contents($url);
                $output = json_decode($geocode);
                $location['latitude'] = strval($output->results[0]->geometry->location->lat);
                $location['longitude'] = strval($output->results[0]->geometry->location->lng);
            } else {
                $location['latitude'] = "";
                $location['longitude'] = "";
            }

            $location['name'] = $request->location_name;
            $location['street'] = $request->street;
            $location['town'] = $request->town;
            $location['county'] = $request->county;
            $location['country'] = $request->country;
            $location['postcode'] = $request->postcode;

            try {
                $newlocation = Location::create($location);
                flash()->addSuccess('Location created successfully');
            } catch (\Illuminate\Database\QueryException $exception) {
                flash()->addError('Failed to create Location');
                return back()->withInput();
            }
            $event['location_id'] = $newlocation->id;
            $request['location_id'] = $event['location_id'];    // If location is created successfully, set request incase event can't be created
        } else {
            $event['location_id'] = $request->location_id;
        }

        if ($request['url'] != "") {
            if (!str_starts_with($request['url'], 'http')) {
                $event['url'] = "http://" . $request['url'];
            }
        } else {
            $event['url'] = "";
        }

        $event['name'] = $request->name;
        $event['parking_details'] = $request->parking_details;
        $event['quantity'] = $request->quantity;
        $event['public'] = $request->public;
        $event['date'] = $request->date;
        $event['wip_allowed'] = $request->wip_allowed;
        $event['mot'] = 0;
        $linkify = new \Misd\Linkify\Linkify();
        $event['description'] = $linkify->process($request->description);
        $event['created_by'] = Auth::id();
        if (Auth::user()->can('Edit Events')) {
            $event['approved'] = 1;
        } else {
            $event['approved'] = 0;
        }
        $event['sw_only'] = $request->sw_only;
        $event['is_stem'] = $request->is_stem;

        try {
            $newevent = Event::create($event);
            if ($event['approved'] == 0) {
                flash()->addSuccess('Event submitted for admin approval');
            } else {
                flash()->addSuccess('Event added successfully');
            }
        } catch (\Illuminate\Database\QueryException $exception) {
            report($exception);
            flash()->addError('Failed to submit event');
            return back()->withInput();
        }

        $newevent->createdEventNotificationCommittee($newevent);

        $officers = User::role('Events Officer')->get();
        if ($event['approved'] == 0) {
            foreach ($officers as $officer) {
                $officer->notify(new UserEventCreated($newevent));
            }
        }

        if ($request->days != 1) {
            for ($x = 1; $x <= $request->days - 1; $x++) {
                $event['date'] = date(
                    'Y-m-d',
                    strtotime(
                        $request->date . ' + ' . $x . ' days'
                    )
                );
                $newevent = Event::create($event);
                $newevent->createdEventNotificationCommittee($newevent);
                if ($event['approved'] == 0) {
                    foreach ($officers as $officer) {
                        $officer->notify(new UserEventCreated($newevent));
                    }
                }
            }
        }

        return redirect()->route('event.index');
    }

    /**
     * Display the specified resource.
     *
     * @param int $id ID of event to show
     *
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $event = Event::where('id', $id)->first();
        $contacts = Contact::all();
        if ($event == null) {
            flash()->addError('No such event');
            return redirect('/event');
        } else {
            if (Auth::check()) {
                DB::table('event_views')->updateOrInsert(
                    ['user_id' => Auth::id(), 'event_id' => $event->id],
                    ['last_viewed_at' => now()]
                );
            }

            $date = DateTime::createFromFormat('Y-m-d', $event->date);
            $link = Link::create(
                $event->is_stem ? "[STEM] " . $event->name : $event->name,
                $date,
                $date,
                true
            )
                ->description($event->description);

            $address = $this->formatLocationParts(
                [$event->location?->name, $event->location?->postcode],
                ','
            );
            if ($address !== '') {
                $link->address($address);
            }

            return view('event.show', compact('event', 'link', 'contacts'));
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request Data to update
     * @param \App\Event               $event   Event to update
     *
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Event $event)
    {
        $user = User::find($request->user_id);
        $hasEntry = $user->events()->where('event_id', $event->id)->exists();
        $attributes = [
            'spotter' => $request->spotter,
            'status' => $request->going,
            'mot_required' => $request->mot_required
        ];

        // Use the event helper on the User model to safely fetch the current pivot status
        $pivot = $user->event($event->id);
        $currentStatus = $pivot ? $pivot->status : 'no';

        if ($request->going == 'yes' && $event->isFull() && $currentStatus != 'yes') {
            $attributes['status'] = 'reserve';
            if ($currentStatus != 'reserve') {
                $attributes['date_added'] = now();
            }
        }

        if ($hasEntry) {
            $result = $event->users()->updateExistingPivot($user, $attributes);
        } else {
            $result = $event->users()->save($user, $attributes);
        }

        if ($attributes['status'] == 'reserve') {
            flash()->addWarning('Event is full, you have been added to the waiting list.');
        } else {
            flash()->addSuccess('Interest updated for Event');
        }

        // If they dropped out, see if we can promote someone from reserve
        if ($currentStatus == 'yes' && $request->going == 'no') {
            // Use the reserve relationship defined on the Event model to get the first in line
            $nextInLine = $event->reserve()->first();
            if ($nextInLine) {
                $event->users()->updateExistingPivot($nextInLine->id, ['status' => 'yes']);
                // Can optionally send a notification to $nextInLine->email here
            }
        }

        return back();
    }

    /**
     * Show past events
     *
     * @return view
     */
    public function past()
    {
        $events = Event::whereDate('date', '<=', Carbon::now())
            ->orderBy('date', 'desc')->paginate(25);

        return view('event.past', compact('events'));
    }

    /**
     * Show events on a map
     *
     * @return view
     */
    public function map()
    {
        $key = config('gmap.google_api_key');
        $events = Event::with('location')
            ->whereDate('date', '>=', Carbon::today())
            ->get();

        $eventlist = [];
        $index = 0;
        foreach ($events as $event) {
            if ($event->location === null) {
                continue;
            }
            $locationLabel = $this->formatLocationParts(
                [$event->location->name, $event->location->town],
                ' - '
            );
            $entry = array();
            $entry['id'] = $index;
            $entry['uid'] = $event->id;
            $entry['title'] = $locationLabel !== ''
                ? $event->name . ' - (' . $locationLabel . ')'
                : $event->name;
            $entry['url'] = "<a href=" . route(
                'event.show',
                ['event' => $event->id]
            ) . ">" . $entry['title'] . "</a>";
            $entry['extra'] = $event->date;
            $entry['position'] = array(
                "lat" => floatval($event->location->latitude),
                "lng" => floatval($event->location->longitude)
            );

            array_push($eventlist, $entry);
            $index++;
        }

        return view('event.map', compact('eventlist'));
    }

    /**
     * Join non-empty location fields safely.
     *
     * @param array  $parts     Location field values
     * @param string $separator Separator string
     *
     * @return string
     */
    private function formatLocationParts(array $parts, string $separator): string
    {
        return implode(
            $separator,
            array_filter(
                $parts,
                function ($value) {
                    return $value !== null && $value !== '';
                }
            )
        );
    }
}
