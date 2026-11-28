@extends('layouts.app')
@section('title','Student Registration Information')
@section('content')
<main style="max-width:620px;margin:48px auto;padding:32px;background:white;border:1px solid #dfe6ef;border-radius:12px;line-height:1.9;">
<h1 style="font-size:26px;line-height:1.4;margin-bottom:20px;">Student registration</h1>
<p>University administration creates student accounts after registration, payment and supporting documents have been checked.</p>
<ol style="padding-left:24px;margin:24px 0;"><li>Provide your official student ID, name, email, programme, intake semester and Intake A/B.</li><li>Submit registration and payment evidence to your university’s administration office.</li><li>If you are a credit transfer student, include the official credit transfer form and supporting academic documents.</li><li>After the office registers your account, use the login details they provide.</li></ol>
<p>For an existing account, sign in or use password recovery. This page does not create an account or confirm payment.</p>
<a href="{{ route('login') }}" class="btn btn-primary" style="margin-top:24px;">Return to sign in</a>
</main>
@endsection
