@extends('errors.hera')
@section('code', '429')
@section('title', app()->isLocale('fa') ? 'تعداد درخواست‌ها زیاد است' : 'Too many requests')
@section('message', app()->isLocale('fa') ? 'کمی بعد دوباره تلاش کنید.' : 'Please try again later.')
