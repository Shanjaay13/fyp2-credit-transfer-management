<div class="flex items-center flex-shrink-0 px-4">
    <svg width="35" height="30" viewBox="0 0 256 366" version="1.1" preserveAspectRatio="xMidYMid">
        <defs>
            <linearGradient x1="12.5189534%" y1="85.2128611%" x2="88.2282959%" y2="10.0225497%" id="linearGradient-1">
                <stop stop-color="#FF0057" stop-opacity="0.16" offset="0%"></stop>
                <stop stop-color="#FF0057" offset="86.1354%"></stop>
            </linearGradient>
        </defs>
        <g>
            <path
                d="M0,60.8538006 C0,27.245261 27.245304,0 60.8542121,0 L117.027019,0 L255.996549,0 L255.996549,86.5999776 C255.996549,103.404155 242.374096,117.027222 225.569919,117.027222 L145.80812,117.027222 C130.003299,117.277829 117.242615,130.060011 117.027019,145.872817 L117.027019,335.28252 C117.027019,352.087312 103.404567,365.709764 86.5997749,365.709764 L0,365.709764 L0,117.027222 L0,60.8538006 Z"
                fill="#001B38"></path>
            <circle fill="url(#linearGradient-1)"
                transform="translate(147.013244, 147.014675) rotate(90.000000) translate(-147.013244, -147.014675) "
                cx="147.013244" cy="147.014675" r="78.9933938"></circle>
            <circle fill="url(#linearGradient-1)" opacity="0.5"
                transform="translate(147.013244, 147.014675) rotate(90.000000) translate(-147.013244, -147.014675) "
                cx="147.013244" cy="147.014675" r="78.9933938"></circle>
        </g>
    </svg>
    <span class="ml-2 text-xl font-semibold text-gray-900">Admin Panel</span>
</div>

