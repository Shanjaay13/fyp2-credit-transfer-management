@extends('lecturer.lecturer_master')
@section('lecturerLogin')
    <div class="grid h-screen place-items-center bg-white">
        <div
            class="flex flex-col w-full max-w-md px-4 py-8 bg-white rounded-lg shadow-lg sm:px-6 md:px-8 lg:px-10 border border-orange-100">
            <div class="self-center mb-6 text-xl font-light text-orange-600 sm:text-2xl">
                Login To Your Account
            </div>

            <div class="mt-8">

                {{-- Validation errors --}}
                @if ($errors->any())
                    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4">
                        <ul class="list-disc ml-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Session messages --}}
                @if (Session::has('error'))
                    <div class="bg-red-100 border-red-500 text-red-700 border-l-4 p-4 mb-4" role="alert">
                        <p class="font-bold">
                            {{ Session::get('error') }}
                        </p>
                    </div>
                @endif

                @if (Session::has('success'))
                    <div class="bg-green-100 border-green-500 text-green-700 border-l-4 p-4 mb-4" role="alert">
                        <p class="font-bold">
                            {{ Session::get('success') }}
                        </p>
                    </div>
                @endif

                @if($errors->any())<div role="alert" style="margin-bottom:20px;padding:12px;border:1px solid #e7c5bd;border-radius:8px;color:#963421">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
                <form action="{{ route('lecturer.login') }}" method="POST" autocomplete="off">
                    @csrf
                    <div class="flex flex-col mb-2">
                        <div class="flex relative">
                            <span
                                class="rounded-l-md inline-flex items-center px-3 border-t bg-white border-l border-b border-gray-300 text-orange-500 shadow-sm text-sm">
                                <svg width="15" height="15" fill="currentColor" viewBox="0 0 1792 1792"
                                    xmlns="http://www.w3.org/2000/svg">
                                    <path
                                        d="M1792 710v794q0 66-47 113t-113 47h-1472q-66 0-113-47t-47-113v-794q44 49 101 87 362 246 497 345 57 42 92.5 65.5t94.5 48 110 24.5h2q51 0 110-24.5t94.5-48 92.5-65.5q170-123 498-345 57-39 100-87zm0-294q0 79-49 151t-122 123q-376 261-468 325-10 7-42.5 30.5t-54 38-52 32.5-57.5 27-50 9h-2q-23 0-50-9t-57.5-27-52-32.5-54-38-42.5-30.5q-91-64-262-182.5t-205-142.5q-62-42-117-115.5t-55-136.5q0-78 41.5-130t118.5-52h1472q65 0 112.5 47t47.5 113z">
                                    </path>
                                </svg>
                            </span>
                            <input type="email" name="email" aria-label="University email" autocomplete="username" placeholder="Your email"
                                value="{{ old('email') }}"
                                class="rounded-r-lg flex-1 border border-gray-300 w-full py-2 px-4 bg-white text-gray-700 placeholder-gray-400 shadow-sm text-base focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                required />
                        </div>
                    </div>

                    <div class="flex flex-col mb-6">
                        <div class="flex relative">
                            <span
                                class="rounded-l-md inline-flex items-center px-3 border-t bg-white border-l border-b border-gray-300 text-orange-500 shadow-sm text-sm">
                                <svg width="15" height="15" fill="currentColor" viewBox="0 0 1792 1792"
                                    xmlns="http://www.w3.org/2000/svg">
                                    <path
                                        d="M1376 768q40 0 68 28t28 68v576q0 40-28 68t-68 28h-960q-40 0-68-28t-28-68v-576q0-40 28-68t68-28h32v-320q0-185 131.5-316.5t316.5-131.5 316.5 131.5 131.5 316.5q0 26-19 45t-45 19h-64q-26 0-45-19t-19-45q0-106-75-181t-181-75-181 75-75 181v320h736z">
                                    </path>
                                </svg>
                            </span>
                            <input type="password" name="password" aria-label="Password" autocomplete="current-password" placeholder="Your password"
                                class="rounded-r-lg flex-1 border border-gray-300 w-full py-2 px-4 bg-white text-gray-700 placeholder-gray-400 shadow-sm text-base focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                required />
                        </div>
                    </div>

                    <!--div class="flex items-center mb-6 -mt-4">
                        <div class="flex ml-auto">
                            <a href="{{ route('login_from') }}"
                                class="inline-flex text-xs font-thin text-orange-600 sm:text-sm hover:text-orange-800">
                                PLO administrator sign in
                            </a>
                        </div>
                    </div-->

                    <div class="flex w-full">
                        <button type="submit"
                            class="py-2 px-4 bg-orange-600 hover:bg-orange-700 focus:ring-orange-500 focus:ring-offset-orange-200 text-white w-full transition ease-in duration-200 text-center text-base font-semibold shadow-md focus:outline-none focus:ring-2 focus:ring-offset-2 rounded-lg">
                            Login
                        </button>
                    </div>
                </form>
            </div>

            <div class="flex items-center justify-center mt-6">
                <a href="{{ route('lecturer.register') }}"
                    class="inline-flex items-center text-xs font-thin text-center text-orange-600 hover:text-orange-800">
                    <span class="ml-2">Create New Account</span>
                </a>
            </div>
        </div>
    </div>
@endsection
