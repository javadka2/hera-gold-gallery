@extends('errors.hera')
@section('code', '419')
@section('title', app()->isLocale('fa') ? 'نشست منقضی شده' : 'Session expired')
@section('message', app()->isLocale('fa') ? 'به صفحه اصلی برگردید و در صورت نیاز دوباره وارد شوید.' : 'Return to the home page and sign in again if needed.')
