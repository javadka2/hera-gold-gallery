@extends('errors.hera')
@section('code', '401')
@section('title', app()->isLocale('fa') ? 'نیاز به ورود' : 'Sign in required')
@section('message', app()->isLocale('fa') ? 'برای مشاهده این صفحه ابتدا وارد حساب خود شوید.' : 'Please sign in to access this page.')
