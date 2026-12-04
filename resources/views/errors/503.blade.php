@extends('errors.hera')
@section('code', '503')
@section('title', app()->isLocale('fa') ? 'سامانه در دسترس نیست' : 'Service unavailable')
@section('message', app()->isLocale('fa') ? 'سرویس موقتاً در دسترس نیست. کمی بعد دوباره تلاش کنید.' : 'The service is temporarily unavailable. Please try again later.')
