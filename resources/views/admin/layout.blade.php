{{-- Khung chung của mọi trang admin: header (menu trái, thông báo) + nội dung trang + footer (JS).
     Trang con viết: @extends('admin.layout') rồi đặt nội dung trong @section('content') ... @endsection --}}
@include('admin.partials.header')
@yield('content')
@include('admin.partials.footer')
