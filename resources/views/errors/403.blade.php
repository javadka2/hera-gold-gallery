@extends('errors.hera')
@section('code', '403')
@section('title', app()->isLocale('fa') ? 'دسترسی مجاز نیست' : 'Access denied')
@section('message', app()->isLocale('fa') ? 'حساب شما مجوز انجام این عملیات را ندارد.' : 'Your account does not have permission for this action.')
