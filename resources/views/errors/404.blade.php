@extends('errors.hera')
@section('code', '404')
@section('title', app()->isLocale('fa') ? 'صفحه پیدا نشد' : 'Page not found')
@section('message', app()->isLocale('fa') ? 'آدرس صفحه تغییر کرده یا وجود ندارد.' : 'This page does not exist or has moved.')
