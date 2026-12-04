@extends('errors.hera')
@section('code', '500')
@section('title', app()->isLocale('fa') ? 'خطای داخلی سامانه' : 'Server error')
@section('message', app()->isLocale('fa') ? 'عملیات انجام نشد. اگر مشکل ادامه داشت با مدیر سامانه تماس بگیرید.' : 'The operation could not be completed. Contact the administrator if it continues.')
