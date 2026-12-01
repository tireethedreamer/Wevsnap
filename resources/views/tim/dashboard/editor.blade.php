@extends('layouts.tim')
@php($dashboardPeran = 'editor')
@section('title', 'Dashboard Editor — Wevsnap')
@section('content')
<x-tim.dashboard peran="editor" :stats="$stats ?? []" :proyek="$proyek ?? []" :tasks="$tugas ?? []" :fokus="$fokus ?? []" />
@endsection
