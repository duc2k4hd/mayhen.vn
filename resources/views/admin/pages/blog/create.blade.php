@extends('admin.layouts.master')

@section('title', 'Soạn Thảo Bài Viết Mới')

@section('content')
    @include('admin.pages.blog._form', ['post' => null])
@endsection
