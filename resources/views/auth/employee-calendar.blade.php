<x-admin-layout title="My Calendar">
    @php
        $monthStart = $selectedMonth->copy()->startOfMonth();
        $calendarWeekCount = (int) ceil(($monthStart->daysInMonth + $monthStart->dayOfWeek) / 7);
        $calendarDays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    @endphp

    <section class="sa-head"><h1>HOME</h1><strong>My Calendar</strong></section>

    <header class="employee-calendar-intro">
        <div>
            <p class="employee-calendar-eyebrow">{{ strtoupper($profileType) }} WORKSPACE</p>
            <h2>Your dates</h2>
            <p>Your employment or internship dates and approved leave are shown here.</p>
        </div>
        <a href="{{ route('admin.contracts') }}">View my contracts <span aria-hidden="true">&rarr;</span></a>
    </header>

    <div class="employee-calendar-layout">
        <section class="sa-card employee-calendar-card" aria-label="Monthly calendar">
            <header class="employee-calendar-month-heading">
                <h2>{{ $monthStart->format('F Y') }}</h2>
                <nav aria-label="Month navigation">
                    @if ($previousMonth->year >= $minimumCalendarYear)
                        <a href="{{ route('employee.calendar', ['year' => $previousMonth->year, 'month' => $previousMonth->month]) }}" aria-label="Previous month">‹</a>
                    @else
                        <span class="employee-calendar-nav-disabled" aria-hidden="true">‹</span>
                    @endif
                    <a class="employee-calendar-today" href="{{ route('employee.calendar') }}">Today</a>
                    @if ($nextMonth->year <= $maximumCalendarYear)
                        <a href="{{ route('employee.calendar', ['year' => $nextMonth->year, 'month' => $nextMonth->month]) }}" aria-label="Next month">›</a>
                    @else
                        <span class="employee-calendar-nav-disabled" aria-hidden="true">›</span>
                    @endif
                </nav>
            </header>

            <div class="employee-calendar-grid" role="group" aria-label="{{ $monthStart->format('F Y') }}" style="--calendar-week-count: {{ $calendarWeekCount }}">
                @foreach ($calendarDays as $weekday)
                    <div class="employee-calendar-weekday">{{ $weekday }}</div>
                @endforeach
                @for ($blank = 0; $blank < $monthStart->dayOfWeek; $blank++)
                    <div class="employee-calendar-empty" aria-hidden="true"></div>
                @endfor
                @for ($day = 1; $day <= $monthStart->daysInMonth; $day++)
                    @php
                        $dayDate = $monthStart->copy()->day($day)->toDateString();
                        $dayEvents = $eventsByDate->get($dayDate, collect());
                    @endphp
                    <div
                        @class([
                            'employee-calendar-day',
                            'is-today' => $dayDate === $today,
                            'has-events' => $dayEvents->isNotEmpty(),
                        ])
                        title="{{ $monthStart->copy()->day($day)->format('F j, Y') }}{{ $dayEvents->isNotEmpty() ? ': '.$dayEvents->pluck('event_type')->implode(', ') : '' }}"
                    >
                        <span class="employee-calendar-day-number">{{ $day }}</span>
                        @foreach ($dayEvents as $event)
                            <span class="employee-calendar-event {{ $event['kind'] }}">{{ $event['label'] }} <span>{{ $event['event_type'] }}</span></span>
                        @endforeach
                    </div>
                @endfor
            </div>
        </section>

        <aside class="sa-card employee-calendar-agenda" aria-labelledby="employee-calendar-agenda-title">
            <p class="employee-calendar-eyebrow">YOUR SCHEDULE</p>
            <h2 id="employee-calendar-agenda-title">Your schedule</h2>
            @if ($events->isNotEmpty())
                <div class="employee-calendar-agenda-list">
                    @foreach ($events as $event)
                        <article class="employee-calendar-agenda-item">
                            <span class="employee-calendar-agenda-marker {{ $event['kind'] }}">{{ $event['label'] }}</span>
                            <div>
                                <strong>{{ $event['event_type'] }}</strong>
                                <time datetime="{{ $event['date'] }}">{{ $event['date_label'] }}</time>
                            </div>
                        </article>
                    @endforeach
                </div>
            @elseif (! $hasAssignedContracts)
                <p class="employee-calendar-empty">Your dates will appear here after HR assigns you a contract. Approved leave appears here once approved.</p>
            @else
                <p class="employee-calendar-empty">No employment, internship, or approved leave dates for this month.</p>
            @endif
            <div class="employee-calendar-legend" aria-label="Calendar key">
                <span><i class="start"></i> Start date</span>
                <span><i class="end"></i> End date</span>
                <span><i class="leave"></i> Approved leave</span>
            </div>
        </aside>
    </div>

    <style>
        .employee-calendar-intro{display:flex;align-items:flex-end;justify-content:space-between;gap:14px;margin:0 0 14px}
        .employee-calendar-eyebrow{margin:0 0 4px;color:#71889a;font-size:10px;font-weight:800;letter-spacing:.13em}
        .employee-calendar-intro h2,.employee-calendar-agenda h2{margin:0;color:#142c4e;font-family:Manrope,sans-serif;font-size:19px;letter-spacing:-.03em}
        .employee-calendar-intro>div>p:last-child{max-width:620px;margin:4px 0 0;color:#71889a;font-size:11px;line-height:1.5}
        .employee-calendar-intro>a{display:inline-flex;flex:none;align-items:center;gap:7px;border:1px solid #d5e0e8;border-radius:8px;background:#fff;padding:8px 11px;color:#07558a;font-size:10px;font-weight:800;text-decoration:none}
        .employee-calendar-intro>a:hover{border-color:#b9cbd8;background:#f8fafc}
        .employee-calendar-layout{display:grid;grid-template-columns:minmax(0,2fr) minmax(230px,.8fr);align-items:start;gap:14px}
        .employee-calendar-card{min-width:0;padding:14px}
        .employee-calendar-month-heading{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px}
        .employee-calendar-month-heading h2{margin:0;color:#142c4e;font-family:Manrope,sans-serif;font-size:16px}
        .employee-calendar-month-heading nav{display:flex;align-items:center;gap:5px}
        .employee-calendar-month-heading nav a,.employee-calendar-nav-disabled{display:grid;min-width:30px;height:30px;place-items:center;border:1px solid #dce5eb;border-radius:7px;background:#fff;color:#315d78;font-size:17px;font-weight:700;text-decoration:none}
        .employee-calendar-month-heading nav a:hover{border-color:#a9bfce;background:#f4f8fa}
        .employee-calendar-nav-disabled{background:#f4f7f9;color:#a6b3bc}
        .employee-calendar-month-heading nav .employee-calendar-today{padding:0 9px;color:#07558a;font-size:10px}
        .employee-calendar-grid{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));grid-template-rows:30px repeat(var(--calendar-week-count),minmax(75px,1fr));border-top:1px solid #dbe4ea;border-left:1px solid #dbe4ea}
        .employee-calendar-grid>div{min-width:0;border-right:1px solid #dbe4ea;border-bottom:1px solid #dbe4ea}
        .employee-calendar-weekday{display:grid;place-items:center;background:#f4f7f9;color:#6b8190;font-size:9px;font-weight:800}
        .employee-calendar-day,.employee-calendar-empty{background:#fff;padding:5px}
        .employee-calendar-day.is-today{background:#f0f8f4}
        .employee-calendar-day-number{display:grid;width:22px;height:22px;place-items:center;border-radius:50%;color:#36566d;font-size:10px}
        .employee-calendar-day.is-today .employee-calendar-day-number{background:#17835d;color:#fff;font-weight:800}
        .employee-calendar-event{display:block;overflow:hidden;margin-top:3px;border-radius:4px;padding:3px 4px;font-size:8px;font-weight:800;line-height:1.25;text-overflow:ellipsis}
        .employee-calendar-event.start,.employee-calendar-agenda-marker.start{background:#e5f6eb;color:#17633b}
        .employee-calendar-event.end,.employee-calendar-agenda-marker.end{background:#fff1e7;color:#9a4c1b}
        .employee-calendar-event.leave,.employee-calendar-agenda-marker.leave{background:#e8efff;color:#294c9b}
        .employee-calendar-event>span{display:block;overflow:hidden;font-size:7px;font-weight:600;text-overflow:ellipsis;white-space:nowrap}
        .employee-calendar-agenda{padding:15px}
        .employee-calendar-agenda h2{font-size:15px}
        .employee-calendar-agenda-list{display:grid;gap:8px;margin-top:12px}
        .employee-calendar-agenda-item{display:flex;align-items:center;gap:9px;border:1px solid #e3eaee;border-radius:8px;background:#fafcfd;padding:9px}
        .employee-calendar-agenda-marker{display:grid;width:38px;height:32px;flex:none;place-items:center;border-radius:6px;font-size:8px;font-weight:800}
        .employee-calendar-agenda-item>div{display:grid;min-width:0;gap:3px}
        .employee-calendar-agenda-item strong{color:#173c56;font-size:10px}
        .employee-calendar-agenda-item time{color:#71889a;font-size:9px}
        .employee-calendar-empty{margin:12px 0 0;border:1px dashed #d5e0e8;border-radius:8px;background:#fafcfd;padding:12px;color:#71889a;font-size:10px;line-height:1.5}
        .employee-calendar-legend{display:flex;flex-wrap:wrap;gap:12px;margin-top:14px;border-top:1px solid #edf1f4;padding-top:10px;color:#71889a;font-size:9px}
        .employee-calendar-legend span{display:inline-flex;align-items:center;gap:5px}
        .employee-calendar-legend i{width:7px;height:7px;border-radius:50%}
        .employee-calendar-legend .start{background:#17835d}.employee-calendar-legend .end{background:#d46b2d}.employee-calendar-legend .leave{background:#496fd1}
        @media(max-width:900px){.employee-calendar-layout{grid-template-columns:1fr}}
        @media(max-width:620px){.employee-calendar-intro{align-items:flex-start;flex-direction:column}.employee-calendar-intro>a{align-self:stretch;justify-content:center}.employee-calendar-card{padding:9px}.employee-calendar-grid{grid-template-rows:26px repeat(var(--calendar-week-count),minmax(62px,1fr))}.employee-calendar-day,.employee-calendar-empty{padding:3px}.employee-calendar-event{padding:2px;font-size:7px}.employee-calendar-event>span{font-size:6px}.employee-calendar-weekday{font-size:8px}}
    </style>
</x-admin-layout>
