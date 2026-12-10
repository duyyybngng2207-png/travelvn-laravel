{{-- Khung chung của mọi trang khách: header (menu, CSS) + nội dung trang + footer (JS).
     Trang con viết: @extends('site.layout') rồi đặt nội dung trong @section('content') ... @endsection --}}
@include('site.partials.header')
@yield('content')
@include('site.partials.chatbot')
@include('site.partials.footer')
