@extends('layouts.tim')
@php($dashboardPeran = 'owner')
@section('title', 'Dashboard Owner — Wevsnap')
@section('content')
<x-tim.dashboard peran="owner" :stats="$stats ?? []" :proyek="$proyek ?? []" :fokus="$fokus ?? []" />
@endsection
