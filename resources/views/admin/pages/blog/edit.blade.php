@extends('admin.layouts.master')

@section('title', 'Chỉnh Sửa Bài Viết: ' . $post->title)

@section('content')
    @include('admin.pages.blog._form', ['post' => $post])
@endsection
