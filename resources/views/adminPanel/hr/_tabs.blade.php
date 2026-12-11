@php
    $hrTabs = [
        ['কর্মী', 'fa-user-group', 'hrEmployeeIndex', ['hrEmployeeIndex', 'hrEmployeeCreate', 'hrEmployeeEdit']],
        ['দৈনিক হাজিরা', 'fa-calendar-check', 'hrAttendanceDay', ['hrAttendanceDay']],
        ['মাসিক হাজিরা', 'fa-table-cells', 'hrAttendanceMonth', ['hrAttendanceMonth']],
        ['বেতন', 'fa-sack-dollar', 'hrPayroll', ['hrPayroll']],
    ];
@endphp
<nav class="bm-hr-tabs noprint" aria-label="কর্মী ও বেতনের পেজ">
    @foreach($hrTabs as [$label, $icon, $route, $names])
        <a href="{{ route($route) }}" @if(request()->routeIs($names)) aria-current="page" @endif><i class="fa-solid {{ $icon }}" aria-hidden="true"></i> {{ $label }}</a>
    @endforeach
</nav>
