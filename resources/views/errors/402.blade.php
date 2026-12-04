@extends('errors.hera')
@section('code', '402')
@section('title', app()->isLocale('fa') ? 'دسترسی محدود' : 'Payment required')
@section('message', app()->isLocale('fa') ? 'برای ادامه با مدیر سامانه تماس بگیرید.' : 'Contact the system administrator to continue.')
