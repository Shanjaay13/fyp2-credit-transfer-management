@extends('lecturer.lecturer_master')
@section('lecturerRegister')
    <div class="grid h-screen place-items-center bg-white">
        <div
            class="flex flex-col w-full max-w-md px-4 py-8 bg-white rounded-lg shadow-lg sm:px-6 md:px-8 lg:px-10 border border-orange-100">
            <div class="self-center mb-2 text-xl font-light text-orange-600 sm:text-2xl">
                Create a new account
            </div>
            <span class="justify-center text-sm text-center text-gray-500 flex-items-center">
                Already have an account ?
                <a href="{{ route('lecturer_login_from') }}"
                    class="text-sm text-orange-600 underline hover:text-orange-800 ml-1">
                    Sign in
                </a>
            </span>
            <div class="p-6 mt-8">

                <form action="{{ route('lecturer.register.create') }}" method="POST">
                    @csrf
                    <div class="flex flex-col mb-4">
                        <div class="relative">
                            <input type="text" name="name"
                                class="rounded-lg flex-1 appearance-none border border-gray-300 w-full py-2 px-4 bg-white text-gray-700 placeholder-gray-400 shadow-sm text-base focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                placeholder="Username" required />
                        </div>
                    </div>

                    <div class="flex flex-col mb-4">
                        <div class="relative">
                            <input type="text" name="faculty"
                                class="rounded-lg flex-1 appearance-none border border-gray-300 w-full py-2 px-4 bg-white text-gray-700 placeholder-gray-400 shadow-sm text-base focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                placeholder="Faculty" required />
                        </div>
                    </div>

                    <div class="flex flex-col mb-4">
                        <div class="relative">
                            <input type="text" name="contact"
                                class="rounded-lg flex-1 appearance-none border border-gray-300 w-full py-2 px-4 bg-white text-gray-700 placeholder-gray-400 shadow-sm text-base focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                placeholder="Contact" required />
                        </div>
                    </div>

                    <div class="flex flex-col mb-4">
                        <div class="relative">
                            <input type="email" name="email"
                                class="rounded-lg flex-1 appearance-none border border-gray-300 w-full py-2 px-4 bg-white text-gray-700 placeholder-gray-400 shadow-sm text-base focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                placeholder="Email Address" required />
                        </div>
                    </div>

                    <div class="flex flex-col mb-4">
                        <div class="relative">
                            <input type="password" name="password"
                                class="rounded-lg flex-1 appearance-none border border-gray-300 w-full py-2 px-4 bg-white text-gray-700 placeholder-gray-400 shadow-sm text-base focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                placeholder="Password" required />
                        </div>
                    </div>

                    <div class="flex flex-col mb-6">
                        <div class="relative">
                            <input type="password" name="password_confirmation"
                                class="rounded-lg flex-1 appearance-none border border-gray-300 w-full py-2 px-4 bg-white text-gray-700 placeholder-gray-400 shadow-sm text-base focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"
                                placeholder="Confirm Password" required />
                        </div>
                    </div>

                    <div class="flex w-full my-4">
                        <button type="submit"
                            class="py-2 px-4 bg-orange-600 hover:bg-orange-700 focus:ring-orange-500 focus:ring-offset-orange-200 text-white w-full transition ease-in duration-200 text-center text-base font-semibold shadow-md focus:outline-none focus:ring-2 focus:ring-offset-2 rounded-lg">
                            Sign Up
                        </button>
                    </div>
                </form>

                @if ($errors->any())
                    <div class="mt-4 bg-red-100 border-l-4 border-red-500 text-red-700 p-4">
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