<nav class="mt-6 flex-1 px-2 space-y-1">
    <!-- Dashboard -->
    <a href="{{ route('admin.dashboard') }}"
        class="@if (request()->routeIs('admin.dashboard')) bg-blue-50 text-blue-600 @else text-gray-600 hover:bg-gray-50 hover:text-gray-900 @endif group flex items-center px-2 py-2 text-sm font-medium rounded-md">
        <i
            class="fas fa-tachometer-alt mr-3 flex-shrink-0 @if (request()->routeIs('admin.dashboard')) text-blue-600 @else text-gray-400 group-hover:text-gray-500 @endif"></i>
        Dashboard
    </a>

    <!-- Lecturers -->
    <a href="{{ route('admin.lecturers.index') }}"
        class="@if (request()->routeIs('admin.lecturers.*')) bg-blue-50 text-blue-600 @else text-gray-600 hover:bg-gray-50 hover:text-gray-900 @endif group flex items-center px-2 py-2 text-sm font-medium rounded-md">
        <i
            class="fas fa-chalkboard-teacher mr-3 flex-shrink-0 @if (request()->routeIs('admin.lecturers.*')) text-blue-600 @else text-gray-400 group-hover:text-gray-500 @endif"></i>
        Lecturers
    </a>

    <!-- Modules -->
    <a href="{{ route('admin.modules.index') }}"
        class="@if (request()->routeIs('admin.modules.*')) bg-blue-50 text-blue-600 @else text-gray-600 hover:bg-gray-50 hover:text-gray-900 @endif group flex items-center px-2 py-2 text-sm font-medium rounded-md">
        <i
            class="fas fa-book mr-3 flex-shrink-0 @if (request()->routeIs('admin.modules.*')) text-blue-600 @else text-gray-400 group-hover:text-gray-500 @endif"></i>
        Modules
    </a>

    <!--Assessments-->
    <a href="{{ route('admin.assessments.index') }}"
        class="@if (request()->routeIs('admin.assessments.*')) bg-blue-50 text-blue-600 @else text-gray-600 hover:bg-gray-50 hover:text-gray-900 @endif group flex items-center px-2 py-2 text-sm font-medium rounded-md">
        <i
            class="fas fa-tasks mr-3 flex-shrink-0 @if (request()->routeIs('admin.assessments.*')) text-blue-600 @else text-gray-400 group-hover:text-gray-500 @endif"></i>
        Assessments
    </a>

    <!-- Students -->
    <a href="{{ route('admin.students.index') }}"
        class="@if (request()->routeIs('admin.students.*')) bg-blue-50 text-blue-600 @else text-gray-600 hover:bg-gray-50 hover:text-gray-900 @endif group flex items-center px-2 py-2 text-sm font-medium rounded-md">
        <i
            class="fas fa-users mr-3 flex-shrink-0 @if (request()->routeIs('admin.students.*')) text-blue-600 @else text-gray-400 group-hover:text-gray-500 @endif"></i>
        Students
    </a>

    <!-- PLOs -->
    <a href="{{ route('admin.plos.index') }}"
        class="@if (request()->routeIs('admin.plos.*')) bg-blue-50 text-blue-600 @else text-gray-600 hover:bg-gray-50 hover:text-gray-900 @endif group flex items-center px-2 py-2 text-sm font-medium rounded-md">
        <i
            class="fas fa-list-ol mr-3 flex-shrink-0 @if (request()->routeIs('admin.plos.*')) text-blue-600 @else text-gray-400 group-hover:text-gray-500 @endif"></i>
        PLOs
    </a>

    <a href="{{ route('admin.clos.index') }}"
        class="@if (request()->routeIs('admin.clos.*')) bg-blue-50 text-blue-600 @else text-gray-600 hover:bg-gray-50 hover:text-gray-900 @endif group flex items-center px-2 py-2 text-sm font-medium rounded-md">
        <i
            class="fas fa-list-ol mr-3 flex-shrink-0 @if (request()->routeIs('admin.clos.*')) text-blue-600 @else text-gray-400 group-hover:text-gray-500 @endif"></i>
        CLOs
    </a>

    <a href="{{ route('admin.semesters.index') }}"
        class="@if (request()->routeIs('admin.semesters.*')) bg-blue-50 text-blue-600 @else text-gray-600 hover:bg-gray-50 hover:text-gray-900 @endif group flex items-center px-2 py-2 text-sm font-medium rounded-md">
        <i
            class="fas fa-calendar-alt mr-3 flex-shrink-0 @if (request()->routeIs('admin.semesters.*')) text-blue-600 @else text-gray-400 group-hover:text-gray-500 @endif"></i>
        Semesters
    </a>

    <a href="{{ route('admin.programmes.index') }}"
        class="@if (request()->routeIs('admin.programmes.*')) bg-blue-50 text-blue-600 @else text-gray-600 hover:bg-gray-50 hover:text-gray-900 @endif group flex items-center px-2 py-2 text-sm font-medium rounded-md">
        <i
            class="fa-solid fa-folder-open mr-3 flex-shrink-0 @if (request()->routeIs('admin.programmes.*')) text-blue-600 @else text-gray-400 group-hover:text-gray-500 @endif"></i>
        Programmes
    </a>

    <a href="{{ route('admin.achievement.index') }}"
        class="@if (request()->routeIs('admin.achievement.*')) bg-blue-50 text-blue-600 @else text-gray-600 hover:bg-gray-50 hover:text-gray-900 @endif group flex items-center px-2 py-2 text-sm font-medium rounded-md">
        <i
            class="fa-solid fa-trophy mr-3 flex-shrink-0 @if (request()->routeIs('admin.achievement.*')) text-blue-600 @else text-gray-400 group-hover:text-gray-500 @endif"></i>
        Achievement
    </a>
    <a href="{{ route('achievement.student.index') }}"
        class="@if (request()->routeIs('admin.student.*')) bg-blue-50 text-blue-600 @else text-gray-600 hover:bg-gray-50 hover:text-gray-900 @endif group flex items-center px-2 py-2 text-sm font-medium rounded-md">
        <i
            class="fa-solid fa-trophy mr-3 flex-shrink-0 @if (request()->routeIs('admin.student.*')) text-blue-600 @else text-gray-400 group-hover:text-gray-500 @endif"></i>
        Student Achievement 
    </a>


</nav>
